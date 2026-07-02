<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\SearchLog;
use App\Services\ITunesService;
use App\Services\LastFmService;
use App\Services\SpotifyService;
use App\Services\DeezerService;
use App\Services\MusicBrainzService;
use App\Services\LrcLibService;
use App\Services\OpenAIService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function index(): Response
    {
        $recentSearches = SearchLog::where('user_id', Auth::id())
            ->whereNotNull('selected_song')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return Inertia::render('User/Search', [
            'recentSearches' => $recentSearches
        ]);
    }

    /**
     * Search across Spotify, Last.fm, and iTunes APIs
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q');
        if (!$query) {
            return response()->json(['results' => []]);
        }

        $cacheKey = 'search_query_' . md5(strtolower(trim($query)));
        
        $results = Cache::remember($cacheKey, 3600, function () use ($query) {
            $fetchedResults = [];

            // 1. Primary Source: Spotify (fastest, most accurate)
            $spotify = new SpotifyService();
            $spotifyResults = $spotify->search($query, 5);
            
            if (!empty($spotifyResults)) {
                $fetchedResults = $spotifyResults;
            } else {
                // 2. Fallback: iTunes
                $itunes = new ITunesService();
                $fetchedResults = $itunes->search($query, 5);
                
                // 3. Second Fallback: Last.fm
                if (empty($fetchedResults)) {
                    $lastfm = new LastFmService();
                    $fetchedResults = $lastfm->search($query, 5);
                }
            }
            
            return array_slice($fetchedResults, 0, 5);
        });

        return response()->json([
            'results' => $results,
        ]);
    }

    /**
     * Get detailed song info by combining sources
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $cacheKey = 'track_details_' . md5($id);

        $song = Cache::rememberForever($cacheKey, function () use ($request) {
            $source = $request->get('source');
            $title = $request->get('title');
            $artist = $request->get('artist');
            
            $songData = [
                'title' => $title,
                'artist' => $artist,
                'album' => $request->get('album', ''),
                'album_art' => $request->get('album_art', ''),
                'release_year' => $request->get('release_year'),
                'duration_ms' => $request->get('duration_ms', 0),
                'preview_url' => $request->get('preview_url', ''),
                'genre' => '',
                'bpm' => '',
                'bpm_estimated' => false,
                'musical_key' => '',
                'key_estimated' => false,
                'stream_count' => null,
                'listener_count' => null,
                'plain_lyrics' => null,
                'synced_lyrics' => null,
            ];

            // Enrich with Last.fm data (Listeners & Tags/Genre)
            $lastfm = new LastFmService();
            $lfData = $lastfm->getTrackDetails($title, $artist);
            if ($lfData) {
                $songData['listener_count'] = $lfData['listeners'];
                if (empty($songData['album']) && !empty($lfData['album'])) $songData['album'] = $lfData['album'];
                if (!empty($lfData['tags']) && empty($songData['genre'])) {
                    $songData['genre'] = ucfirst($lfData['tags'][0]); // Take primary tag as genre
                }
            }

            // Enrich with MusicBrainz (Genre fallback)
            if (empty($songData['genre'])) {
                $musicbrainz = new MusicBrainzService();
                $mbData = $musicbrainz->getTrackDetails($title, $artist);
                if ($mbData && !empty($mbData['genre'])) {
                    $songData['genre'] = $mbData['genre'];
                }
            }

            // Enrich with Deezer (BPM)
            $deezer = new DeezerService();
            $dzData = $deezer->getTrackDetails($title, $artist);
            if ($dzData && !empty($dzData['bpm'])) {
                $songData['bpm'] = $dzData['bpm'];
                $songData['bpm_estimated'] = false;
            }

            // Enrich with LRCLIB (Lyrics)
            $lrclib = new LrcLibService();
            $durationSeconds = $songData['duration_ms'] ? (int) round($songData['duration_ms'] / 1000) : null;
            $lyricsData = $lrclib->getLyrics($title, $artist, $songData['album'] ?: null, $durationSeconds);
            if ($lyricsData && !($lyricsData['instrumental'] ?? false)) {
                $songData['plain_lyrics'] = $lyricsData['plain_lyrics'];
                $songData['synced_lyrics'] = $lyricsData['synced_lyrics'];
            }

            // Fallback: OpenAI Estimation for BPM & Key
            if (empty($songData['bpm']) || empty($songData['musical_key'])) {
                $openai = new OpenAIService();
                $aiData = $openai->estimateBpmAndKey($title, $artist, $songData['genre'] ?: 'Pop');
                
                if (empty($songData['bpm'])) {
                    $songData['bpm'] = $aiData['bpm'];
                    $songData['bpm_estimated'] = true;
                }
                if (empty($songData['musical_key'])) {
                    $songData['musical_key'] = $aiData['key'];
                    $songData['key_estimated'] = true;
                }
            }

            // Fallback: Fetch preview_url from iTunes if missing (e.g. Spotify doesn't provide one)
            if (empty($songData['preview_url'])) {
                $itunes = new ITunesService();
                $itunesResults = $itunes->search($title . ' ' . $artist, 1);
                if (!empty($itunesResults) && !empty($itunesResults[0]['preview_url'])) {
                    $songData['preview_url'] = $itunesResults[0]['preview_url'];
                }
            }

            // Convert album_art to base64 to avoid CORS issues with html2canvas during export
            if (!empty($songData['album_art']) && !str_starts_with($songData['album_art'], 'data:')) {
                try {
                    $response = \Illuminate\Support\Facades\Http::timeout(5)->get($songData['album_art']);
                    if ($response->successful()) {
                        $mimeType = $response->header('Content-Type') ?? 'image/jpeg';
                        $base64 = base64_encode($response->body());
                        $songData['album_art'] = "data:$mimeType;base64,$base64";
                    }
                } catch (\Exception $e) {
                    // Keep original URL if fetch fails
                }
            }
            
            return $songData;
        });

        return response()->json(['song' => $song]);
    }

    /**
     * Log a search for analytics
     */
    public function logSearch(Request $request): JsonResponse
    {
        SearchLog::create([
            'user_id' => Auth::id(),
            'query' => $request->get('query', ''),
            'selected_song' => $request->get('song'),
            'selected_artist' => $request->get('artist'),
            'source' => $request->get('source'),
            'external_id' => $request->get('external_id'),
            'album' => $request->get('album'),
            'album_art' => $request->get('album_art'),
            'duration_ms' => $request->get('duration_ms'),
            'release_year' => $request->get('release_year'),
            'results_count' => $request->get('results_count', 0),
        ]);

        return response()->json(['logged' => true]);
    }
}
