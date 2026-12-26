<?php

namespace App\Jobs;

use App\Models\SpotifyOperationLog;
use App\Models\SpotifyRequest;
use App\Models\User;
use App\Services\SpotifyAccountService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessSpotifyRequest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [5, 15];
    public int $timeout = 120;

    public function __construct(public string $requestId)
    {
    }

    public function handle(SpotifyAccountService $spotify): void
    {
        $request = SpotifyRequest::find($this->requestId);
        if (!$request) {
            return;
        }

        $request->update(['status' => 'processing']);
        $user = User::find($request->user_id);
        if (!$user) {
            $request->update(['status' => 'failed', 'error' => 'The Spotify request owner is unavailable.']);
            return;
        }

        $connection = $user->spotifyConnection;
        if (!$connection || $connection->revoked_at) {
            $request->update(['status' => 'failed', 'error' => 'The Spotify account is disconnected or revoked.']);
            return;
        }

        $payload = $request->payload ?? [];
        $operation = $request->operation;
        $response = null;

        try {
            if ($operation === 'playlist.create_from_source') {
                $this->createPlaylistFromSource($request, $connection, $spotify, $payload);
                return;
            } elseif ($operation === 'playlist.create_from_selection') {
                $this->createPlaylistFromSelection($request, $connection, $spotify, $payload);
                return;
            } elseif ($operation === 'playlist.create') {
                $response = $spotify->mutate('POST', 'me/playlists', $connection, [
                    'name' => $payload['name'],
                    'description' => $payload['description'] ?? '',
                    'public' => (bool) ($payload['public'] ?? false),
                ]);
                if ($response) {
                    $request->update(['spotify_resource_id' => $response->json('id')]);
                }
            } elseif ($operation === 'playlist.update') {
                $response = $spotify->mutate(
                    'PUT',
                    'playlists/' . $request->spotify_resource_id,
                    $connection,
                    $payload
                );
            } elseif ($operation === 'playlist.tracks.add') {
                $response = $spotify->mutate(
                    'POST',
                    'playlists/' . $request->spotify_resource_id . '/items',
                    $connection,
                    ['uris' => $payload['uris'] ?? []]
                );
            } elseif ($operation === 'playlist.tracks.remove') {
                $tracks = $payload['tracks'] ?? array_map(
                    fn (string $uri) => ['uri' => $uri],
                    $payload['uris'] ?? []
                );
                $removedBatches = 0;
                foreach (array_chunk($tracks, 100) as $batch) {
                    $response = $spotify->mutate(
                        'DELETE',
                        'playlists/' . $request->spotify_resource_id . '/items',
                        $connection,
                        ['tracks' => $batch]
                    );
                    if (!$response) {
                        if ($removedBatches === 0 && ($delay = $this->retryDelayFor($spotify->lastError())) !== null) {
                            $request->update(['status' => 'queued', 'error' => null]);
                            $this->release($delay);
                            return;
                        }
                        break;
                    }
                    $removedBatches++;
                }
            } else {
                throw new \RuntimeException('Unsupported queued Spotify operation.');
            }

            if (!$response) {
                $error = $spotify->lastError();
                if ($operation !== 'playlist.tracks.remove' && ($delay = $this->retryDelayFor($error)) !== null) {
                    $request->update(['status' => 'queued', 'error' => null]);
                    $this->release($delay);
                    return;
                }

                $request->update([
                    'status' => 'failed',
                    'error' => $error['message'] ?? 'Spotify could not complete the operation.',
                ]);
                $this->log($request, 'failed');
                return;
            }

            $request->update([
                'status' => 'completed',
                'result' => $response->json() ?: ['completed' => true],
                'error' => null,
            ]);
            $this->log($request, 'success');
        } catch (\Throwable $exception) {
            if ($this->job && $this->attempts() < $this->tries && !$request->spotify_resource_id) {
                $request->update(['status' => 'queued', 'error' => null]);
                throw $exception;
            }

            report($exception);
            $request->update([
                'status' => 'failed',
                'error' => 'The queued Spotify operation failed unexpectedly.',
            ]);
            $this->log($request, 'failed');
        }
    }

    private function createPlaylistFromSource(
        SpotifyRequest $request,
        \App\Models\SpotifyConnection $connection,
        SpotifyAccountService $spotify,
        array $payload
    ): void {
        $source = $payload['source'] ?? '';
        $uris = [];
        $offset = 0;

        do {
            $path = $source === 'top_tracks' ? 'me/top/tracks' : 'me/tracks';
            $query = ['limit' => 50];
            if ($source === 'top_tracks') {
                $query['time_range'] = $payload['time_range'] ?? 'medium_term';
            } else {
                $query['offset'] = $offset;
            }

            $response = $spotify->get($path, $connection, $query);
            if (!$response) {
                $error = $spotify->lastError();
                if (($delay = $this->retryDelayFor($error)) !== null) {
                    $request->update(['status' => 'queued', 'error' => null]);
                    $this->release($delay);
                    return;
                }

                $request->update([
                    'status' => 'failed',
                    'error' => $error['message'] ?? 'Spotify could not load the selected music source.',
                ]);
                $this->log($request, 'failed');
                return;
            }

            $items = $response->json('items', []);
            foreach ($items as $item) {
                $track = $source === 'top_tracks' ? $item : ($item['track'] ?? []);
                $uri = $track['uri'] ?? null;
                if ($uri && str_starts_with($uri, 'spotify:track:')) {
                    $uris[] = $uri;
                }
            }

            if ($source !== 'liked_tracks') {
                break;
            }
            $offset += count($items);
        } while (count($items) === 50);

        if (!$uris) {
            $request->update([
                'status' => 'failed',
                'error' => $source === 'liked_tracks'
                    ? 'No Spotify Liked Songs were available to add.'
                    : 'Spotify returned no Top Tracks for this time range.',
            ]);
            $this->log($request, 'failed');
            return;
        }

        $sourceName = $source === 'liked_tracks' ? 'Spotify Liked Songs' : 'Spotify Top Tracks';
        $createResponse = $spotify->mutate('POST', 'me/playlists', $connection, [
            'name' => $payload['name'],
            'description' => 'Created with Vibely from ' . $sourceName . '.',
            'public' => (bool) ($payload['public'] ?? false),
        ]);
        if (!$createResponse || !$createResponse->json('id')) {
            $error = $spotify->lastError();
            if (!$request->spotify_resource_id && ($delay = $this->retryDelayFor($error)) !== null) {
                $request->update(['status' => 'queued', 'error' => null]);
                $this->release($delay);
                return;
            }

            $request->update([
                'status' => 'failed',
                'error' => $error['message'] ?? 'Spotify could not create the playlist.',
            ]);
            $this->log($request, 'failed');
            return;
        }

        $playlistId = $createResponse->json('id');
        $request->update(['spotify_resource_id' => $playlistId]);
        $addedCount = 0;

        foreach (array_chunk($uris, 100) as $uriBatch) {
            $addResponse = $spotify->mutate(
                'POST',
                "playlists/{$playlistId}/items",
                $connection,
                ['uris' => $uriBatch]
            );
            if (!$addResponse) {
                $request->update([
                    'status' => 'failed',
                    'error' => "Spotify created the playlist, but only {$addedCount} of " . count($uris) . ' tracks were added. Open the playlist in Spotify to review it.',
                ]);
                $this->log($request, 'failed');
                return;
            }
            $addedCount += count($uriBatch);
        }

        $request->update([
            'status' => 'completed',
            'result' => [
                'source' => $source,
                'track_count' => $addedCount,
            ],
            'error' => null,
        ]);
        $this->log($request, 'success');
    }

    private function createPlaylistFromSelection(
        SpotifyRequest $request,
        \App\Models\SpotifyConnection $connection,
        SpotifyAccountService $spotify,
        array $payload
    ): void {
        $uris = $payload['selected_uris'] ?? [];
        $totalTracks = count($uris);
        $request->update([
            'result' => [
                'progress' => 0,
                'progress_message' => 'Creating your Spotify playlist…',
                'completed_tracks' => 0,
                'total_tracks' => $totalTracks,
            ],
        ]);
        $createResponse = $spotify->mutate('POST', 'me/playlists', $connection, [
            'name' => $payload['name'],
            'description' => 'Created with Vibely from selected Spotify Liked Songs.',
            'public' => (bool) ($payload['public'] ?? false),
        ]);
        if (!$createResponse || !$createResponse->json('id')) {
            $error = $spotify->lastError();
            if (!$request->spotify_resource_id && ($delay = $this->retryDelayFor($error)) !== null) {
                $request->update(['status' => 'queued', 'error' => null]);
                $this->release($delay);
                return;
            }

            $request->update([
                'status' => 'failed',
                'error' => $error['message'] ?? 'Spotify could not create the playlist.',
            ]);
            $this->log($request, 'failed');
            return;
        }

        $playlistId = $createResponse->json('id');
        $request->update([
            'spotify_resource_id' => $playlistId,
            'result' => [
                'progress' => 5,
                'progress_message' => 'Playlist created. Preparing selected songs…',
                'completed_tracks' => 0,
                'total_tracks' => $totalTracks,
            ],
        ]);
        $addedCount = 0;

        foreach (array_chunk($uris, 100) as $uriBatch) {
            $addResponse = $spotify->mutate(
                'POST',
                "playlists/{$playlistId}/items",
                $connection,
                ['uris' => $uriBatch]
            );
            if (!$addResponse) {
                $request->update([
                    'status' => 'failed',
                    'error' => "Spotify created the playlist, but only {$addedCount} of " . count($uris) . ' selected tracks were added. Open the playlist in Spotify to review it.',
                ]);
                $this->log($request, 'failed');
                return;
            }
            $addedCount += count($uriBatch);
            $request->update([
                'result' => [
                    'progress' => 5 + (int) floor(90 * $addedCount / max(1, $totalTracks)),
                    'progress_message' => "Adding songs ({$addedCount} of {$totalTracks})…",
                    'completed_tracks' => $addedCount,
                    'total_tracks' => $totalTracks,
                ],
            ]);
        }

        $request->update([
            'status' => 'completed',
            'result' => [
                'source' => 'selected_liked_tracks',
                'track_count' => $addedCount,
                'progress' => 100,
                'progress_message' => 'Playlist created successfully.',
                'completed_tracks' => $addedCount,
                'total_tracks' => $totalTracks,
            ],
            'error' => null,
        ]);
        $this->log($request, 'success');
    }

    private function retryDelayFor(?array $error): ?int
    {
        if (!$this->job || $this->attempts() >= $this->tries || !$error) {
            return null;
        }

        if (($error['type'] ?? null) === 'rate_limited') {
            return max(1, min(60, (int) ($error['retry_after'] ?? 5)));
        }

        if ((int) ($error['status'] ?? 0) >= 500) {
            return $this->backoff[$this->attempts() - 1] ?? 10;
        }

        return null;
    }

    private function log(SpotifyRequest $request, string $status): void
    {
        SpotifyOperationLog::create([
            'user_id' => $request->user_id,
            'workspace_id' => $request->workspace_id,
            'operation' => $request->operation,
            'spotify_resource_id' => $request->spotify_resource_id,
            'status' => $status,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        SpotifyRequest::whereKey($this->requestId)->update([
            'status' => 'failed',
            'error' => 'The queued Spotify operation could not be completed.',
        ]);
    }
}
