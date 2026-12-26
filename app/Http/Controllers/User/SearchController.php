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
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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
     * Search across Spotify and public or configured catalog providers.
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

                // 3. Keyless fallback: Deezer
                if (empty($fetchedResults)) {
                    $deezer = new DeezerService();
                    $fetchedResults = $deezer->search($query, 5);
                }

                // 4. Optional Last.fm fallback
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
        $validated = $request->validate([
            'source' => ['required', 'string', 'in:spotify,itunes,deezer,lastfm'],
            'title' => ['required', 'string', 'max:255'],
            'artist' => ['required', 'string', 'max:255'],
            'album' => ['nullable', 'string', 'max:255'],
            'release_year' => ['nullable', 'integer'],
            'duration_ms' => ['nullable', 'integer', 'min:0'],
            'preview_url' => ['nullable', 'string', 'max:2048'],
        ]);

        $providerData = $this->getProviderTrack($validated['source'], $id);
        $title = $providerData['title'] ?? $validated['title'];
        $artist = $providerData['artist'] ?? $validated['artist'];
        $album = $providerData['album'] ?? ($validated['album'] ?? '');
        $songData = [
            'title' => $title,
            'artist' => $artist,
            'album' => $album,
            'album_art' => $this->fetchProviderArtwork($providerData['album_art'] ?? null),
            'release_year' => $providerData['release_year'] ?? ($validated['release_year'] ?? null),
            'duration_ms' => $providerData['duration_ms'] ?? ($validated['duration_ms'] ?? 0),
            'preview_url' => $providerData['preview_url'] ?? ($validated['preview_url'] ?? ''),
            'genre' => $providerData['genre'] ?? '',
            'bpm' => null,
            'bpm_estimated' => false,
            'musical_key' => null,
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
                $songData['genre'] = ucfirst($lfData['tags'][0]);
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

        // Enrich with Deezer (provider-reported BPM)
        $deezer = new DeezerService();
        $dzData = $deezer->getTrackDetails($title, $artist);
        if ($dzData && !empty($dzData['bpm'])) {
            $songData['bpm'] = $dzData['bpm'];
        }

        // Enrich with LRCLIB (Lyrics)
        $lrclib = new LrcLibService();
        $durationSeconds = $songData['duration_ms'] ? (int) round($songData['duration_ms'] / 1000) : null;
        $lyricsData = $lrclib->getLyrics($title, $artist, $songData['album'] ?: null, $durationSeconds);
        if ($lyricsData && !($lyricsData['instrumental'] ?? false)) {
            $songData['plain_lyrics'] = $lyricsData['plain_lyrics'];
            $songData['synced_lyrics'] = $lyricsData['synced_lyrics'];
        }

        // AI guesses are marked as estimates; unavailable results remain unknown.
        if (empty($songData['bpm']) || empty($songData['musical_key'])) {
            $aiData = app(OpenAIService::class)->estimateBpmAndKey($title, $artist, $songData['genre'] ?: 'Pop');

            if (empty($songData['bpm']) && $aiData['bpm'] !== null) {
                $songData['bpm'] = $aiData['bpm'];
                $songData['bpm_estimated'] = true;
            }
            if (empty($songData['musical_key']) && $aiData['key'] !== null) {
                $songData['musical_key'] = $aiData['key'];
                $songData['key_estimated'] = true;
            }
        }

        // Spotify no longer provides previews; use a provider lookup when needed.
        if (empty($songData['preview_url'])) {
            $itunesResults = (new ITunesService())->search($title . ' ' . $artist, 1);
            if (!empty($itunesResults[0]['preview_url'])) {
                $songData['preview_url'] = $itunesResults[0]['preview_url'];
            }
        }

        return response()->json(['song' => $songData]);
    }

    private function getProviderTrack(string $source, string $id): ?array
    {
        if ($source === 'spotify' && preg_match('/^[A-Za-z0-9]{22}$/', $id)) {
            return (new SpotifyService())->getTrackDetails($id);
        }

        if ($source === 'itunes' && ctype_digit($id)) {
            return (new ITunesService())->getTrackDetails($id);
        }

        if ($source === 'deezer' && ctype_digit($id)) {
            return (new DeezerService())->getTrackDetailsById($id);
        }

        if ($source === 'lastfm' && preg_match('/^[a-f0-9-]{36}$/i', $id)) {
            return (new LastFmService())->getTrackDetailsByMbid($id);
        }

        return null;
    }

    private function trustedArtworkUrl(?string $url): ?string
    {
        if (!$url || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $allowedHosts = [
            'i.scdn.co',
            'itunes.apple.com',
            'lastfm.freetls.fastly.net',
            'lastfm-img2.akamaized.net',
            'cdn-images.dzcdn.net',
            'cdns-images.dzcdn.net',
            'e-cdns-images.dzcdn.net',
        ];
        $allowed = in_array($host, $allowedHosts, true)
            || str_ends_with($host, '.mzstatic.com');

        return ($parts['scheme'] ?? '') === 'https'
            && empty($parts['user'])
            && empty($parts['pass'])
            && (!isset($parts['port']) || $parts['port'] === 443)
            && $allowed
            ? $url
            : null;
    }

    private function fetchProviderArtwork(?string $url): ?string
    {
        $trustedUrl = $this->trustedArtworkUrl($url);
        if (!$trustedUrl) {
            return null;
        }

        try {
            $response = Http::withOptions([
                'allow_redirects' => false,
                'stream' => true,
                'connect_timeout' => 2,
            ])->timeout(5)->get($trustedUrl);

            if (!$response->successful()) {
                Log::warning('Trusted provider artwork request failed.', [
                    'host' => parse_url($trustedUrl, PHP_URL_HOST),
                    'status' => $response->status(),
                ]);
                return null;
            }

            $contentLength = (int) $response->header('Content-Length', 0);
            if ($contentLength > 5 * 1024 * 1024) {
                return null;
            }

            $stream = $response->toPsrResponse()->getBody();
            $body = '';
            while (!$stream->eof()) {
                $remaining = (5 * 1024 * 1024 + 1) - strlen($body);
                $body .= $stream->read(min(8192, $remaining));
                if (strlen($body) > 5 * 1024 * 1024) {
                    return null;
                }
            }

            $declaredType = strtolower(trim(explode(';', $response->header('Content-Type', ''))[0]));
            $image = @getimagesizefromstring($body);
            $actualType = $image['mime'] ?? null;
            if (!$actualType || $actualType !== $declaredType || !in_array($actualType, [
                'image/jpeg',
                'image/png',
                'image/webp',
                'image/gif',
            ], true)) {
                return null;
            }

            return 'data:' . $actualType . ';base64,' . base64_encode($body);
        } catch (\Throwable $exception) {
            Log::warning('Trusted provider artwork could not be fetched.', [
                'host' => parse_url($trustedUrl, PHP_URL_HOST),
                'exception' => $exception::class,
            ]);

            return null;
        }
    }

    /**
     * Log a search for analytics
     */
    public function logSearch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
            'song' => ['nullable', 'string', 'max:255'],
            'artist' => ['nullable', 'string', 'max:255'],
            'source' => ['nullable', 'string', 'in:spotify,itunes,deezer,lastfm'],
            'external_id' => ['nullable', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) && ! is_int($value)) {
                    $fail('The external ID must be a string or integer.');
                } elseif (mb_strlen((string) $value) > 128) {
                    $fail('The external ID may not be greater than 128 characters.');
                }
            }],
            'album' => ['nullable', 'string', 'max:255'],
            'album_art' => ['nullable', 'string', 'max:2048'],
            'duration_ms' => ['nullable', 'integer', 'min:0', 'max:86400000'],
            'release_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'results_count' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]);

        $albumArt = $validated['album_art'] ?? null;
        if (
            ! is_string($albumArt)
            || filter_var($albumArt, FILTER_VALIDATE_URL) === false
            || ! preg_match('/^https?:\/\//i', $albumArt)
        ) {
            $albumArt = null;
        }

        SearchLog::create([
            'user_id' => Auth::id(),
            'query' => $validated['query'] ?? '',
            'selected_song' => $validated['song'] ?? null,
            'selected_artist' => $validated['artist'] ?? null,
            'source' => $validated['source'] ?? null,
            'external_id' => array_key_exists('external_id', $validated) && $validated['external_id'] !== null
                ? (string) $validated['external_id']
                : null,
            'album' => $validated['album'] ?? null,
            'album_art' => $albumArt,
            'duration_ms' => $validated['duration_ms'] ?? null,
            'release_year' => $validated['release_year'] ?? null,
            'results_count' => $validated['results_count'] ?? 0,
        ]);

        return response()->json(['logged' => true]);
    }
}
