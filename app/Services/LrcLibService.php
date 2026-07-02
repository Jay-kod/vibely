<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class LrcLibService
{
    /**
     * Get synced and plain lyrics for a track from LRCLIB.
     * LRCLIB is a completely free and open lyrics API — no key required.
     */
    public function getLyrics(string $title, string $artist, ?string $album = null, ?int $durationSeconds = null): ?array
    {
        try {
            $params = [
                'track_name' => $title,
                'artist_name' => $artist,
            ];

            if ($album) {
                $params['album_name'] = $album;
            }

            if ($durationSeconds) {
                $params['duration'] = $durationSeconds;
            }

            $response = Http::withHeaders([
                'User-Agent' => 'Songcard/1.0',
            ])->timeout(5)->get('https://lrclib.net/api/get', $params);

            if ($response->failed() || $response->status() === 404) {
                // Try search endpoint as fallback (less strict matching)
                return $this->searchLyrics($title, $artist);
            }

            $data = $response->json();

            return [
                'plain_lyrics' => $data['plainLyrics'] ?? null,
                'synced_lyrics' => $data['syncedLyrics'] ?? null,
                'duration' => $data['duration'] ?? null,
                'instrumental' => $data['instrumental'] ?? false,
            ];
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Search LRCLIB for lyrics (looser matching than the get endpoint)
     */
    private function searchLyrics(string $title, string $artist): ?array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Songcard/1.0',
            ])->timeout(5)->get('https://lrclib.net/api/search', [
                'q' => $title . ' ' . $artist,
            ]);

            if ($response->failed()) return null;

            $results = $response->json();
            if (empty($results)) return null;

            // Take the first result
            $data = $results[0];

            return [
                'plain_lyrics' => $data['plainLyrics'] ?? null,
                'synced_lyrics' => $data['syncedLyrics'] ?? null,
                'duration' => $data['duration'] ?? null,
                'instrumental' => $data['instrumental'] ?? false,
            ];
        } catch (\Exception $e) {
            return null;
        }
    }
}
