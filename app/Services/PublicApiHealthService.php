<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class PublicApiHealthService
{
    private const CACHE_SECONDS = 30;

    private const PROVIDERS = [
        'itunes' => [
            'label' => 'iTunes Search',
            'impact' => 'Song catalog search fallback and Apple country charts depend on this public endpoint.',
            'fix' => 'Check Apple Search API availability and outbound HTTPS from the application server.',
        ],
        'deezer' => [
            'label' => 'Deezer',
            'impact' => 'Optional track metadata and BPM enrichment depend on this public endpoint.',
            'fix' => 'Check Deezer API availability and outbound HTTPS from the application server.',
        ],
        'musicbrainz' => [
            'label' => 'MusicBrainz',
            'optional' => true,
            'impact' => 'Optional recording metadata and genre enrichment depend on this public endpoint.',
            'fix' => 'Check MusicBrainz availability, request rate limits, and outbound HTTPS from the application server.',
        ],
        'lrclib' => [
            'label' => 'LRCLIB',
            'optional' => true,
            'impact' => 'Optional lyrics lookup depends on this public endpoint.',
            'fix' => 'Check LRCLIB availability and outbound HTTPS from the application server.',
        ],
    ];

    public function checks(): array
    {
        $checks = [];

        foreach (self::PROVIDERS as $service => $provider) {
            $checks[$service] = Cache::remember(
                "public-api-health:{$service}",
                now()->addSeconds(self::CACHE_SECONDS),
                fn (): array => $this->probe($service, $provider)
            );
            $checks[$service]['optional'] = $provider['optional'] ?? false;
        }

        return $checks;
    }

    private function probe(string $service, array $provider): array
    {
        try {
            $response = $this->request($service);

            if ($response->successful() && $this->hasExpectedResponse($service, $response)) {
                return [
                    'label' => $provider['label'],
                    'status' => 'healthy',
                    'message' => "{$provider['label']} backend connection is working.",
                    'checkedAt' => now()->toIso8601String(),
                    'impact' => $provider['impact'],
                    'fix' => null,
                    'diagnostic' => null,
                ];
            }

            $status = $response->status();
            $hasUnexpectedPayload = $response->successful();

            return [
                'label' => $provider['label'],
                'status' => 'unavailable',
                'message' => $hasUnexpectedPayload
                    ? "{$provider['label']} returned an unexpected response."
                    : ($status >= 500
                        ? "{$provider['label']} backend is temporarily unavailable (HTTP {$status})."
                        : "{$provider['label']} backend returned HTTP {$status}."),
                'checkedAt' => now()->toIso8601String(),
                'impact' => $provider['impact'],
                'fix' => $provider['fix'],
                'diagnostic' => $hasUnexpectedPayload ? 'Unexpected response format' : "HTTP {$status}",
            ];
        } catch (ConnectionException $exception) {
            Log::warning('Public API health check could not connect.', [
                'service' => $service,
                'exception' => $exception::class,
            ]);

            return [
                'label' => $provider['label'],
                'status' => 'unavailable',
                'message' => "{$provider['label']} could not be reached from this server.",
                'checkedAt' => now()->toIso8601String(),
                'impact' => $provider['impact'],
                'fix' => $provider['fix'],
                'diagnostic' => $exception::class,
            ];
        } catch (Throwable $exception) {
            Log::warning('Public API health check failed.', [
                'service' => $service,
                'exception' => $exception::class,
            ]);

            return [
                'label' => $provider['label'],
                'status' => 'unavailable',
                'message' => "{$provider['label']} health check failed.",
                'checkedAt' => now()->toIso8601String(),
                'impact' => $provider['impact'],
                'fix' => $provider['fix'],
                'diagnostic' => $exception::class,
            ];
        }
    }

    private function request(string $service): Response
    {
        return match ($service) {
            'itunes' => Http::timeout(3)->get('https://itunes.apple.com/search', [
                'term' => 'vibely health check',
                'limit' => 1,
            ]),
            'deezer' => Http::timeout(3)->get('https://api.deezer.com/search', [
                'q' => 'vibely',
                'limit' => 1,
            ]),
            'musicbrainz' => Http::withHeaders([
                'User-Agent' => 'Vibely/1.0 (health-check)',
                'Accept' => 'application/json',
            ])->timeout(3)->get('https://musicbrainz.org/ws/2/recording/', [
                'query' => 'recording:vibely',
                'limit' => 1,
                'fmt' => 'json',
            ]),
            'lrclib' => Http::withHeaders([
                'User-Agent' => 'Vibely/1.0',
            ])->timeout(3)->get('https://lrclib.net/api/search', [
                'q' => 'vibely',
            ]),
            default => throw new RuntimeException("Unsupported public API health check: {$service}"),
        };
    }

    private function hasExpectedResponse(string $service, Response $response): bool
    {
        $body = $response->json();

        return match ($service) {
            'itunes' => is_array($body['results'] ?? null),
            'deezer' => is_array($body['data'] ?? null),
            'musicbrainz' => is_array($body['recordings'] ?? null),
            'lrclib' => is_array($body),
            default => false,
        };
    }
}
