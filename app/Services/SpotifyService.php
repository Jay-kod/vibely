<?php

namespace App\Services;

use App\Models\ApiKey;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class SpotifyService
{
    private ?ApiKey $credentials;

    public function __construct()
    {
        $this->credentials = \Illuminate\Support\Facades\Cache::rememberForever('api_key_spotify', function () {
            return ApiKey::where('service', 'spotify')->first();
        });
    }

    private function getAccessToken(): ?string
    {
        if (!$this->credentials || !$this->credentials->client_id || !$this->credentials->client_secret) {
            return null;
        }

        return Cache::remember('spotify_access_token', 3500, function () {
            $response = Http::timeout(5)->asForm()->post('https://accounts.spotify.com/api/token', [
                'grant_type' => 'client_credentials',
                'client_id' => $this->credentials->client_id,
                'client_secret' => $this->credentials->client_secret,
            ]);

            return $response->successful() ? $response->json('access_token') : null;
        });
    }

    public function search(string $query, int $limit = 5): array
    {
        $token = $this->getAccessToken();
        if (!$token) return [];

        $response = Http::timeout(5)->withToken($token)->get('https://api.spotify.com/v1/search', [
            'q' => $query,
            'type' => 'track',
            'limit' => $limit,
        ]);

        if ($response->failed()) return [];

        $tracks = [];
        foreach ($response->json('tracks.items', []) as $track) {
            $tracks[] = [
                'source' => 'spotify',
                'title' => $track['name'] ?? '',
                'artist' => $track['artists'][0]['name'] ?? '',
                'album' => $track['album']['name'] ?? '',
                'album_art' => $track['album']['images'][0]['url'] ?? '',
                'release_year' => (int) substr($track['album']['release_date'] ?? '', 0, 4),
                'duration_ms' => $track['duration_ms'] ?? 0,
                'spotify_id' => $track['id'],
                'spotify_url' => $track['external_urls']['spotify'] ?? '',
                'preview_url' => $track['preview_url'] ?? '',
            ];
        }

        return $tracks;
    }

    public function getTrackDetails(string $spotifyId): ?array
    {
        $token = $this->getAccessToken();
        if (!$token) return null;

        $response = Http::timeout(5)->withToken($token)->get("https://api.spotify.com/v1/tracks/{$spotifyId}");

        if ($response->failed()) return null;
        
        $track = $response->json();
        
        return [
            'title' => $track['name'] ?? '',
            'artist' => $track['artists'][0]['name'] ?? '',
            'album' => $track['album']['name'] ?? '',
            'album_art' => $track['album']['images'][0]['url'] ?? '',
            'release_year' => (int) substr($track['album']['release_date'] ?? '', 0, 4),
            'duration_ms' => $track['duration_ms'] ?? 0,
            'preview_url' => $track['preview_url'] ?? '',
        ];
    }

    public function getNewReleases(int $limit = 50): array
    {
        $token = $this->getAccessToken();
        if (!$token) return ['upcoming' => [], 'new' => []];

        $response = Http::timeout(10)->withToken($token)->get('https://api.spotify.com/v1/browse/new-releases', [
            'limit' => $limit,
            'country' => 'US'
        ]);

        if ($response->failed()) return ['upcoming' => [], 'new' => []];

        $upcoming = [];
        $new = [];
        $now = new \DateTime();

        foreach ($response->json('albums.items', []) as $album) {
            $releaseDateStr = $album['release_date'] ?? '';
            if (empty($releaseDateStr)) continue;

            // Handle partial dates (e.g. "2026" or "2026-06")
            if (strlen($releaseDateStr) === 4) {
                $releaseDateStr .= '-01-01';
            } elseif (strlen($releaseDateStr) === 7) {
                $releaseDateStr .= '-01';
            }
            
            $date = new \DateTime($releaseDateStr);
            $track = [
                'source' => 'spotify',
                'title' => $album['name'] ?? '',
                'artist' => $album['artists'][0]['name'] ?? '',
                'album' => $album['name'] ?? '',
                'album_art' => $album['images'][0]['url'] ?? '',
                'release_year' => (int) substr($releaseDateStr, 0, 4),
                'release_date' => $releaseDateStr,
                'duration_ms' => 0, // Not provided in albums endpoint
                'spotify_id' => $album['id'],
                'spotify_url' => $album['external_urls']['spotify'] ?? '',
                'preview_url' => '', // Albums endpoint usually doesn't provide track preview URL
                'ts' => $date->getTimestamp()
            ];

            if ($date > $now) {
                $upcoming[] = $track;
            } else {
                $new[] = $track;
            }
        }

        // Sort new releases by newest first
        usort($new, function($a, $b) {
            return $b['ts'] <=> $a['ts'];
        });

        return [
            'upcoming' => $upcoming,
            'new' => $new
        ];
    }
}
