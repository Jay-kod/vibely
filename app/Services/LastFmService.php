<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LastFmService
{
    private ?string $apiKey;

    public function __construct(?ApiCredentialResolver $credentialResolver = null)
    {
        $this->apiKey = ($credentialResolver ?? app(ApiCredentialResolver::class))->resolve('lastfm')['api_key'];
    }

    public function search(string $query, int $limit = 5): array
    {
        if (!$this->apiKey) return [];

        $response = Http::timeout(15)->get('https://ws.audioscrobbler.com/2.0/', [
            'method' => 'track.search',
            'track' => $query,
            'api_key' => $this->apiKey,
            'format' => 'json',
            'limit' => $limit,
        ]);

        if ($response->failed()) return [];

        $tracks = [];
        foreach ($response->json('results.trackmatches.track', []) as $track) {
            $tracks[] = [
                'source' => 'lastfm',
                'title' => $track['name'] ?? '',
                'artist' => $track['artist'] ?? '',
                'album' => '', // Last.fm search doesn't return album info
                'album_art' => $track['image'][3]['#text'] ?? $track['image'][2]['#text'] ?? '',
                'listeners' => (int) ($track['listeners'] ?? 0),
                'lastfm_url' => $track['url'] ?? '',
            ];
        }

        return $tracks;
    }

    public function getTrackDetails(string $title, string $artist): ?array
    {
        if (!$this->apiKey) return null;

        $response = Http::timeout(15)->get('https://ws.audioscrobbler.com/2.0/', [
            'method' => 'track.getInfo',
            'track' => $title,
            'artist' => $artist,
            'api_key' => $this->apiKey,
            'format' => 'json',
            'autocorrect' => 1,
        ]);

        if ($response->failed() || isset($response->json()['error'])) return null;

        $track = $response->json('track');
        
        $tags = array_map(function ($tag) {
            return $tag['name'];
        }, $track['toptags']['tag'] ?? []);

        return [
            'listeners' => (int) ($track['listeners'] ?? 0),
            'playcount' => (int) ($track['playcount'] ?? 0),
            'tags' => $tags, // Used to extract primary genre
            'summary' => $track['wiki']['summary'] ?? null,
            'album' => $track['album']['title'] ?? null,
        ];
    }

    public function getTrackDetailsByMbid(string $mbid): ?array
    {
        if (!$this->apiKey) {
            return null;
        }

        try {
            $response = Http::timeout(10)->get('https://ws.audioscrobbler.com/2.0/', [
                'method' => 'track.getInfo',
                'mbid' => $mbid,
                'api_key' => $this->apiKey,
                'format' => 'json',
            ]);

            if ($response->failed() || isset($response->json()['error'])) {
                return null;
            }

            $track = $response->json('track');
            if (!$track) {
                return null;
            }

            $images = $track['album']['image'] ?? [];
            $tags = array_map(fn ($tag) => $tag['name'] ?? '', $track['toptags']['tag'] ?? []);

            return [
                'title' => $track['name'] ?? '',
                'artist' => $track['artist']['name'] ?? '',
                'album' => $track['album']['title'] ?? '',
                'album_art' => end($images)['#text'] ?? '',
                'listeners' => (int) ($track['listeners'] ?? 0),
                'tags' => array_values(array_filter($tags)),
            ];
        } catch (\Throwable $exception) {
            Log::warning('Last.fm track lookup by MBID failed.', [
                'exception' => $exception::class,
            ]);

            return null;
        }
    }
    public function getGlobalTrendingChart(int $limit = 20): array
        {
            $sourceUrl = 'https://www.last.fm/charts';

            if (!$this->apiKey) {
                return [
                    'available' => false,
                    'source' => 'Last.fm Global Top Tracks',
                    'source_url' => $sourceUrl,
                    'updated_at' => null,
                    'checked_at' => null,
                    'tracks' => [],
                    'message' => 'Last.fm is optional and is not configured.',
                ];
            }

            try {
                $response = \Illuminate\Support\Facades\Http::connectTimeout(3)
                    ->timeout(8)
                    ->get('https://ws.audioscrobbler.com/2.0/', [
                        'method' => 'chart.getTopTracks',
                        'api_key' => $this->apiKey,
                        'format' => 'json',
                        'limit' => max(1, min(50, $limit)),
                    ]);
            } catch (\Illuminate\Http\Client\ConnectionException $exception) {
                Log::warning('Last.fm global chart request failed.', [
                    'exception' => $exception::class,
                ]);

                return [
                    'available' => false,
                    'source' => 'Last.fm Global Top Tracks',
                    'source_url' => $sourceUrl,
                    'updated_at' => null,
                    'checked_at' => now()->toIso8601String(),
                    'tracks' => [],
                    'message' => 'Last.fm global charts could not be reached.',
                ];
            }

            $results = $response->json('tracks.track');
            if (!$response->successful() || !is_array($results) || isset($response->json()['error'])) {
                Log::warning('Last.fm global chart returned an invalid response.', [
                    'status' => $response->status(),
                ]);

                return [
                    'available' => false,
                    'source' => 'Last.fm Global Top Tracks',
                    'source_url' => $sourceUrl,
                    'updated_at' => null,
                    'checked_at' => now()->toIso8601String(),
                    'tracks' => [],
                    'message' => 'Last.fm did not return a usable global chart.',
                ];
            }

            $tracks = [];
            foreach (array_slice($results, 0, max(1, min(50, $limit))) as $index => $track) {
                $title = $track['name'] ?? null;
                $artist = $track['artist']['name'] ?? null;
                if (!$title || !$artist) {
                    continue;
                }

                $images = $track['image'] ?? [];
                $image = is_array($images) ? end($images) : null;
                $trackUrl = $track['url'] ?? null;
                $trackHost = is_string($trackUrl) ? parse_url($trackUrl, PHP_URL_HOST) : null;
                $trackUrl = in_array($trackHost, ['last.fm', 'www.last.fm'], true)
                    ? preg_replace('/^http:/i', 'https:', $trackUrl)
                    : null;

                $tracks[] = [
                    'source' => 'lastfm',
                    'title' => $title,
                    'artist' => $artist,
                    'album' => '',
                    'album_art' => is_array($image) ? ($image['#text'] ?? null) : null,
                    'release_year' => null,
                    'duration_ms' => 0,
                    'lastfm_id' => $track['mbid'] ?? null,
                    'rank' => (int) ($track['@attr']['rank'] ?? $index + 1),
                    'playcount' => (int) ($track['playcount'] ?? 0),
                    'chart_url' => $trackUrl,
                ];
            }

            if ($tracks === []) {
                Log::warning('Last.fm global chart contained no usable tracks.');

                return [
                    'available' => false,
                    'source' => 'Last.fm Global Top Tracks',
                    'source_url' => $sourceUrl,
                    'updated_at' => null,
                    'checked_at' => now()->toIso8601String(),
                    'tracks' => [],
                    'message' => 'Last.fm returned no usable global tracks.',
                ];
            }

            return [
                'available' => true,
                'source' => 'Last.fm Global Top Tracks',
                'source_url' => $sourceUrl,
                'updated_at' => null,
                'checked_at' => now()->toIso8601String(),
                'tracks' => $tracks,
                'message' => null,
            ];
    }
}
