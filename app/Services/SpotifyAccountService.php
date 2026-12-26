<?php

namespace App\Services;

use App\Models\SpotifyConnection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SpotifyAccountService
{
    private ?array $lastError = null;

    public function lastError(): ?array
    {
        return $this->lastError;
    }

    public function responseError(\Illuminate\Http\Client\Response $response): array
    {
        $retryAfter = (int) ($response->header('Retry-After') ?: 0);
        $spotifyError = $response->json('error');

        if ($response->status() === 429) {
            return [
                'type' => 'rate_limited',
                'status' => 429,
                'retry_after' => $retryAfter,
                'message' => $retryAfter > 0
                    ? "Spotify rate limit reached. Retry after {$retryAfter} seconds."
                    : 'Spotify rate limit reached. Retry after the limit window resets.',
            ];
        }

        if ($response->status() === 401) {
            return [
                'type' => 'authorization_expired',
                'status' => 401,
                'retry_after' => 0,
                'message' => 'The Spotify authorization is invalid or expired. Reconnect the account.',
            ];
        }

        if ($response->status() === 403) {
            return [
                'type' => 'forbidden',
                'status' => 403,
                'retry_after' => 0,
                'message' => 'Spotify denied this operation. Verify the account permissions and endpoint access.',
            ];
        }

        return [
            'type' => 'api_error',
            'status' => $response->status(),
            'retry_after' => $retryAfter,
            'message' => is_array($spotifyError)
                ? 'Spotify could not complete the request.'
                : 'Spotify returned an unavailable response.',
        ];
    }

    public function scopes(): array
    {
        return [
            'user-read-private',
            'playlist-read-private',
            'playlist-read-collaborative',
            'playlist-modify-private',
            'playlist-modify-public',
            'user-top-read',
            'user-library-read',
        ];
    }

    public function redirectUri(): string
    {
        return config('services.spotify.redirect_uri') ?: route('user.spotify.callback');
    }

    public function credentials(): ?object
    {
        $credentials = app(ApiCredentialResolver::class)->resolve('spotify');
        $clientId = $credentials['client_id'];
        $clientSecret = $credentials['client_secret'];
        if (!$clientId || !$clientSecret) {
            return null;
        }

        return (object) [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
        ];
    }

    public function authorizationUrl(?SpotifyConnection $connection = null): ?string
    {
        $credentials = $this->credentials();
        if (!$credentials || !$credentials->client_id) {
            return null;
        }

        $state = bin2hex(random_bytes(24));
        $states = session('spotify_oauth_states', []);
        if (!is_array($states)) {
            $states = [];
        }

        $now = now()->getTimestamp();
        $states = array_filter($states, fn ($expiresAt) => is_numeric($expiresAt) && (int) $expiresAt >= $now);
        $states[$state] = now()->addMinutes(30)->getTimestamp();
        $states = array_slice($states, -10, null, true);
        session([
            'spotify_oauth_states' => $states,
            'spotify_oauth_state' => $state,
        ]);

        $scopes = $this->scopes();

        return 'https://accounts.spotify.com/authorize?' . http_build_query([
            'client_id' => $credentials->client_id,
            'response_type' => 'code',
            'redirect_uri' => $this->redirectUri(),
            'scope' => implode(' ', $scopes),
            'state' => $state,
            'show_dialog' => 'true',
        ]);
    }

    public function exchangeCode(string $code): ?array
    {
        $credentials = $this->credentials();
        if (!$credentials || !$credentials->client_id || !$credentials->client_secret) {
            return null;
        }

        $response = Http::timeout(15)->asForm()->post('https://accounts.spotify.com/api/token', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->redirectUri(),
            'client_id' => $credentials->client_id,
            'client_secret' => $credentials->client_secret,
        ]);

        return $response->successful() ? $response->json() : null;
    }

    public function refresh(SpotifyConnection $connection): bool
    {
        $credentials = $this->credentials();
        if (!$credentials || !$credentials->client_secret || !$connection->refresh_token) {
            return false;
        }

        $response = Http::timeout(15)->asForm()->post('https://accounts.spotify.com/api/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $connection->refresh_token,
            'client_id' => $credentials->client_id,
            'client_secret' => $credentials->client_secret,
        ]);

        if (!$response->successful()) {
            Log::warning('Spotify token refresh failed', ['status' => $response->status()]);
            return false;
        }

        $connection->access_token = $response->json('access_token');
        if ($response->json('refresh_token')) {
            $connection->refresh_token = $response->json('refresh_token');
        }
        $connection->expires_at = now()->addSeconds((int) $response->json('expires_in', 3600));
        $connection->save();
        return true;
    }

    public function accessToken(SpotifyConnection $connection): ?string
    {
        if ($connection->expires_at->lte(now()->addMinute())) {
            if (!$this->refresh($connection)) {
                return null;
            }
            $connection->refresh();
        }

        return $connection->access_token;
    }

    public function get(string $path, SpotifyConnection $connection, array $query = [])
    {
        $token = $this->accessToken($connection);
        if (!$token) {
            $this->lastError = [
                'type' => 'authorization_expired',
                'status' => 401,
                'retry_after' => 0,
                'message' => 'The Spotify authorization is invalid or expired. Reconnect the account.',
            ];
            return null;
        }

        $response = Http::timeout(15)->withToken($token)->get('https://api.spotify.com/v1/' . ltrim($path, '/'), $query);
        if ($response->failed()) {
            Log::warning('Spotify API request failed', ['path' => $path, 'status' => $response->status()]);
            $this->lastError = $this->responseError($response);
            return null;
        }
        $this->lastError = null;
        return $response;
    }

    public function mutate(string $method, string $path, SpotifyConnection $connection, array $payload = [])
    {
        $token = $this->accessToken($connection);
        if (!$token) {
            $this->lastError = [
                'type' => 'authorization_expired',
                'status' => 401,
                'retry_after' => 0,
                'message' => 'The Spotify authorization is invalid or expired. Reconnect the account.',
            ];
            return null;
        }

        $request = Http::timeout(15)->withToken($token);
        $response = match (strtoupper($method)) {
            'POST' => $request->post('https://api.spotify.com/v1/' . ltrim($path, '/'), $payload),
            'PUT' => $request->put('https://api.spotify.com/v1/' . ltrim($path, '/'), $payload),
            'DELETE' => $request->delete('https://api.spotify.com/v1/' . ltrim($path, '/'), $payload),
            default => null,
        };

        if (!$response || $response->failed()) {
            Log::warning('Spotify mutation failed', [
                'method' => $method,
                'path' => $path,
                'status' => $response?->status(),
            ]);
            $this->lastError = $response ? $this->responseError($response) : [
                'type' => 'api_error',
                'status' => 0,
                'retry_after' => 0,
                'message' => 'Spotify returned no response.',
            ];
            return null;
        }

        $this->lastError = null;
        return $response;
    }
}
