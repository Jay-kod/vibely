<?php

namespace App\Services;

use App\Models\ApiKey;
use Illuminate\Support\Facades\Cache;

class ApiCredentialResolver
{
    private const CACHE_TTL_SECONDS = 60;

    /**
     * @return array{client_id: ?string, client_secret: ?string, api_key: ?string}
     */
    public function resolve(string $service): array
    {
        return Cache::remember(
            $this->cacheKey($service),
            now()->addSeconds(self::CACHE_TTL_SECONDS),
            function () use ($service): array {
                $credentials = ApiKey::query()->where('service', $service)->first();

                return [
                    'client_id' => $credentials?->client_id ?: config("services.{$service}.client_id"),
                    'client_secret' => $credentials?->client_secret ?: config("services.{$service}.client_secret"),
                    'api_key' => $credentials?->api_key ?: config("services.{$service}.api_key"),
                ];
            }
        );
    }

    public function invalidate(string $service, ?string ...$clientIds): void
    {
        Cache::forget($this->cacheKey($service));
        Cache::forget('api_key_' . $service);

        if ($service !== 'spotify') {
            return;
        }

        $clientIds[] = config('services.spotify.client_id');
        foreach (array_unique(array_filter($clientIds)) as $clientId) {
            Cache::forget('spotify_app_token_' . hash('sha256', $clientId));
        }
    }

    private function cacheKey(string $service): string
    {
        return 'api_credentials_' . $service;
    }
}
