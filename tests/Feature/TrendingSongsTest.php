<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TrendingSongsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_global_trending_uses_ranked_lastfm_chart_with_source_evidence(): void
    {
        ApiKey::create([
            'service' => 'lastfm',
            'api_key' => 'test-lastfm-key',
        ]);
        Http::fake([
            'ws.audioscrobbler.com/*' => Http::response([
                'tracks' => [
                    'track' => [[
                        'name' => 'Global hit',
                        'playcount' => '12345',
                        'mbid' => 'global-track-id',
                        'url' => 'https://www.last.fm/music/Artist/_/Global+hit',
                        '@attr' => ['rank' => '1'],
                        'artist' => ['name' => 'Artist'],
                        'image' => [['#text' => 'https://example.test/cover.jpg']],
                    ]],
                ],
            ]),
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('user.trending'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/TrendingSongs')
                ->where('scope', 'global')
                ->where('chart.available', true)
                ->where('chart.source', 'Last.fm Global Top Tracks')
                ->where('chart.tracks.0.rank', 1)
                ->where('chart.tracks.0.playcount', 12345)
                ->where('chart.tracks.0.chart_url', 'https://www.last.fm/music/Artist/_/Global+hit')
            );

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://ws.audioscrobbler.com/2.0/')
            && $request['method'] === 'chart.getTopTracks'
            && $request['api_key'] === 'test-lastfm-key');
    }

    public function test_country_trending_uses_apple_music_country_chart_with_rankings(): void
    {
        Http::fake([
            'rss.marketingtools.apple.com/api/v2/ng/music/most-played/*' => Http::response([
                'feed' => [
                    'updated' => '2026-12-18T12:00:00Z',
                    'links' => [['self' => 'https://rss.marketingtools.apple.com/api/v2/ng/music/most-played/25/songs.json']],
                    'results' => [[
                        'name' => 'Naija hit',
                        'artistName' => 'Nigerian artist',
                        'id' => '123456789',
                        'releaseDate' => '2026-12-01',
                        'artworkUrl100' => 'https://example.test/100x100bb.jpg',
                        'url' => 'https://music.apple.com/ng/album/naija-hit/123456789',
                    ]],
                ],
            ]),
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('user.trending', ['scope' => 'country', 'country' => 'ng']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/TrendingSongs')
                ->where('scope', 'country')
                ->where('selectedCountry', 'ng')
                ->where('chart.available', true)
                ->where('chart.source', 'Apple Music Top Songs')
                ->where('chart.tracks.0.rank', 1)
                ->where('chart.tracks.0.title', 'Naija hit')
                ->where('chart.tracks.0.chart_url', 'https://music.apple.com/ng/album/naija-hit/123456789')
            );

        Http::assertSent(fn ($request) => str_contains(
            $request->url(),
            '/api/v2/ng/music/most-played/25/songs.json'
        ));
    }

    public function test_global_trending_uses_keyless_deezer_when_lastfm_key_is_missing(): void
    {
        Http::fake([
            'api.deezer.com/chart/0/tracks*' => Http::response([
                'data' => [$this->deezerTrack()],
            ]),
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('user.trending'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('chart.available', true)
                ->where('chart.source', 'Deezer Global Top Tracks')
                ->where('chart.tracks.0.source', 'deezer')
                ->where('chart.tracks.0.deezer_id', '123456789')
                ->where('chart.tracks.0.rank', 1)
            );

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://api.deezer.com/chart/0/tracks')
            && $request['limit'] === 25);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'ws.audioscrobbler.com'));
    }

    public function test_lastfm_pro_restriction_falls_back_to_deezer_global_chart(): void
    {
        ApiKey::create([
            'service' => 'lastfm',
            'api_key' => 'test-lastfm-key',
        ]);
        Http::fake([
            'ws.audioscrobbler.com/*' => Http::response([
                'error' => 33,
                'message' => 'This method requires a Pro account',
            ]),
            'api.deezer.com/chart/0/tracks*' => Http::response([
                'data' => [$this->deezerTrack()],
            ]),
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('user.trending'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('chart.available', true)
                ->where('chart.source', 'Deezer Global Top Tracks')
                ->where('chart.tracks.0.title', 'Keyless global hit')
            );

        Http::assertSent(fn ($request) => str_contains($request->url(), 'ws.audioscrobbler.com')
            && $request['api_key'] === 'test-lastfm-key');
        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://api.deezer.com/chart/0/tracks'));
    }

    private function deezerTrack(): array
    {
        return [
            'id' => 123456789,
            'title' => 'Keyless global hit',
            'position' => 1,
            'duration' => 180,
            'link' => 'https://www.deezer.com/track/123456789',
            'preview' => 'https://cdnt-preview.dzcdn.net/test.mp3',
            'artist' => ['name' => 'Global artist'],
            'album' => [
                'title' => 'Global album',
                'cover_xl' => 'https://cdn-images.dzcdn.net/images/cover/test/1000x1000.jpg',
            ],
        ];
    }
}
