<?php

namespace Tests\Feature;

use App\Jobs\ProcessSpotifyRequest;
use App\Models\SpotifyAlbumAlias;
use App\Models\SpotifyConnection;
use App\Models\SpotifyRequest;
use App\Models\User;
use App\Services\SpotifyAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SpotifyStudioEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_connect_requests_top_tracks_and_liked_songs_access(): void
    {
        config([
            'services.spotify.client_id' => 'spotify-client-id',
            'services.spotify.client_secret' => 'spotify-client-secret',
        ]);
        Cache::forget('api_credentials_spotify');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('user.spotify.connect'));
        parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        $this->assertContains('user-top-read', explode(' ', $query['scope'] ?? ''));
        $this->assertContains('user-library-read', explode(' ', $query['scope'] ?? ''));
    }

    public function test_album_aliases_are_private_to_the_user_and_can_be_restored(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)
            ->putJson('/user/spotify/albums/album123/alias', [
                'album_name' => 'Original Album',
                'alias_name' => 'Late Night Drive',
            ])
            ->assertOk()
            ->assertJsonPath('alias_name', 'Late Night Drive');

        $this->assertDatabaseHas('spotify_album_aliases', [
            'user_id' => $owner->id,
            'spotify_album_id' => 'album123',
            'alias_name' => 'Late Night Drive',
        ]);
        $this->assertSame(0, SpotifyAlbumAlias::where('user_id', $other->id)->count());

        $this->actingAs($other)
            ->deleteJson('/user/spotify/albums/album123/alias')
            ->assertOk();
        $this->assertDatabaseHas('spotify_album_aliases', [
            'user_id' => $owner->id,
            'spotify_album_id' => 'album123',
        ]);

        $this->actingAs($owner)
            ->deleteJson('/user/spotify/albums/album123/alias')
            ->assertOk();
        $this->assertDatabaseMissing('spotify_album_aliases', [
            'user_id' => $owner->id,
            'spotify_album_id' => 'album123',
        ]);
    }

    public function test_personal_playlist_builder_queues_only_valid_sources(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $this->createConnection($user);

        $this->actingAs($user)
            ->postJson('/user/spotify/queue', [
                'operation' => 'playlist.create_from_source',
                'payload' => [
                    'name' => 'My Top Tracks',
                    'source' => 'top_tracks',
                    'time_range' => 'medium_term',
                ],
                'approved' => true,
            ])
            ->assertAccepted()
            ->assertJsonPath('status', 'queued');

        Queue::assertPushed(ProcessSpotifyRequest::class);
        $this->assertDatabaseHas('spotify_requests', [
            'user_id' => $user->id,
            'operation' => 'playlist.create_from_source',
            'status' => 'queued',
        ]);

        $this->actingAs($user)
            ->postJson('/user/spotify/queue', [
                'operation' => 'playlist.create_from_source',
                'payload' => [
                    'name' => 'Unsupported',
                    'source' => 'recently_played',
                ],
                'approved' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('payload.source');
    }

    public function test_liked_tracks_endpoint_returns_the_requested_spotify_page(): void
    {
        $user = User::factory()->create();
        $connection = $this->createConnection($user);
        $connection->update(['access_token' => 'owner-access-token']);

        Http::fake(function ($httpRequest) {
            if (parse_url($httpRequest->url(), PHP_URL_PATH) === '/v1/me/tracks') {
                return Http::response([
                    'items' => [[
                        'track' => [
                            'id' => 'liked-track-21',
                            'name' => 'Liked song',
                            'uri' => 'spotify:track:liked-track-21',
                        ],
                    ]],
                    'total' => 61,
                ], 200);
            }

            return Http::response([], 404);
        });

        $this->actingAs($user)
            ->getJson(route('user.spotify.liked-tracks', ['limit' => 20, 'offset' => 20]))
            ->assertOk()
            ->assertJsonPath('items.0.track.name', 'Liked song')
            ->assertJsonPath('total', 61)
            ->assertJsonPath('next_offset', 21);

        Http::assertSent(fn ($httpRequest) => parse_url($httpRequest->url(), PHP_URL_PATH) === '/v1/me/tracks'
            && $httpRequest->hasHeader('Authorization', 'Bearer owner-access-token'));
    }

    public function test_selected_liked_songs_can_be_queued_into_a_new_playlist(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $this->createConnection($user);

        $this->actingAs($user)
            ->postJson('/user/spotify/queue', [
                'operation' => 'playlist.create_from_selection',
                'payload' => [
                    'name' => 'Road Trip Mix',
                    'public' => false,
                    'selected_uris' => ['spotify:track:one', 'spotify:track:two'],
                ],
                'approved' => true,
            ])
            ->assertAccepted()
            ->assertJsonPath('status', 'queued');

        Queue::assertPushed(ProcessSpotifyRequest::class);
        $this->assertDatabaseHas('spotify_requests', [
            'user_id' => $user->id,
            'operation' => 'playlist.create_from_selection',
            'status' => 'queued',
        ]);
    }

    public function test_spotify_request_status_returns_live_playlist_progress(): void
    {
        $user = User::factory()->create();
        $request = SpotifyRequest::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $user->id,
            'operation' => 'playlist.create_from_selection',
            'status' => 'processing',
            'payload' => [],
            'result' => [
                'progress' => 49,
                'progress_message' => 'Adding songs (50 of 101)…',
                'completed_tracks' => 50,
                'total_tracks' => 101,
            ],
        ]);

        $this->actingAs($user)
            ->getJson(route('user.spotify.request-status', $request->id))
            ->assertOk()
            ->assertJsonPath('status', 'processing')
            ->assertJsonPath('result.progress', 49)
            ->assertJsonPath('result.completed_tracks', 50)
            ->assertJsonPath('result.total_tracks', 101);
    }

    public function test_selected_liked_song_playlist_job_adds_tracks_in_spotify_sized_batches(): void
    {
        $user = User::factory()->create();
        $this->createConnection($user);
        $uris = array_map(fn (int $index) => "spotify:track:selected-{$index}", range(1, 101));
        $request = SpotifyRequest::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $user->id,
            'operation' => 'playlist.create_from_selection',
            'status' => 'queued',
            'payload' => [
                'name' => 'Road Trip Mix',
                'public' => false,
                'selected_uris' => $uris,
            ],
        ]);
        $addedBatchSizes = [];
        $progressBeforeBatch = [];
        $requestId = $request->id;

        Http::fake(function ($httpRequest) use (&$addedBatchSizes, &$progressBeforeBatch, $requestId) {
            $path = parse_url($httpRequest->url(), PHP_URL_PATH);
            if ($path === '/v1/me/playlists') {
                return Http::response(['id' => 'selected-liked-playlist'], 201);
            }
            if ($path === '/v1/playlists/selected-liked-playlist/items') {
                $addedBatchSizes[] = count($httpRequest['uris']);
                $progressBeforeBatch[] = SpotifyRequest::findOrFail($requestId)->result['progress'];
                return Http::response(['snapshot_id' => 'snapshot-selected'], 201);
            }

            return Http::response([], 404);
        });

        (new ProcessSpotifyRequest($request->id))->handle(app(SpotifyAccountService::class));

        $request->refresh();
        $this->assertSame('completed', $request->status);
        $this->assertSame('selected-liked-playlist', $request->spotify_resource_id);
        $this->assertSame(101, $request->result['track_count']);
        $this->assertSame(100, $request->result['progress']);
        $this->assertSame(101, $request->result['completed_tracks']);
        $this->assertSame(101, $request->result['total_tracks']);
        $this->assertSame([5, 94], $progressBeforeBatch);
        $this->assertSame([100, 1], $addedBatchSizes);
    }

    public function test_liked_song_playlist_job_adds_all_pages_to_a_private_spotify_playlist(): void
    {
        $user = User::factory()->create();
        $this->createConnection($user);
        $request = SpotifyRequest::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $user->id,
            'operation' => 'playlist.create_from_source',
            'status' => 'queued',
            'payload' => [
                'name' => 'Liked Songs Mix',
                'source' => 'liked_tracks',
                'public' => false,
            ],
        ]);
        $requestedOffsets = [];

        Http::fake(function ($httpRequest) use (&$requestedOffsets) {
            $path = parse_url($httpRequest->url(), PHP_URL_PATH);
            if ($path === '/v1/me/tracks') {
                parse_str((string) parse_url($httpRequest->url(), PHP_URL_QUERY), $query);
                $offset = (int) ($query['offset'] ?? 0);
                $requestedOffsets[] = $offset;
                $tracks = $offset === 0
                    ? array_map(fn (int $index) => ['track' => ['uri' => "spotify:track:liked-{$index}"]], range(1, 50))
                    : [
                        ['track' => ['uri' => 'spotify:track:liked-51']],
                        ['track' => ['uri' => 'spotify:track:liked-52']],
                    ];

                return Http::response(['items' => $tracks], 200);
            }
            if ($path === '/v1/me/playlists') {
                return Http::response(['id' => 'created-liked-playlist'], 201);
            }
            if ($path === '/v1/playlists/created-liked-playlist/items') {
                return Http::response(['snapshot_id' => 'snapshot-1'], 201);
            }

            return Http::response([], 404);
        });

        (new ProcessSpotifyRequest($request->id))->handle(app(SpotifyAccountService::class));

        $request->refresh();
        $this->assertSame('completed', $request->status);
        $this->assertSame('created-liked-playlist', $request->spotify_resource_id);
        $this->assertSame(52, $request->result['track_count']);
        $this->assertSame([0, 50], $requestedOffsets);
        Http::assertSent(fn ($httpRequest) => parse_url($httpRequest->url(), PHP_URL_PATH) === '/v1/playlists/created-liked-playlist/items'
            && count($httpRequest['uris']) === 52);
    }

    public function test_top_tracks_playlist_uses_the_selected_time_range(): void
    {
        $user = User::factory()->create();
        $this->createConnection($user);
        $request = SpotifyRequest::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $user->id,
            'operation' => 'playlist.create_from_source',
            'status' => 'queued',
            'payload' => [
                'name' => 'Long-Term Favorites',
                'source' => 'top_tracks',
                'time_range' => 'long_term',
            ],
        ]);
        $createdPlaylist = null;

        Http::fake(function ($httpRequest) use (&$createdPlaylist) {
            $path = parse_url($httpRequest->url(), PHP_URL_PATH);
            if ($path === '/v1/me/top/tracks') {
                parse_str((string) parse_url($httpRequest->url(), PHP_URL_QUERY), $query);
                $this->assertSame('long_term', $query['time_range'] ?? null);
                return Http::response([
                    'items' => [['uri' => 'spotify:track:top-track']],
                ], 200);
            }
            if ($path === '/v1/me/playlists') {
                $createdPlaylist = $httpRequest->data();
                return Http::response(['id' => 'created-top-playlist'], 201);
            }
            if ($path === '/v1/playlists/created-top-playlist/items') {
                return Http::response(['snapshot_id' => 'snapshot-top'], 201);
            }

            return Http::response([], 404);
        });

        (new ProcessSpotifyRequest($request->id))->handle(app(SpotifyAccountService::class));

        $request->refresh();
        $this->assertSame('completed', $request->status);
        $this->assertSame(1, $request->result['track_count']);
        $this->assertSame('Long-Term Favorites', $createdPlaylist['name']);
        $this->assertFalse($createdPlaylist['public']);
    }

    public function test_playlist_organizer_loads_all_track_pages_and_artist_genres(): void
    {
        $user = User::factory()->create();
        $this->createConnection($user);
        Cache::forget('spotify_artist_genres_artist1');

        Http::fake(function ($httpRequest) {
            $path = parse_url($httpRequest->url(), PHP_URL_PATH);
            if ($path === '/v1/playlists/test-playlist') {
                return Http::response([
                    'name' => 'Long playlist',
                    'tracks' => ['total' => 101],
                ], 200);
            }
            if ($path === '/v1/playlists/test-playlist/items') {
                parse_str((string) parse_url($httpRequest->url(), PHP_URL_QUERY), $query);
                $offset = (int) ($query['offset'] ?? 0);
                $indexes = $offset === 0 ? range(0, 99) : [100];
                $items = array_map(fn (int $index) => [
                    'item' => [
                        'id' => "track-{$index}",
                        'uri' => "spotify:track:track-{$index}",
                        'name' => "Track {$index}",
                        'artists' => [['id' => 'artist1', 'name' => 'Artist']],
                        'album' => ['id' => 'album1', 'name' => 'Album'],
                    ],
                ], $indexes);

                return Http::response(['items' => $items], 200);
            }
            if ($path === '/v1/artists') {
                return Http::response([
                    'artists' => [['id' => 'artist1', 'genres' => ['pop', 'dance pop']]],
                ], 200);
            }

            return Http::response([], 404);
        });

        $response = $this->actingAs($user)
            ->getJson('/user/spotify/playlists/test-playlist')
            ->assertOk()
            ->assertJsonCount(101, 'tracks.items')
            ->assertJsonPath('tracks.items.0.track.genres.0', 'pop')
            ->assertJsonPath('genre_data_available', true);

        $this->assertSame(101, $response->json('tracks.total'));
    }

    public function test_bulk_removal_targets_only_the_selected_duplicate_position(): void
    {
        $user = User::factory()->create();
        $this->createConnection($user);
        $deletePayload = null;

        Http::fake(function ($httpRequest) use (&$deletePayload) {
            $path = parse_url($httpRequest->url(), PHP_URL_PATH);
            if ($path === '/v1/playlists/test-playlist') {
                return Http::response([
                    'owner' => ['id' => 'spotify-user'],
                    'collaborative' => false,
                ], 200);
            }
            if ($path === '/v1/playlists/test-playlist/items' && $httpRequest->method() === 'GET') {
                return Http::response([
                    'items' => [
                        ['item' => ['uri' => 'spotify:track:duplicate']],
                        ['item' => ['uri' => 'spotify:track:duplicate']],
                    ],
                ], 200);
            }
            if ($path === '/v1/playlists/test-playlist/items' && $httpRequest->method() === 'DELETE') {
                $deletePayload = $httpRequest->data();
                return Http::response(['snapshot_id' => 'snapshot-2'], 200);
            }

            return Http::response([], 404);
        });

        $this->actingAs($user)
            ->from('/user/spotify')
            ->delete('/user/spotify/playlists/test-playlist/tracks', [
                'tracks' => [[
                    'uri' => 'spotify:track:duplicate',
                    'positions' => [1],
                ]],
                'approved' => true,
            ])
            ->assertRedirect('/user/spotify');

        $this->assertSame([
            'tracks' => [[
                'uri' => 'spotify:track:duplicate',
                'positions' => [1],
            ]],
        ], $deletePayload);
    }

    private function createConnection(User $user): SpotifyConnection
    {
        return SpotifyConnection::create([
            'user_id' => $user->id,
            'spotify_user_id' => 'spotify-user',
            'display_name' => 'Spotify User',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);
    }
}
