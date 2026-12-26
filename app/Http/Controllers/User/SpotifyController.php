<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\SpotifyConnection;
use App\Models\SpotifyOperationLog;
use App\Models\SpotifyAlbumAlias;
use App\Models\Workspace;
use App\Services\SpotifyAccountService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use App\Models\SpotifyRequest;
use App\Jobs\ProcessSpotifyRequest;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SpotifyController extends Controller
{
    public function __construct(private SpotifyAccountService $spotify)
    {
    }

    public function index(Request $request): Response
    {
        $connection = $request->user()->spotifyConnection;
        if ($connection?->revoked_at) {
            $connection = null;
        }
        $playlists = [];

        if ($connection) {
            $playlistsResponse = $this->spotify->get('me/playlists', $connection, ['limit' => 20]);
            $playlists = $playlistsResponse?->json('items', []) ?? [];
            $playlists = array_map(function (array $playlist): array {
                $playlist['tracks'] = [
                    'total' => $playlist['items']['total'] ?? $playlist['tracks']['total'] ?? 0,
                ];

                return $playlist;
            }, $playlists);
        }

        $sharedWorkspaces = $request->user()->workspaces()
            ->with(['spotifyConnections' => function ($query) use ($connection) {
                $query->wherePivotNull('revoked_at');
            }])
            ->get()
            ->map(function ($workspace) use ($connection) {
                return [
                    'id' => $workspace->id,
                    'name' => $workspace->name,
                    'shared' => $connection && $workspace->spotifyConnections->contains('id', $connection->id),
                ];
            });

        return Inertia::render('User/SpotifyStudio', [
            'connection' => $connection ? [
                'display_name' => $connection->display_name,
                'image_url' => $connection->image_url,
                'connected_at' => $connection->connected_at,
                'expires_at' => $connection->expires_at,
                'revoked' => (bool) $connection->revoked_at,
            ] : null,
            'profile' => null,
            'playlists' => $playlists,
            'shared_workspaces' => $sharedWorkspaces,
            'album_aliases' => SpotifyAlbumAlias::where('user_id', $request->user()->id)
                ->pluck('alias_name', 'spotify_album_id'),
        ]);
    }

    public function connect(Request $request): RedirectResponse
    {
        $url = $this->spotify->authorizationUrl();
        if (!$url) {
            return redirect()->back()->with('error', 'Configure the Spotify client ID and secret in API Key Manager.');
        }
        return redirect()->away($url);
    }

    public function callback(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['nullable', 'string'],
            'state' => ['nullable', 'string'],
            'error' => ['nullable', 'string'],
        ]);

        if (!$this->consumeOAuthState($request->input('state'))) {
            return redirect()->route('user.spotify.index')->with('error', 'Invalid Spotify OAuth state.');
        }

        if ($request->error) {
            return redirect()->route('user.spotify.index')->with('error', 'Spotify authorization was denied.');
        }

        $tokens = $this->spotify->exchangeCode($request->string('code')->toString());
        if (!$tokens) {
            return redirect()->route('user.spotify.index')->with('error', 'Spotify rejected the authorization code.');
        }

        $profileResponse = Http::withToken($tokens['access_token'])->get('https://api.spotify.com/v1/me');
        if ($profileResponse->failed()) {
            return redirect()->route('user.spotify.index')->with('error', 'Could not load the authorised Spotify account.');
        }

        $profile = $profileResponse->json();
        $spotifyUserId = $profile['id'] ?? null;
        $userId = $request->user()->id;
        $connectionAttributes = [
            'spotify_user_id' => $spotifyUserId,
            'display_name' => $profile['display_name'] ?? $spotifyUserId,
            'country' => null,
            'product' => null,
            'image_url' => $profile['images'][0]['url'] ?? null,
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'scopes' => implode(' ', explode(' ', $tokens['scope'] ?? '')),
            'expires_at' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
            'connected_at' => now(),
            'revoked_at' => null,
        ];

        try {
            $accountLinkedElsewhere = DB::transaction(function () use ($spotifyUserId, $userId, $connectionAttributes) {
                $currentConnection = SpotifyConnection::where('user_id', $userId)
                    ->lockForUpdate()
                    ->first();
                $existingConnection = $spotifyUserId
                    ? SpotifyConnection::where('spotify_user_id', $spotifyUserId)
                        ->lockForUpdate()
                        ->first()
                    : null;

                if ($existingConnection && (int) $existingConnection->user_id !== (int) $userId) {
                    if (!$existingConnection->revoked_at) {
                        return true;
                    }

                    if ($currentConnection) {
                        $existingConnection->spotify_user_id = null;
                        $existingConnection->save();
                    } else {
                        $existingConnection->user_id = $userId;
                        $existingConnection->save();
                    }
                }

                SpotifyConnection::updateOrCreate(
                    ['user_id' => $userId],
                    $connectionAttributes
                );

                return false;
            });

            if ($accountLinkedElsewhere) {
                return $this->spotifyAccountConflictRedirect();
            }
        } catch (QueryException $exception) {
            $accountLinkedElsewhere = $spotifyUserId
                && SpotifyConnection::where('spotify_user_id', $spotifyUserId)
                    ->where('user_id', '!=', $request->user()->id)
                    ->exists();

            if (!$accountLinkedElsewhere) {
                throw $exception;
            }

            return $this->spotifyAccountConflictRedirect();
        }

        return redirect()->route('user.spotify.index')->with('success', 'Spotify account connected.');
    }

    private function consumeOAuthState(?string $state): bool
    {
        if (!$state) {
            return false;
        }

        $states = session('spotify_oauth_states', []);
        if (!is_array($states)) {
            $states = [];
        }

        $expiresAt = $states[$state] ?? null;
        $validStoredState = is_numeric($expiresAt) && (int) $expiresAt >= now()->getTimestamp();
        $legacyState = (string) session('spotify_oauth_state', '');
        $validLegacyState = $legacyState !== '' && hash_equals($legacyState, $state);

        if (!$validStoredState && !$validLegacyState) {
            return false;
        }

        if ($validStoredState) {
            unset($states[$state]);
            if ($states) {
                session()->put('spotify_oauth_states', $states);
            } else {
                session()->forget('spotify_oauth_states');
            }
        }

        if ($validLegacyState) {
            session()->forget('spotify_oauth_state');
        }

        return true;
    }

    private function spotifyAccountConflictRedirect(): RedirectResponse
    {
        return redirect()->route('user.spotify.index')->with(
            'error',
            'This Spotify account is already connected to another Vibely account. Disconnect it there before connecting it here.'
        );
    }

    public function disconnect(Request $request): RedirectResponse
    {
        $request->validate([
            'confirmed' => ['required', 'accepted'],
        ]);

        $connection = $request->user()->spotifyConnection;
        if ($connection) {
            $connection->disconnect();
        }
        return redirect()->back()->with('success', 'Spotify account disconnected.');
    }

    public function createPlaylist(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:300'],
            'public' => ['boolean'],
            'workspace_id' => ['nullable', 'integer', 'exists:workspaces,id'],
            'approved' => ['required', 'accepted'],
        ]);

        $connection = $this->resolveConnection($request, $validated['workspace_id'] ?? null);
        if (!$connection || $connection->revoked_at) {
            return redirect()->back()->with('error', 'Connect a Spotify account first.');
        }

        $response = $this->spotify->mutate('POST', 'me/playlists', $connection, [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? '',
            'public' => (bool) ($validated['public'] ?? false),
        ]);

        $this->logOperation($request, 'playlist.create', $response?->json('id'), $response ? 'success' : 'failed', $validated['workspace_id'] ?? null);

        if (!$response) {
            $error = $this->spotify->lastError();
            $redirect = redirect()->back()->with('error', $error['message'] ?? 'Spotify could not create the playlist.');
            if (($error['retry_after'] ?? 0) > 0) {
                $redirect->withHeaders(['Retry-After' => (string) $error['retry_after']]);
            }
            return $redirect;
        }

        return $response
            ? redirect()->back()->with('success', 'Playlist created in Spotify.')
            : redirect()->back()->with('error', 'Spotify could not create the playlist.');
    }

    public function likedTracks(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'offset' => ['sometimes', 'integer', 'min:0', 'max:100000'],
        ]);

        $connection = $this->resolveConnection($request, null);
        if (!$connection || $connection->revoked_at) {
            return response()->json(['error' => 'An authorised Spotify account is unavailable.'], 403);
        }

        $limit = (int) ($validated['limit'] ?? 50);
        $offset = (int) ($validated['offset'] ?? 0);
        $response = $this->spotify->get('me/tracks', $connection, [
            'limit' => $limit,
            'offset' => $offset,
        ]);
        if (!$response) {
            $error = $this->spotify->lastError();
            return response()->json([
                'error' => $error['message'] ?? 'Spotify Liked Songs are unavailable.',
            ], 502);
        }

        $items = $response->json('items', []);
        $total = (int) $response->json('total', 0);

        return response()->json([
            'items' => $items,
            'total' => $total,
            'next_offset' => $offset + count($items) < $total ? $offset + count($items) : null,
        ]);
    }

    public function updatePlaylist(Request $request, string $playlistId): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:300'],
            'public' => ['nullable', 'boolean'],
            'workspace_id' => ['nullable', 'integer', 'exists:workspaces,id'],
            'approved' => ['required', 'accepted'],
        ]);

        $connection = $this->resolveConnection($request, $validated['workspace_id'] ?? null);
        if (!$connection) {
            return redirect()->back()->with('error', 'An authorised Spotify account is unavailable.');
        }
        if (!$this->ensureEditablePlaylist($connection, $playlistId)) {
            return redirect()->back()->with('error', 'This playlist is not owned or authorised for collaboration by the connected Spotify account.');
        }

        $payload = array_filter([
            'name' => $validated['name'] ?? null,
            'description' => array_key_exists('description', $validated) ? $validated['description'] : null,
            'public' => array_key_exists('public', $validated) ? (bool) $validated['public'] : null,
        ], fn ($value) => $value !== null);

        $response = $this->spotify->mutate('PUT', "playlists/{$playlistId}", $connection, $payload);
        $this->logOperation($request, 'playlist.update', $playlistId, $response ? 'success' : 'failed', $validated['workspace_id'] ?? null);

        return $response
            ? redirect()->back()->with('success', 'Playlist updated in Spotify.')
            : $this->spotifyErrorRedirect('Spotify could not update the playlist.');
    }

    public function updateTracks(Request $request, string $playlistId): RedirectResponse
    {
        $validated = $request->validate([
            'uris' => ['required', 'array', 'min:1'],
            'uris.*' => ['required', 'string', 'starts_with:spotify:track:'],
            'workspace_id' => ['nullable', 'integer', 'exists:workspaces,id'],
            'approved' => ['required', 'accepted'],
        ]);

        $connection = $this->resolveConnection($request, $validated['workspace_id'] ?? null);
        if (!$connection) {
            return redirect()->back()->with('error', 'An authorised Spotify account is unavailable.');
        }
        if (!$this->ensureEditablePlaylist($connection, $playlistId)) {
            return redirect()->back()->with('error', 'This playlist is not owned or authorised for collaboration by the connected Spotify account.');
        }

        $response = $this->spotify->mutate('POST', "playlists/{$playlistId}/items", $connection, [
            'uris' => $validated['uris'],
        ]);
        $this->logOperation($request, 'playlist.tracks.add', $playlistId, $response ? 'success' : 'failed', $validated['workspace_id'] ?? null);

        return $response
            ? redirect()->back()->with('success', 'Tracks added to the Spotify playlist.')
            : $this->spotifyErrorRedirect('Spotify could not add the tracks.');
    }

    public function reorderTrack(Request $request, string $playlistId): RedirectResponse
    {
        $validated = $request->validate([
            'range_start' => ['required', 'integer', 'min:0'],
            'insert_before' => ['required', 'integer', 'min:0'],
            'workspace_id' => ['nullable', 'integer', 'exists:workspaces,id'],
            'approved' => ['required', 'accepted'],
        ]);

        $connection = $this->resolveConnection($request, $validated['workspace_id'] ?? null);
        if (!$connection) {
            return redirect()->back()->with('error', 'An authorised Spotify account is unavailable.');
        }
        if (!$this->ensureEditablePlaylist($connection, $playlistId)) {
            return redirect()->back()->with('error', 'This playlist is not owned or authorised for collaboration.');
        }

        $response = $this->spotify->mutate(
            'PUT',
            "playlists/{$playlistId}/items",
            $connection,
            [
                'range_start' => $validated['range_start'],
                'insert_before' => $validated['insert_before'],
            ]
        );
        $this->logOperation(
            $request,
            'playlist.tracks.reorder',
            $playlistId,
            $response ? 'success' : 'failed',
            $validated['workspace_id'] ?? null
        );

        return $response
            ? redirect()->back()->with('success', 'Track order updated in Spotify.')
            : $this->spotifyErrorRedirect('Spotify could not reorder the track.');
    }

    public function removeTracks(Request $request, string $playlistId): RedirectResponse
    {
        $validated = $request->validate([
            'tracks' => ['sometimes', 'array', 'min:1', 'max:10000'],
            'tracks.*.uri' => ['required_with:tracks', 'string', 'starts_with:spotify:track:'],
            'tracks.*.positions' => ['nullable', 'array', 'min:1'],
            'tracks.*.positions.*' => ['integer', 'min:0'],
            'uris' => ['required_without:tracks', 'array', 'min:1', 'max:100'],
            'uris.*' => ['required_with:uris', 'string', 'starts_with:spotify:track:'],
            'workspace_id' => ['nullable', 'integer', 'exists:workspaces,id'],
            'approved' => ['required', 'accepted'],
        ]);

        $connection = $this->resolveConnection($request, $validated['workspace_id'] ?? null);
        if (!$connection) {
            return redirect()->back()->with('error', 'An authorised Spotify account is unavailable.');
        }
        if (!$this->ensureEditablePlaylist($connection, $playlistId)) {
            return redirect()->back()->with('error', 'This playlist is not owned or authorised for collaboration by the connected Spotify account.');
        }

        $tracks = $validated['tracks'] ?? array_map(
            fn (string $uri) => ['uri' => $uri],
            $validated['uris']
        );
        $allItems = $this->getPlaylistTrackItems($playlistId, $connection);
        if ($allItems === null) {
            return redirect()->back()->with('error', 'Spotify could not verify the current playlist tracks.');
        }

        foreach ($tracks as $track) {
            foreach ($track['positions'] ?? [] as $position) {
                if (($allItems[$position]['track']['uri'] ?? null) !== $track['uri']) {
                    return redirect()->back()->with('error', 'The playlist changed before those tracks could be removed. Reload it and try again.');
                }
            }
        }

        $response = null;
        $removedBatches = 0;
        foreach (array_chunk($tracks, 100) as $trackBatch) {
            $response = $this->spotify->mutate('DELETE', "playlists/{$playlistId}/items", $connection, [
                'tracks' => $trackBatch,
            ]);
            if (!$response) {
                $this->logOperation($request, 'playlist.tracks.remove', $playlistId, 'failed', $validated['workspace_id'] ?? null);
                $error = $this->spotify->lastError();
                $message = $removedBatches > 0
                    ? 'Spotify removed some tracks, but a later batch failed. Reload the playlist to check its current contents.'
                    : ($error['message'] ?? 'Spotify could not remove the selected tracks.');
                $redirect = redirect()->back()->with('error', $message);
                if (($error['retry_after'] ?? 0) > 0) {
                    $redirect->headers->set('Retry-After', (string) $error['retry_after']);
                }
                return $redirect;
            }
            $removedBatches++;
        }
        $this->logOperation($request, 'playlist.tracks.remove', $playlistId, 'success', $validated['workspace_id'] ?? null);

        return $response
            ? redirect()->back()->with('success', 'Selected tracks removed from the Spotify playlist.')
            : $this->spotifyErrorRedirect('Spotify could not remove the tracks.');
    }

    public function playlistDetails(Request $request, string $playlistId): JsonResponse
    {
        $connection = $this->resolveConnection($request, $request->integer('workspace_id') ?: null);
        if (!$connection) {
            return response()->json(['error' => 'An authorised Spotify account is unavailable.'], 403);
        }

        $response = $this->spotify->get("playlists/{$playlistId}", $connection);
        if (!$response) {
            return response()->json(['error' => 'Spotify playlist details are unavailable.'], 502);
        }

        $playlist = $response->json();
        $items = $this->getPlaylistTrackItems($playlistId, $connection);
        if ($items === null) {
            return response()->json(['error' => 'Spotify playlist tracks are unavailable.'], 502);
        }
        [$items, $genresAvailable] = $this->addArtistGenres($items, $connection);
        $playlist['tracks'] = array_merge($playlist['tracks'] ?? [], [
            'items' => $items,
            'total' => count($items),
            'offset' => 0,
            'next' => null,
        ]);
        $playlist['genre_data_available'] = $genresAvailable;

        return response()->json($playlist);
    }

    public function updateAlbumAlias(Request $request, string $albumId): JsonResponse
    {
        if (!preg_match('/^[A-Za-z0-9]{1,100}$/', $albumId)) {
            return response()->json(['message' => 'The Spotify album ID is invalid.'], 422);
        }

        $validated = $request->validate([
            'album_name' => ['required', 'string', 'max:255'],
            'alias_name' => ['required', 'string', 'max:255'],
        ]);

        $alias = SpotifyAlbumAlias::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'spotify_album_id' => $albumId,
            ],
            [
                'album_name' => $validated['album_name'],
                'alias_name' => $validated['alias_name'],
            ]
        );

        return response()->json([
            'album_id' => $alias->spotify_album_id,
            'alias_name' => $alias->alias_name,
        ]);
    }

    public function deleteAlbumAlias(Request $request, string $albumId): JsonResponse
    {
        if (!preg_match('/^[A-Za-z0-9]{1,100}$/', $albumId)) {
            return response()->json(['message' => 'The Spotify album ID is invalid.'], 422);
        }

        SpotifyAlbumAlias::where('user_id', $request->user()->id)
            ->where('spotify_album_id', $albumId)
            ->delete();

        return response()->json(['deleted' => true]);
    }

    public function duplicateTracks(Request $request, string $playlistId): JsonResponse
    {
        $connection = $this->resolveConnection($request, $request->integer('workspace_id') ?: null);
        if (!$connection) {
            return response()->json(['error' => 'An authorised Spotify account is unavailable.'], 403);
        }
        if (!$this->ensureEditablePlaylist($connection, $playlistId)) {
            return response()->json(['error' => 'This playlist is not owned or authorised for collaboration.'], 403);
        }

        $items = $this->getPlaylistTrackItems($playlistId, $connection);
        if ($items === null) {
            return response()->json(['error' => 'Spotify track data is unavailable.'], 502);
        }
        $seen = [];
        $duplicates = [];

        foreach ($items as $position => $item) {
            $uri = $item['track']['uri'] ?? null;
            $name = $item['track']['name'] ?? 'Unknown track';
            if (!$uri) {
                continue;
            }

            if (isset($seen[$uri])) {
                $duplicates[] = [
                    'uri' => $uri,
                    'position' => $position,
                    'name' => $name,
                ];
            } else {
                $seen[$uri] = true;
            }
        }

        return response()->json([
            'count' => count($duplicates),
            'duplicates' => $duplicates,
        ]);
    }

    public function removeDuplicateTracks(Request $request, string $playlistId): RedirectResponse
    {
        $validated = $request->validate([
            'workspace_id' => ['nullable', 'integer', 'exists:workspaces,id'],
            'approved' => ['required', 'accepted'],
        ]);

        $connection = $this->resolveConnection($request, $validated['workspace_id'] ?? null);
        if (!$connection) {
            return redirect()->back()->with('error', 'An authorised Spotify account is unavailable.');
        }
        if (!$this->ensureEditablePlaylist($connection, $playlistId)) {
            return redirect()->back()->with('error', 'This playlist is not owned or authorised for collaboration.');
        }

        $items = $this->getPlaylistTrackItems($playlistId, $connection);
        if ($items === null) {
            return redirect()->back()->with('error', 'Spotify track data is unavailable.');
        }

        $seen = [];
        $removeItems = [];
        foreach ($items as $position => $item) {
            $uri = $item['track']['uri'] ?? null;
            if (!$uri) {
                continue;
            }

            if (isset($seen[$uri])) {
                $removeItems[] = [
                    'uri' => $uri,
                    'positions' => [$position],
                ];
            } else {
                $seen[$uri] = true;
            }
        }

        if (!$removeItems) {
            return redirect()->back()->with('success', 'No duplicate tracks were found.');
        }

        $deleteResponse = $this->spotify->mutate('DELETE', "playlists/{$playlistId}/items", $connection, [
            'tracks' => $removeItems,
        ]);
        $this->logOperation(
            $request,
            'playlist.duplicates.remove',
            $playlistId,
            $deleteResponse ? 'success' : 'failed',
            $validated['workspace_id'] ?? null
        );

        return $deleteResponse
            ? redirect()->back()->with('success', count($removeItems) . ' duplicate track(s) removed from Spotify.')
            : redirect()->back()->with('error', 'Spotify could not remove duplicate tracks.');
    }

    public function duplicatePlaylist(Request $request, string $playlistId): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'workspace_id' => ['nullable', 'integer', 'exists:workspaces,id'],
            'approved' => ['required', 'accepted'],
        ]);

        $connection = $this->resolveConnection($request, $validated['workspace_id'] ?? null);
        if (!$connection) {
            return redirect()->back()->with('error', 'An authorised Spotify account is unavailable.');
        }

        $sourceResponse = $this->spotify->get("playlists/{$playlistId}", $connection);
        if (!$sourceResponse) {
            return redirect()->back()->with('error', 'Spotify could not read the source playlist.');
        }

        $source = $sourceResponse->json();
        $copyName = $validated['name'] ?? (($source['name'] ?? 'Playlist') . ' (Copy)');
        $copyName = mb_substr($copyName, 0, 100);
        $createResponse = $this->spotify->mutate(
            'POST',
            'me/playlists',
            $connection,
            [
                'name' => $copyName,
                'description' => $source['description'] ?? '',
                'public' => false,
            ]
        );

        if (!$createResponse || !$createResponse->json('id')) {
            $this->logOperation($request, 'playlist.duplicate', $playlistId, 'failed', $validated['workspace_id'] ?? null);
            return redirect()->back()->with('error', 'Spotify could not create the playlist copy.');
        }

        $copyId = $createResponse->json('id');
        $items = $this->getPlaylistTrackItems($playlistId, $connection);
        if ($items === null) {
            $this->logOperation($request, 'playlist.duplicate', $copyId, 'failed', $validated['workspace_id'] ?? null);
            return redirect()->back()->with('error', 'The copy was created, but Spotify track data could not be loaded.');
        }

        $uris = [];
        foreach ($items as $item) {
            $uri = $item['track']['uri'] ?? null;
            if ($uri) {
                $uris[] = $uri;
            }
        }

        foreach (array_chunk($uris, 100) as $chunk) {
            $addResponse = $this->spotify->mutate(
                'POST',
                "playlists/{$copyId}/items",
                $connection,
                ['uris' => $chunk]
            );
            if (!$addResponse) {
                $this->logOperation($request, 'playlist.duplicate', $copyId, 'failed', $validated['workspace_id'] ?? null);
                return redirect()->back()->with('error', 'The copy was created, but Spotify could not copy every track.');
            }
        }

        $this->logOperation(
            $request,
            'playlist.duplicate',
            $copyId,
            'success',
            $validated['workspace_id'] ?? null
        );

        return redirect()->back()->with('success', 'Playlist duplicated in Spotify.');
    }

    public function queue(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'operation' => ['required', 'in:playlist.create,playlist.create_from_source,playlist.create_from_selection,playlist.update,playlist.tracks.add,playlist.tracks.remove'],
            'spotify_resource_id' => ['nullable', 'string', 'max:100'],
            'payload' => ['required', 'array'],
            'payload.name' => ['required_if:operation,playlist.create_from_source,playlist.create_from_selection', 'nullable', 'string', 'max:100'],
            'payload.source' => ['required_if:operation,playlist.create_from_source', 'nullable', 'in:top_tracks,liked_tracks'],
            'payload.time_range' => ['nullable', 'in:short_term,medium_term,long_term'],
            'payload.public' => ['nullable', 'boolean'],
            'payload.uris' => ['sometimes', 'array', 'min:1', 'max:100'],
            'payload.uris.*' => ['required_with:payload.uris', 'string', 'starts_with:spotify:track:'],
            'payload.selected_uris' => ['required_if:operation,playlist.create_from_selection', 'array', 'min:1', 'max:10000'],
            'payload.selected_uris.*' => ['required_with:payload.selected_uris', 'string', 'starts_with:spotify:track:'],
            'payload.tracks' => ['sometimes', 'array', 'min:1', 'max:10000'],
            'payload.tracks.*.uri' => ['required_with:payload.tracks', 'string', 'starts_with:spotify:track:'],
            'payload.tracks.*.positions' => ['nullable', 'array', 'min:1'],
            'payload.tracks.*.positions.*' => ['integer', 'min:0'],
            'workspace_id' => ['nullable', 'integer', 'exists:workspaces,id'],
            'approved' => ['required', 'accepted'],
        ]);

        $workspaceId = $validated['workspace_id'] ?? null;
        $connection = $this->resolveConnection($request, $workspaceId);
        if (!$connection || $connection->revoked_at) {
            return response()->json([
                'error' => 'An authorised Spotify account is unavailable.',
            ], 403);
        }

        if (in_array($validated['operation'], ['playlist.update', 'playlist.tracks.add', 'playlist.tracks.remove'], true)) {
            if (!$validated['spotify_resource_id']) {
                return response()->json([
                    'error' => 'A Spotify playlist resource is required.',
                ], 422);
            }
            if (!$this->ensureEditablePlaylist($connection, $validated['spotify_resource_id'])) {
                return response()->json([
                    'error' => 'This playlist is not owned or authorised for collaboration.',
                ], 403);
            }
        }

        $requestId = (string) Str::uuid();
        SpotifyRequest::create([
            'id' => $requestId,
            'user_id' => $request->user()->id,
            'workspace_id' => $workspaceId,
            'operation' => $validated['operation'],
            'spotify_resource_id' => $validated['spotify_resource_id'] ?? null,
            'status' => 'queued',
            'payload' => $validated['payload'],
        ]);

        ProcessSpotifyRequest::dispatch($requestId);

        return response()->json([
            'request_id' => $requestId,
            'status' => 'queued',
        ], 202);
    }

    public function status(Request $request, string $spotifyRequest): JsonResponse
    {
        $queuedRequest = SpotifyRequest::whereKey($spotifyRequest)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$queuedRequest) {
            return response()->json([
                'error' => 'Queued Spotify request not found.',
            ], 404);
        }

        return response()->json([
            'request_id' => $queuedRequest->id,
            'status' => $queuedRequest->status,
            'spotify_resource_id' => $queuedRequest->spotify_resource_id,
            'result' => $queuedRequest->result,
            'error' => $queuedRequest->error,
        ]);
    }

    public function refresh(Request $request): RedirectResponse
    {
        $connection = $request->user()->spotifyConnection;
        if (!$connection) {
            return redirect()->back()->with('error', 'No Spotify account is connected.');
        }

        return $this->spotify->refresh($connection)
            ? redirect()->back()->with('success', 'Spotify connection refreshed.')
            : redirect()->back()->with('error', 'Spotify could not refresh the connection. Reconnect it.');
    }

    private function getPlaylistTrackItems(string $playlistId, SpotifyConnection $connection): ?array
    {
        $allItems = [];
        $offset = 0;

        do {
            $response = $this->spotify->get(
                "playlists/{$playlistId}/items",
                $connection,
                ['limit' => 100, 'offset' => $offset]
            );
            if (!$response) {
                return null;
            }

            $items = $response->json('items', []);
            $items = array_map(function (array $entry): array {
                $entry['track'] = $entry['item'] ?? $entry['track'] ?? null;
                return $entry;
            }, $items);
            $allItems = array_merge($allItems, $items);
            $received = count($items);
            $offset += $received;
        } while ($received === 100);

        return $allItems;
    }

    private function addArtistGenres(array $items, SpotifyConnection $connection): array
    {
        $artistIds = [];
        foreach ($items as $item) {
            foreach ($item['track']['artists'] ?? [] as $artist) {
                if (!empty($artist['id'])) {
                    $artistIds[$artist['id']] = true;
                }
            }
        }

        $genresByArtist = [];
        $missingIds = [];
        foreach (array_keys($artistIds) as $artistId) {
            $cacheKey = 'spotify_artist_genres_' . $artistId;
            if (Cache::has($cacheKey)) {
                $genresByArtist[$artistId] = Cache::get($cacheKey, []);
            } else {
                $missingIds[] = $artistId;
            }
        }

        $genresAvailable = true;
        foreach (array_chunk($missingIds, 50) as $artistBatch) {
            $response = $this->spotify->get('artists', $connection, [
                'ids' => implode(',', $artistBatch),
            ]);
            if (!$response) {
                $genresAvailable = false;
                continue;
            }

            foreach ($response->json('artists', []) as $artist) {
                if (!isset($artist['id'])) {
                    continue;
                }
                $genres = array_values(array_unique($artist['genres'] ?? []));
                $genresByArtist[$artist['id']] = $genres;
                Cache::put('spotify_artist_genres_' . $artist['id'], $genres, now()->addDay());
            }
        }

        foreach ($items as &$item) {
            if (empty($item['track'])) {
                continue;
            }
            $genres = [];
            foreach ($item['track']['artists'] ?? [] as $artist) {
                $genres = array_merge($genres, $genresByArtist[$artist['id'] ?? ''] ?? []);
            }
            $item['track']['genres'] = array_values(array_unique($genres));
        }
        unset($item);

        return [$items, $genresAvailable];
    }

    private function ensureEditablePlaylist(SpotifyConnection $connection, string $playlistId): bool
    {
        $response = $this->spotify->get("playlists/{$playlistId}", $connection);
        if (!$response) {
            return false;
        }

        $playlist = $response->json();
        $ownerId = $playlist['owner']['id'] ?? null;
        $collaborative = (bool) ($playlist['collaborative'] ?? false);

        return $ownerId === $connection->spotify_user_id || $collaborative;
    }

    private function resolveConnection(Request $request, ?int $workspaceId): ?SpotifyConnection
    {
        if (!$workspaceId) {
            return $request->user()->spotifyConnection;
        }

        $workspace = $request->user()->workspaces()->where('workspaces.id', $workspaceId)->first();
        if (!$workspace) {
            abort(403);
        }

        $membership = $workspace->memberships()->where('user_id', $request->user()->id)->first();
        if (!$membership) {
            abort(403);
        }
        $this->authorize('managePlaylists', $workspace);

        $association = $workspace->spotifyConnections()
            ->wherePivotNull('revoked_at')
            ->first();

        return $association ?: null;
    }

    private function spotifyErrorRedirect(string $fallback): RedirectResponse
    {
        $error = $this->spotify->lastError();
        $redirect = redirect()->back()->with(
            'error',
            $error['message'] ?? $fallback
        );

        if (($error['retry_after'] ?? 0) > 0) {
            $redirect->headers->set('Retry-After', (string) $error['retry_after']);
        }

        return $redirect;
    }

    private function logOperation(Request $request, string $operation, ?string $resourceId, string $status, ?int $workspaceId = null): void
    {
        SpotifyOperationLog::create([
            'user_id' => $request->user()->id,
            'workspace_id' => $workspaceId,
            'operation' => $operation,
            'spotify_resource_id' => $resourceId,
            'status' => $status,
        ]);
    }
}
