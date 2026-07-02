<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MusicBrainzService
{
    /**
     * Search MusicBrainz to extract genres (tags) for a track.
     */
    public function getTrackDetails(string $title, string $artist): ?array
    {
        try {
            // MusicBrainz requires a descriptive User-Agent
            $userAgent = 'Songcard/1.0 ( support@songcard.test )';

            $response = Http::withHeaders([
                'User-Agent' => $userAgent,
                'Accept' => 'application/json',
            ])->timeout(5)->get('https://musicbrainz.org/ws/2/recording/', [
                'query' => 'recording:' . $title . ' AND artist:' . $artist,
                'fmt' => 'json',
                'limit' => 1,
            ]);

            if ($response->failed()) {
                return null;
            }

            $recordings = $response->json('recordings', []);
            if (empty($recordings)) return null;

            $recording = $recordings[0];
            
            $tags = $recording['tags'] ?? [];
            if (empty($tags)) return null;

            // Sort tags by count to get the most prominent genre
            usort($tags, function($a, $b) {
                return $b['count'] <=> $a['count'];
            });

            $primaryGenre = $tags[0]['name'] ?? null;

            return array_filter([
                'genre' => $primaryGenre ? ucwords($primaryGenre) : null,
            ]);
        } catch (\Exception $e) {
            return null;
        }
    }
}
