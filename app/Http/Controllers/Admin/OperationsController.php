<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Services\PublicApiHealthService;
use App\Services\SystemHealthService;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class OperationsController extends Controller
{
    private const INTEGRATIONS = [
        'spotify' => [
            'label' => 'Spotify',
            'purpose' => 'Primary song search and Spotify features; iTunes is the catalog fallback.',
            'credentials' => ['client_id', 'client_secret'],
            'docs' => 'https://developer.spotify.com/dashboard',
        ],
        'itunes' => [
            'label' => 'iTunes Search / Apple Music charts',
            'purpose' => 'Public catalog fallback and country Top Songs charts.',
            'credentials' => [],
            'docs' => 'https://affiliate.itunes.apple.com/resources/documentation/itunes-store-web-service-search-api/',
        ],
        'lastfm' => [
            'label' => 'Last.fm',
            'purpose' => 'Optional alternate global charts and listener stats; Deezer works without a key.',
            'credentials' => ['api_key'],
            'docs' => 'https://www.last.fm/api/account/create',
        ],
        'deezer' => [
            'label' => 'Deezer',
            'purpose' => 'Keyless global chart and catalog fallback, plus optional BPM enrichment.',
            'credentials' => [],
            'docs' => 'https://developers.deezer.com/api',
        ],
        'musicbrainz' => [
            'label' => 'MusicBrainz',
            'purpose' => 'Optional metadata and genre enrichment.',
            'credentials' => [],
            'docs' => 'https://musicbrainz.org/doc/MusicBrainz_API',
        ],
        'lrclib' => [
            'label' => 'LRCLIB',
            'purpose' => 'Optional plain and synchronized lyrics.',
            'credentials' => [],
            'docs' => 'https://lrclib.net/docs',
        ],
        'gemini' => [
            'label' => 'Google Gemini',
            'purpose' => 'AI assistant and music generation; one AI provider is required for AI features.',
            'credentials' => ['api_key'],
            'docs' => 'https://aistudio.google.com/app/apikey',
        ],
        'openai' => [
            'label' => 'OpenAI',
            'purpose' => 'AI fallback and analysis; one AI provider is required for AI features.',
            'credentials' => ['api_key'],
            'docs' => 'https://platform.openai.com/api-keys',
        ],
    ];

    public function index(SystemHealthService $systemHealth, PublicApiHealthService $publicApiHealth): Response
    {
        $health = $systemHealth->snapshot();
        $publicChecks = $publicApiHealth->checks();
        foreach ($publicChecks as $service => $check) {
            $health['checks']["public_{$service}"] = $check + [
                'actionUrl' => route('admin.api-keys.show', $service),
                'actionLabel' => 'Open ' . $check['label'] . ' connection',
            ];
        }

        $requiredChecks = array_filter(
            $health['checks'],
            fn (array $check): bool => !($check['optional'] ?? false)
        );
        $statuses = array_column($requiredChecks, 'status');
        $health['status'] = in_array('unavailable', $statuses, true)
            ? 'unavailable'
            : (in_array('degraded', $statuses, true) ? 'degraded' : 'healthy');
        $healthyCount = count(array_filter($statuses, fn (string $status): bool => $status === 'healthy'));
        $totalCount = count($statuses);
        $health['summary'] = [
            'healthy' => $healthyCount,
            'degraded' => count(array_filter($statuses, fn (string $status): bool => $status === 'degraded')),
            'unavailable' => count(array_filter($statuses, fn (string $status): bool => $status === 'unavailable')),
            'total' => $totalCount,
            'percentage' => $totalCount > 0 ? (int) round(($healthyCount / $totalCount) * 100) : 0,
        ];

        $apiKeys = collect(self::INTEGRATIONS)
            ->mapWithKeys(fn (array $metadata, string $service): array => [
                $service => ApiKey::firstOrCreate(['service' => $service]),
            ]);

        $integrations = $apiKeys->map(function (ApiKey $apiKey, string $service) use ($publicChecks): array {
            $metadata = self::INTEGRATIONS[$service];
            $credentials = [
                'client_id' => $apiKey->client_id ?: config("services.{$service}.client_id"),
                'client_secret' => $apiKey->client_secret ?: config("services.{$service}.client_secret"),
                'api_key' => $apiKey->api_key ?: config("services.{$service}.api_key"),
            ];
            $configured = $metadata['credentials'] === []
                || collect($metadata['credentials'])->every(fn (string $field): bool => filled($credentials[$field]));
            $backendCheck = $publicChecks[$service] ?? null;

            return [
                'id' => $apiKey->id,
                'service' => $service,
                'label' => $metadata['label'],
                'purpose' => $metadata['purpose'],
                'configured' => $configured,
                'status' => $backendCheck
                    ? ($backendCheck['status'] === 'healthy' ? 'connected' : 'error')
                    : $apiKey->status,
                'lastTestedAt' => $backendCheck['checkedAt'] ?? $apiKey->last_tested_at?->toIso8601String(),
                'lastTestMessage' => $backendCheck['message'] ?? $apiKey->last_test_message,
                'backendChecked' => $backendCheck !== null,
                'docsUrl' => $metadata['docs'],
                'testUrl' => route('admin.api-keys.test', $apiKey),
                'settingsUrl' => $service === 'gemini'
                    ? route('admin.gemini.index')
                    : route('admin.api-keys.show', $service),
            ];
        })->values();
        $connectedAiProviders = $integrations
            ->whereIn('service', ['gemini', 'openai'])
            ->where('status', 'connected')
            ->pluck('service')
            ->all();
        $integrations = $integrations->map(function (array $integration) use ($connectedAiProviders): array {
            $integration['optional'] = in_array($integration['service'], ['lastfm', 'musicbrainz', 'lrclib'], true)
                || (in_array($integration['service'], ['gemini', 'openai'], true)
                    && count(array_diff($connectedAiProviders, [$integration['service']])) > 0);

            return $integration;
        });

        return Inertia::render('Admin/Operations', [
            'systemHealth' => $health,
            'integrations' => $integrations,
            'readiness' => $this->featureReadiness($health, $integrations),
        ]);
    }

    private function featureReadiness(array $health, Collection $integrations): array
    {
        $integrationByService = $integrations->keyBy('service');
        $checks = $health['checks'];
        $catalogProviders = $integrationByService->only(['spotify', 'itunes', 'deezer', 'lastfm']);
        $aiProviders = $integrationByService->only(['gemini', 'openai']);

        return [
            $this->feature(
                'Core application',
                'application, database, cache, storage',
                'Required for login, data access, caching, and saved artwork or uploads.',
                $this->combineStatuses(array_intersect_key($checks, array_flip(['application', 'database', 'cache', 'storage']))),
                null
            ),
            $this->feature(
                'Song search and country charts',
                'Spotify, iTunes Search, Deezer, or Last.fm',
                'At least one catalog provider must be reachable. Global charts use keyless Deezer by default; Last.fm is optional. Country charts use Apple Music.',
                $this->integrationGroupStatus($catalogProviders, ['connected']),
                route('admin.api-keys.index')
            ),
            $this->feature(
                'AI tools',
                'Google Gemini or OpenAI',
                'At least one AI provider must be connected for AI assistant and generation features.',
                $this->integrationGroupStatus($aiProviders, ['connected']),
                route('admin.gemini.index')
            ),
            $this->feature(
                'Background processing',
                'Queue backend, default worker, stem worker, scheduler',
                'AI and Spotify jobs, audio stems, and recurring cleanup depend on these components.',
                $this->combineStatuses(array_intersect_key($checks, array_flip(['queue', 'defaultWorker', 'stemWorker', 'scheduler']))),
                route('admin.queue.index')
            ),
        ];
    }

    private function feature(string $name, string $dependencies, string $impact, string $status, ?string $actionUrl): array
    {
        $messages = [
            'healthy' => 'All checked dependencies are connected.',
            'degraded' => 'One or more dependencies need attention.',
            'unavailable' => 'A required dependency is unavailable.',
            'untested' => 'Run the connection tests to verify these dependencies.',
            'not_configured' => 'Configure at least one supported provider.',
        ];

        return [
            'name' => $name,
            'dependencies' => $dependencies,
            'impact' => $impact,
            'status' => $status,
            'message' => $messages[$status] ?? 'Dependency status is unknown.',
            'actionUrl' => $actionUrl,
        ];
    }

    private function integrationGroupStatus(Collection $integrations, array $healthyStatuses): string
    {
        if ($integrations->contains(fn (array $integration): bool => in_array($integration['status'], $healthyStatuses, true))) {
            return 'healthy';
        }

        $configured = $integrations->filter(fn (array $integration): bool => $integration['configured']);
        if ($configured->isEmpty()) {
            return 'not_configured';
        }
        if ($configured->contains(fn (array $integration): bool => $integration['status'] === 'untested')) {
            return 'untested';
        }
        if ($configured->contains(fn (array $integration): bool => in_array($integration['status'], ['error', 'invalid', 'rate_limited'], true))) {
            return 'degraded';
        }

        return 'untested';
    }

    private function combineStatuses(array $checks): string
    {
        $statuses = array_column($checks, 'status');

        if (in_array('unavailable', $statuses, true)) {
            return 'unavailable';
        }
        if (in_array('degraded', $statuses, true)) {
            return 'degraded';
        }

        return 'healthy';
    }
}
