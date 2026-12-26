<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ITunesService
{
    public function getCountryTopSongs(string $country, int $limit = 20): array
    {
        $limit = max(1, min(50, $limit));
        $country = strtolower($country);
        $sourceUrl = "https://rss.marketingtools.apple.com/api/v2/{$country}/music/most-played/{$limit}/songs.json";

        try {
            $response = Http::connectTimeout(3)->timeout(8)->get($sourceUrl);
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            Log::warning('Apple Music country chart request failed.', [
                'country' => $country,
                'exception' => $exception::class,
            ]);

            return [
                'available' => false,
                'source' => 'Apple Music Top Songs',
                'source_url' => $sourceUrl,
                'updated_at' => null,
                'checked_at' => now()->toIso8601String(),
                'tracks' => [],
                'message' => 'Apple Music country charts could not be reached. Check the application server internet connection and retry.',
            ];
        }

        $results = $response->json('feed.results');
        if (!$response->successful() || !is_array($results)) {
            Log::warning('Apple Music country chart returned an invalid response.', [
                'country' => $country,
                'status' => $response->status(),
            ]);

            return [
                'available' => false,
                'source' => 'Apple Music Top Songs',
                'source_url' => $sourceUrl,
                'updated_at' => null,
                'checked_at' => now()->toIso8601String(),
                'tracks' => [],
                'message' => 'Apple Music did not return a usable country chart. Please retry later.',
            ];
        }

        $tracks = [];
        foreach (array_slice($results, 0, $limit) as $index => $track) {
            if (empty($track['name']) || empty($track['artistName'])) {
                continue;
            }

            $artwork = $track['artworkUrl100'] ?? null;
            $artworkParts = is_string($artwork) ? parse_url($artwork) : false;
            $artworkHost = is_array($artworkParts) ? strtolower($artworkParts['host'] ?? '') : '';
            if (($artworkParts['scheme'] ?? null) !== 'https'
                || !($artworkHost === 'mzstatic.com' || str_ends_with($artworkHost, '.mzstatic.com'))) {
                $artwork = null;
            } else {
                $artwork = preg_replace('/\/\d+x\d+bb\./', '/600x600bb.', $artwork);
            }
            $trackUrl = $track['url'] ?? null;
            $trackParts = is_string($trackUrl) ? parse_url($trackUrl) : false;
            $trackHost = is_array($trackParts) ? strtolower($trackParts['host'] ?? '') : '';

            $tracks[] = [
                'source' => 'itunes',
                'title' => $track['name'],
                'artist' => $track['artistName'],
                'album' => '',
                'album_art' => $artwork,
                'release_year' => isset($track['releaseDate']) ? (int) substr($track['releaseDate'], 0, 4) : null,
                'duration_ms' => 0,
                'itunes_id' => $track['id'] ?? null,
                'rank' => $index + 1,
                'chart_url' => ($trackParts['scheme'] ?? null) === 'https' && $trackHost === 'music.apple.com'
                    ? $trackUrl
                    : null,
            ];
        }

        return [
            'available' => true,
            'source' => 'Apple Music Top Songs',
            'source_url' => $sourceUrl,
            'updated_at' => $response->json('feed.updated'),
            'checked_at' => now()->toIso8601String(),
            'tracks' => $tracks,
            'message' => null,
        ];
    }

    public function getTrackDetails(string $trackId): ?array
    {
        try {
            $response = Http::timeout(5)->get('https://itunes.apple.com/lookup', [
                'id' => $trackId,
                'entity' => 'song',
            ]);

            $track = $response->successful() ? $response->json('results.0') : null;
            if (!$track) {
                return null;
            }

            return [
                'title' => $track['trackName'] ?? '',
                'artist' => $track['artistName'] ?? '',
                'album' => $track['collectionName'] ?? '',
                'album_art' => str_replace('100x100', '600x600', $track['artworkUrl100'] ?? ''),
                'genre' => $track['primaryGenreName'] ?? '',
                'duration_ms' => $track['trackTimeMillis'] ?? 0,
                'release_year' => isset($track['releaseDate']) ? (int) substr($track['releaseDate'], 0, 4) : null,
                'preview_url' => $track['previewUrl'] ?? '',
            ];
        } catch (\Throwable $exception) {
            Log::warning('iTunes track lookup failed.', [
                'exception' => $exception::class,
            ]);
            return null;
        }
    }

    /**
     * Search iTunes to fetch high quality artwork and track info.
     * No API key required.
     */
    public function search(string $query, int $limit = 5): array
    {
        try {
            $response = Http::timeout(5)->get('https://itunes.apple.com/search', [
                'term' => $query,
                'media' => 'music',
                'entity' => 'song',
                'limit' => $limit,
            ]);

            if ($response->failed()) return [];

            $tracks = [];
            foreach ($response->json('results', []) as $track) {
                $tracks[] = [
                    'source' => 'itunes',
                    'title' => $track['trackName'] ?? '',
                    'artist' => $track['artistName'] ?? '',
                    'album' => $track['collectionName'] ?? '',
                    // Replace 100x100 resolution with 600x600 for high quality
                    'album_art' => str_replace('100x100', '600x600', $track['artworkUrl100'] ?? ''),
                    'genre' => $track['primaryGenreName'] ?? '',
                    'duration_ms' => $track['trackTimeMillis'] ?? 0,
                    'release_year' => isset($track['releaseDate']) ? (int) substr($track['releaseDate'], 0, 4) : null,
                    'preview_url' => $track['previewUrl'] ?? '',
                    'itunes_id' => $track['trackId'] ?? null,
                ];
            }

            return $tracks;
        } catch (\Exception $e) {
            return [];
        }
    }
    public function getTrendingByGenre(int $genre, int $limit = 10): array
    {
        try {
            $response = Http::timeout(10)->get("https://itunes.apple.com/us/rss/topsongs/limit={$limit}/genre={$genre}/json");

            if ($response->failed()) return [];

            $entries = $response->json('feed.entry', []);
            // If limit is 1, iTunes might not wrap it in an array
            if (isset($entries['im:name'])) {
                $entries = [$entries];
            }

            $tracks = [];
            foreach ($entries as $track) {
                $albumArt = '';
                if (!empty($track['im:image'])) {
                    $images = $track['im:image'];
                    $albumArt = str_replace('170x170', '600x600', end($images)['label'] ?? '');
                }

                $tracks[] = [
                    'source' => 'itunes',
                    'title' => $track['im:name']['label'] ?? '',
                    'artist' => $track['im:artist']['label'] ?? '',
                    'album' => $track['im:collection']['im:name']['label'] ?? '',
                    'album_art' => $albumArt,
                    'duration_ms' => 0, // Not provided in RSS
                    'genre' => $track['category']['attributes']['label'] ?? '',
                    'release_year' => isset($track['im:releaseDate']['label']) ? (int) substr($track['im:releaseDate']['label'], 0, 4) : null,
                    'itunes_id' => $track['id']['attributes']['im:id'] ?? null,
                ];
            }

            return $tracks;
        } catch (\Exception $e) {
            return [];
        }
    }

    public function getNewReleases(int $limit = 50): array
    {
        try {
            $response = Http::timeout(10)->get("https://itunes.apple.com/us/rss/topsongs/limit={$limit}/json");

            if ($response->failed()) return ['upcoming' => [], 'new' => []];

            $entries = $response->json('feed.entry', []);
            if (isset($entries['im:name'])) {
                $entries = [$entries];
            }

            $new = [];
            foreach ($entries as $track) {
                $albumArt = '';
                if (!empty($track['im:image'])) {
                    $images = $track['im:image'];
                    $albumArt = str_replace(['55x55bb', '60x60bb', '170x170bb'], '600x600bb', end($images)['label'] ?? '');
                }

                $releaseDateStr = $track['im:releaseDate']['label'] ?? date('Y-m-d');
                $date = new \DateTime($releaseDateStr);

                $new[] = [
                    'source' => 'itunes',
                    'title' => $track['im:name']['label'] ?? '',
                    'artist' => $track['im:artist']['label'] ?? '',
                    'album' => $track['im:collection']['im:name']['label'] ?? '',
                    'album_art' => $albumArt,
                    'release_year' => (int) substr($releaseDateStr, 0, 4),
                    'release_date' => substr($releaseDateStr, 0, 10),
                    'duration_ms' => 0,
                    'itunes_id' => $track['id']['attributes']['im:id'] ?? null,
                    'preview_url' => $track['link'][1]['attributes']['href'] ?? '', // iTunes RSS preview url
                    'ts' => $date->getTimestamp()
                ];
            }

            usort($new, function($a, $b) {
                return $b['ts'] <=> $a['ts'];
            });

            $upcoming = [];
            $actualNew = [];
            $now = time();
            $oneMonthAgo = strtotime('-31 days', $now);
            $currentYear = (int) date('Y');

            foreach ($new as $track) {
                // If it's more than 2 years old, skip it. It might be a remastered 
                // release that re-entered charts, but users don't expect it in "New Releases"
                if ($track['release_year'] < ($currentYear - 2)) {
                    continue;
                }

                if ($track['ts'] < $oneMonthAgo) {
                    continue; // Skip songs older than a month
                }

                if ($track['ts'] > $now) {
                    $upcoming[] = $track;
                } else {
                    $actualNew[] = $track;
                }
            }

            return [
                'upcoming' => $upcoming,
                'new' => $actualNew
            ];
        } catch (\Exception $e) {
            return ['upcoming' => [], 'new' => []];
        }
    }
}
