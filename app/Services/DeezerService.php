<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class DeezerService
{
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
}
