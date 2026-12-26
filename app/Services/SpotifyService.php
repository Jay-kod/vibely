<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class SpotifyService
{
    private function getAccessToken(): ?string
    {
        $credentials = app(ApiCredentialResolver::class)->resolve('spotify');
        $clientId = $credentials['client_id'];
        $clientSecret = $credentials['client_secret'];
        if (!$clientId || !$clientSecret) {
            return null;
        }

        $cacheKey = 'spotify_app_token_' . hash('sha256', $clientId);
        return Cache::remember($cacheKey, 3500, function () use ($clientId, $clientSecret) {
            $response = Http::timeout(5)->asForm()->post('https://accounts.spotify.com/api/token', [
                'grant_type' => 'client_credentials',
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
            ]);

            return $response->successful() ? $response->json('access_token') : null;
        });
    }

    public function search(string $query, int $limit = 5): array
    {
        $token = $this->getAccessToken();
        if (!$token) return [];

        $limit = max(1, min(10, $limit));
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
                'preview_url' => null,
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
            'spotify_id' => $track['id'] ?? $spotifyId,
            'preview_url' => null,
        ];
    }

    public function getNewReleases(int $limit = 50): array
    {
        return (new ITunesService())->getNewReleases(max(1, min(200, $limit)));
    }
}
