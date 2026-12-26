<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeezerService
{
    public function getGlobalTrendingChart(int $limit = 25): array
    {
        $sourceUrl = 'https://api.deezer.com/chart/0/tracks';

        try {
            $response = Http::connectTimeout(3)
                ->timeout(8)
                ->get($sourceUrl, ['limit' => max(1, min(50, $limit))]);
        } catch (ConnectionException $exception) {
            Log::warning('Deezer global chart request failed.', [
                'exception' => $exception::class,
            ]);

            return $this->unavailableGlobalChart($sourceUrl, 'Deezer global charts could not be reached. Check the application server internet connection and retry.');
        }

        $results = $response->json('data');
        if (!$response->successful() || !is_array($results)) {
            Log::warning('Deezer global chart returned an invalid response.', [
                'status' => $response->status(),
            ]);

            return $this->unavailableGlobalChart($sourceUrl, 'Deezer did not return a usable global chart. Try again later.');
        }

        $tracks = [];
        foreach (array_slice($results, 0, max(1, min(50, $limit))) as $index => $track) {
            if (!is_array($track) || empty($track['title']) || empty($track['artist']['name'])) {
                continue;
            }

            $tracks[] = $this->mapTrack($track, $index + 1);
        }

        if ($tracks === []) {
            return $this->unavailableGlobalChart($sourceUrl, 'Deezer returned no ranked tracks for the global chart. Try again later.');
        }

        return [
            'available' => true,
            'source' => 'Deezer Global Top Tracks',
            'source_url' => $sourceUrl,
            'updated_at' => null,
            'checked_at' => now()->toIso8601String(),
            'tracks' => $tracks,
            'message' => null,
        ];
    }

    public function search(string $query, int $limit = 5): array
    {
        try {
            $response = Http::connectTimeout(2)
                ->timeout(5)
                ->get('https://api.deezer.com/search', [
                    'q' => $query,
                    'limit' => max(1, min(10, $limit)),
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Deezer track search failed.', [
                'exception' => $exception::class,
            ]);

            return [];
        }

        $results = $response->json('data');
        if (!$response->successful() || !is_array($results)) {
            return [];
        }

        return collect($results)
            ->filter(fn ($track): bool => is_array($track) && !empty($track['title']) && !empty($track['artist']['name']))
            ->map(fn (array $track): array => $this->mapTrack($track))
            ->values()
            ->all();
    }

    public function getTrackDetailsById(string $trackId): ?array
    {
        try {
            $response = Http::connectTimeout(2)
                ->timeout(5)
                ->get("https://api.deezer.com/track/{$trackId}");
        } catch (ConnectionException $exception) {
            Log::warning('Deezer track details request failed.', [
                'exception' => $exception::class,
            ]);

            return null;
        }

        $track = $response->json();
        if (!$response->successful() || !is_array($track) || empty($track['title']) || empty($track['artist']['name'])) {
            return null;
        }

        return $this->mapTrack($track);
    }

    /**
     * Search Deezer and get track details (primarily for BPM)
     */
    public function getTrackDetails(string $title, string $artist): ?array
    {
        try {
            // 1. Search for track to get Deezer ID
            $searchResponse = Http::timeout(5)->get('https://api.deezer.com/search', [
                'q' => 'track:"' . $title . '" artist:"' . $artist . '"',
                'limit' => 1,
            ]);

            if ($searchResponse->failed()) {
                return null;
            }

            $data = $searchResponse->json('data', []);
            if (empty($data)) return null;

            $trackId = $data[0]['id'];
            
            // 2. Get track details which includes BPM
            $trackResponse = Http::timeout(5)->get("https://api.deezer.com/track/{$trackId}");
            
            if ($trackResponse->failed()) {
                return null;
            }

            $track = $trackResponse->json();

            $bpm = $track['bpm'] ?? null;
            // Deezer sometimes returns BPM as 0 if unknown
            if ($bpm == 0) $bpm = null;

            return array_filter([
                'bpm' => $bpm ? (string) round($bpm) : null,
            ]);
        } catch (\Exception $e) {
            return null;
        }
    }

    private function mapTrack(array $track, ?int $rank = null): array
    {
        $album = $track['album'] ?? [];
        $trackUrl = $track['link'] ?? null;
        $trackHost = is_string($trackUrl) ? parse_url($trackUrl, PHP_URL_HOST) : null;

        return [
            'source' => 'deezer',
            'title' => $track['title'] ?? '',
            'artist' => $track['artist']['name'] ?? '',
            'album' => $album['title'] ?? '',
            'album_art' => $album['cover_xl'] ?? $album['cover_big'] ?? $album['cover_medium'] ?? null,
            'release_year' => !empty($album['release_date']) ? (int) substr($album['release_date'], 0, 4) : null,
            'duration_ms' => (int) ($track['duration'] ?? 0) * 1000,
            'deezer_id' => isset($track['id']) ? (string) $track['id'] : null,
            'preview_url' => $track['preview'] ?? null,
            'rank' => $rank ?? (isset($track['position']) ? (int) $track['position'] : null),
            'chart_url' => in_array($trackHost, ['deezer.com', 'www.deezer.com'], true) ? $trackUrl : null,
        ];
    }

    private function unavailableGlobalChart(string $sourceUrl, string $message): array
    {
        return [
            'available' => false,
            'source' => 'Deezer Global Top Tracks',
            'source_url' => $sourceUrl,
            'updated_at' => null,
            'checked_at' => now()->toIso8601String(),
            'tracks' => [],
            'message' => $message,
        ];
    }
}
