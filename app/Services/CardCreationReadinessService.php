<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CardCreationReadinessService
{
    private const CACHE_KEY = 'card_creation_catalog_connections';

    public function status(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addSeconds(60), function (): array {
            $providers = ['spotify' => $this->checkSpotify()];
            $ready = $providers['spotify']['status'] === 'connected';

            if ($ready) {
                $providers['itunes'] = $this->notRequired('iTunes Search', 'Spotify is available; iTunes remains a fallback.');
            } else {
                $providers['itunes'] = $this->checkITunes();
                $ready = $providers['itunes']['status'] === 'connected';
            }

            if ($ready) {
                $providers['deezer'] = $this->notRequired('Deezer', 'Deezer is optional while another catalog provider is available.');
            } else {
                $providers['deezer'] = $this->checkDeezer();
                $ready = $providers['deezer']['status'] === 'connected';
            }

            if ($ready) {
                $providers['lastfm'] = $this->notRequired('Last.fm', 'Last.fm is optional and is not needed while another provider is available.');
            } else {
                $providers['lastfm'] = $this->checkLastFm();
                $ready = $providers['lastfm']['status'] === 'connected';
            }

            return [
                'ready' => $ready,
                'providers' => $providers,
                'directions' => [
                    'Ask an administrator to configure Spotify Client ID and Client Secret under Admin > API Integrations. Get them from the Spotify Developer Dashboard.',
                    'iTunes Search needs no API key. Restore outbound HTTPS access from the application server to itunes.apple.com.',
                    'Deezer search needs no API key. Restore outbound HTTPS access from the application server to api.deezer.com. Last.fm is optional.',
                ],
            ];
        });
    }

    private function notRequired(string $name, string $message): array
    {
        return [
            'name' => $name,
            'status' => 'not_required',
            'message' => $message,
        ];
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function checkSpotify(): array
    {
        $credentials = app(ApiCredentialResolver::class)->resolve('spotify');

        if (!$credentials['client_id'] || !$credentials['client_secret']) {
            return [
                'name' => 'Spotify',
                'status' => 'not_configured',
                'message' => 'Spotify Client ID and Client Secret are not configured.',
            ];
        }

        try {
            $response = Http::connectTimeout(2)
                ->timeout(3)
                ->asForm()
                ->post('https://accounts.spotify.com/api/token', [
                    'grant_type' => 'client_credentials',
                    'client_id' => $credentials['client_id'],
                    'client_secret' => $credentials['client_secret'],
                ]);
        } catch (ConnectionException $exception) {
            $this->logConnectionFailure('spotify', $exception);

            return [
                'name' => 'Spotify',
                'status' => 'unavailable',
                'message' => 'Spotify could not be reached from the application server.',
            ];
        }

        if ($response->successful() && is_string($response->json('access_token'))) {
            return [
                'name' => 'Spotify',
                'status' => 'connected',
                'message' => 'Spotify search credentials are working.',
            ];
        }

        return [
            'name' => 'Spotify',
            'status' => 'unavailable',
            'message' => 'Spotify rejected the credentials or did not return an access token.',
        ];
    }

    private function checkITunes(): array
    {
        try {
            $response = Http::connectTimeout(2)
                ->timeout(3)
                ->get('https://itunes.apple.com/search', [
                    'term' => 'music',
                    'media' => 'music',
                    'entity' => 'song',
                    'limit' => 1,
                ]);
        } catch (ConnectionException $exception) {
            $this->logConnectionFailure('itunes', $exception);

            return [
                'name' => 'iTunes Search',
                'status' => 'unavailable',
                'message' => 'The public iTunes Search service could not be reached.',
            ];
        }

        if ($response->successful() && is_array($response->json('results'))) {
            return [
                'name' => 'iTunes Search',
                'status' => 'connected',
                'message' => 'iTunes Search is available; no API key is required.',
            ];
        }

        return [
            'name' => 'iTunes Search',
            'status' => 'unavailable',
            'message' => 'The public iTunes Search service did not respond successfully.',
        ];
    }

    private function checkDeezer(): array
    {
        try {
            $response = Http::connectTimeout(2)
                ->timeout(3)
                ->get('https://api.deezer.com/search', [
                    'q' => 'music',
                    'limit' => 1,
                ]);
        } catch (ConnectionException $exception) {
            $this->logConnectionFailure('deezer', $exception);

            return [
                'name' => 'Deezer',
                'status' => 'unavailable',
                'message' => 'The public Deezer service could not be reached.',
            ];
        }

        if ($response->successful() && is_array($response->json('data'))) {
            return [
                'name' => 'Deezer',
                'status' => 'connected',
                'message' => 'Deezer search is available; no API key is required.',
            ];
        }

        return [
            'name' => 'Deezer',
            'status' => 'unavailable',
            'message' => 'The public Deezer service did not respond successfully.',
        ];
    }

    private function checkLastFm(): array
    {
        $apiKey = app(ApiCredentialResolver::class)->resolve('lastfm')['api_key'];

        if (!$apiKey) {
            return [
                'name' => 'Last.fm',
                'status' => 'not_configured',
                'message' => 'Last.fm is an optional fallback and has no API key configured.',
            ];
        }

        try {
            $response = Http::connectTimeout(2)
                ->timeout(3)
                ->get('https://ws.audioscrobbler.com/2.0/', [
                    'method' => 'chart.getTopTracks',
                    'api_key' => $apiKey,
                    'format' => 'json',
                    'limit' => 1,
                ]);
        } catch (ConnectionException $exception) {
            $this->logConnectionFailure('lastfm', $exception);

            return [
                'name' => 'Last.fm',
                'status' => 'unavailable',
                'message' => 'Last.fm could not be reached from the application server.',
            ];
        }

        $lastFmError = $response->json('error');
        if ($response->successful() && !$lastFmError) {
            return [
                'name' => 'Last.fm',
                'status' => 'connected',
                'message' => 'Last.fm is available as an optional catalog fallback.',
            ];
        }

        return [
            'name' => 'Last.fm',
            'status' => 'unavailable',
            'message' => (int) $lastFmError === 33
                ? 'Last.fm requires an active Pro account for chart data. This connection is optional; Deezer is available without a key.'
                : 'Last.fm rejected the API key or did not respond successfully. Last.fm is optional; Deezer is available without a key.',
        ];
    }

    private function logConnectionFailure(string $provider, ConnectionException $exception): void
    {
        Log::warning('Card creation provider readiness check failed.', [
            'provider' => $provider,
            'exception' => $exception::class,
        ]);
    }
}
