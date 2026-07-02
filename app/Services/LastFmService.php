<?php

namespace App\Services;

use App\Models\ApiKey;
use Illuminate\Support\Facades\Http;

class LastFmService
{
    private ?ApiKey $credentials;

    public function __construct()
    {
        $this->credentials = \Illuminate\Support\Facades\Cache::rememberForever('api_key_lastfm', function () {
            return ApiKey::where('service', 'lastfm')->first();
        });
    }

    public function search(string $query, int $limit = 5): array
    {
        if (!$this->credentials || !$this->credentials->api_key) return [];

        $response = Http::timeout(15)->get('https://ws.audioscrobbler.com/2.0/', [
            'method' => 'track.search',
            'track' => $query,
            'api_key' => $this->credentials->api_key,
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
        if (!$this->credentials || !$this->credentials->api_key) return null;

        $response = Http::timeout(15)->get('https://ws.audioscrobbler.com/2.0/', [
            'method' => 'track.getInfo',
            'track' => $title,
            'artist' => $artist,
            'api_key' => $this->credentials->api_key,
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
    public function getTrendingTracks(int $limit = 10): array
    {
        if (!$this->credentials || !$this->credentials->api_key) return [];

        try {
            $response = Http::timeout(15)->get('https://ws.audioscrobbler.com/2.0/', [
                'method' => 'chart.getTopTracks',
                'api_key' => $this->credentials->api_key,
                'format' => 'json',
                'limit' => $limit,
            ]);

            if ($response->failed()) return [];

            $tracks = [];
            foreach ($response->json('tracks.track', []) as $track) {
                // Last.fm doesn't provide great album art for charts easily, 
                // but we can extract what's there
                $albumArt = '';
                if (!empty($track['image'])) {
                    $images = $track['image'];
                    $albumArt = end($images)['#text'] ?? '';
                }

                $tracks[] = [
                    'source' => 'lastfm',
                    'title' => $track['name'] ?? '',
                    'artist' => $track['artist']['name'] ?? '',
                    'album' => '', // not provided in chart
                    'album_art' => $albumArt,
                    'duration_ms' => ($track['duration'] ?? 0) * 1000,
                    'lastfm_id' => $track['mbid'] ?? null,
                ];
            }

            return $tracks;
        } catch (\Exception $e) {
            return [];
        }
    }
}
