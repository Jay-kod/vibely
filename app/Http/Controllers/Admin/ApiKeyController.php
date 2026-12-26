<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\SystemSetting;
use App\Services\ApiCredentialResolver;
use App\Services\CardCreationReadinessService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class ApiKeyController extends Controller
{
    public function index(): Response
    {
        $services = ['spotify', 'lastfm', 'itunes', 'deezer', 'musicbrainz', 'lrclib', 'gemini', 'openai'];
        $apiKeys = ApiKey::whereIn('service', $services)->get();

        foreach ($services as $service) {
            if (!$apiKeys->where('service', $service)->first()) {
                ApiKey::create(['service' => $service]);
                $apiKeys = ApiKey::whereIn('service', $services)->get();
            }
        }
        $apiKeys = $apiKeys
            ->sortBy(fn (ApiKey $key): int => array_search($key->service, $services, true))
            ->values();
        $connectedAiProviders = $apiKeys
            ->whereIn('service', ['gemini', 'openai'])
            ->where('status', 'connected')
            ->pluck('service')
            ->all();

        return Inertia::render('Admin/ApiKeys', [
            'apiKeys' => $apiKeys->map(function (ApiKey $key) use ($connectedAiProviders): array {
                return $this->apiKeyData($key) + [
                    'optional' => $this->isOptionalProvider($key->service, $connectedAiProviders),
                ];
            }),
            'aiSettings' => [
                'primary_provider' => SystemSetting::get('ai_primary_provider', 'gemini'),
                'fallback_provider' => SystemSetting::get('ai_fallback_provider', 'openai'),
                'gemini_model' => SystemSetting::get('gemini_model', config('services.gemini.model', 'gemini-helium')),
                'openai_model' => SystemSetting::get('openai_model', config('services.openai.model', 'gpt-4o-mini')),
                'assistant_enabled' => filter_var(SystemSetting::get('ai_assistant_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                'playlist_proposals_enabled' => filter_var(SystemSetting::get('ai_playlist_proposals_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                'songcard_enabled' => filter_var(SystemSetting::get('ai_songcard_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            ],
        ]);
    }

    public function showService(string $service): Response|RedirectResponse
    {
        abort_unless(in_array($service, [
            'spotify',
            'lastfm',
            'itunes',
            'deezer',
            'musicbrainz',
            'lrclib',
            'gemini',
            'openai',
        ], true), 404);

        $apiKey = ApiKey::firstOrCreate(['service' => $service]);

        if ($service === 'gemini') {
            return redirect()->route('admin.gemini.index');
        }

        $connectedAiProviders = ApiKey::whereIn('service', ['gemini', 'openai'])
            ->where('status', 'connected')
            ->pluck('service')
            ->all();

        return Inertia::render('Admin/ApiIntegration', [
            'apiKey' => $this->apiKeyData($apiKey) + [
                'optional' => $this->isOptionalProvider($service, $connectedAiProviders),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service' => 'required|string|in:spotify,lastfm,itunes,deezer,musicbrainz,lrclib,gemini,openai',
            'client_id' => 'nullable|string',
            'client_secret' => 'nullable|string',
            'api_key' => 'nullable|string',
        ]);

        $apiKey = ApiKey::firstOrNew(['service' => $validated['service']]);
        $previousClientId = $apiKey->client_id;
        $credentials = array_intersect_key($validated, array_flip(['client_id', 'client_secret', 'api_key']));
        $apiKey->fill($credentials + [
            'status' => 'untested',
            'last_test_message' => null,
        ])->save();
        app(ApiCredentialResolver::class)->invalidate(
            $apiKey->service,
            $previousClientId,
            $apiKey->client_id
        );
        app(CardCreationReadinessService::class)->clearCache();
        $this->invalidateTrendingCache($apiKey->service);

        return redirect()->back()->with('success', 'API key saved successfully.');
    }

    public function update(Request $request, ApiKey $apiKey): RedirectResponse
    {
        $previousClientId = $apiKey->client_id;
        $validated = $request->validate([
            'client_id' => 'nullable|string',
            'client_secret' => 'nullable|string',
            'api_key' => 'nullable|string',
        ]);

        $credentials = array_intersect_key($validated, array_flip(['client_id', 'client_secret', 'api_key']));
        $apiKey->fill($credentials + [
            'status' => 'untested',
            'last_test_message' => null,
        ])->save();
        app(ApiCredentialResolver::class)->invalidate(
            $apiKey->service,
            $previousClientId,
            $apiKey->client_id
        );
        app(CardCreationReadinessService::class)->clearCache();
        $this->invalidateTrendingCache($apiKey->service);

        return redirect()->back()->with('success', 'API key updated.');
    }

    /**
     * Test an API connection
     */
    public function test(ApiKey $apiKey): JsonResponse
    {
        $status = 'error';
        $message = 'Connection test failed.';

        try {
            switch ($apiKey->service) {
                case 'lastfm':
                    $response = Http::timeout(15)->get('https://ws.audioscrobbler.com/2.0/', [
                        'method' => 'chart.getTopTracks',
                        'api_key' => $apiKey->api_key,
                        'format' => 'json',
                        'limit' => 1,
                    ]);
                    $lastFmError = $response->json('error');
                    if ($response->successful() && !$lastFmError) {
                        $status = 'connected';
                        $message = 'Last.fm API is connected and working.';
                    } elseif ((int) $lastFmError === 33) {
                        $message = 'Last.fm requires an active Pro account for chart data. This connection is optional; Deezer provides global charts without a key.';
                    } elseif ($response->failed()) {
                        $message = 'Last.fm returned HTTP ' . $response->status() . '. This connection is optional; Deezer provides global charts without a key.';
                    } else {
                        $message = 'Last.fm rejected this API key. Verify the key and account access, or leave this optional connection unconfigured and use Deezer.';
                    }
                    break;

                case 'spotify':
                    $clientId = $apiKey->client_id ?: config('services.spotify.client_id');
                    $clientSecret = $apiKey->client_secret ?: config('services.spotify.client_secret');
                    if (!$clientId || !$clientSecret) {
                        $message = 'Spotify client ID and secret are not configured.';
                        break;
                    }
                    $response = Http::timeout(5)->asForm()->post('https://accounts.spotify.com/api/token', [
                        'grant_type' => 'client_credentials',
                        'client_id' => $clientId,
                        'client_secret' => $clientSecret,
                    ]);
                    if ($response->successful()) {
                        $status = 'connected';
                        $message = 'Spotify API is connected and working.';
                    }
                    break;

                case 'itunes':
                    $response = Http::timeout(5)->get('https://itunes.apple.com/search', [
                        'term' => 'test',
                        'limit' => 1,
                    ]);
                    if ($response->successful()) {
                        $status = 'connected';
                        $message = 'iTunes API is connected and working.';
                    }
                    break;

                case 'deezer':
                    $response = Http::timeout(5)->get('https://api.deezer.com/search', [
                        'q' => 'test',
                        'limit' => 1,
                    ]);
                    if ($response->successful()) {
                        $status = 'connected';
                        $message = 'Deezer API is connected and working.';
                    }
                    break;

                case 'musicbrainz':
                    $response = Http::withHeaders([
                        'User-Agent' => 'Songcard/1.0 ( support@songcard.test )',
                        'Accept' => 'application/json',
                    ])->timeout(5)->get('https://musicbrainz.org/ws/2/recording/', [
                        'query' => 'test',
                        'limit' => 1,
                        'fmt' => 'json'
                    ]);
                    if ($response->successful()) {
                        $status = 'connected';
                        $message = 'MusicBrainz API is connected and working.';
                    }
                    break;

                case 'lrclib':
                    $response = Http::withHeaders([
                        'User-Agent' => 'Songcard/1.0',
                    ])->timeout(5)->get('https://lrclib.net/api/search', [
                        'q' => 'test',
                    ]);
                    if ($response->successful()) {
                        $status = 'connected';
                        $message = 'LRCLIB API is connected and working.';
                    }
                    break;

                case 'openai':
                    // Test by listing available models — lightweight and confirms the key works
                    $apiKeyValue = $apiKey->api_key ?: config('services.openai.api_key');
                    if (!$apiKeyValue) {
                        $message = 'OpenAI API key is not configured.';
                        break;
                    }
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $apiKeyValue,
                    ])->timeout(10)->get('https://api.openai.com/v1/models');
                    if ($response->successful()) {
                        $status = 'connected';
                        $message = 'OpenAI API is connected and working.';
                    } else {
                        $message = 'OpenAI API key is invalid or expired.';
                    }
                    break;
                case 'gemini':
                    [$status, $message] = $this->testGeminiConnection($apiKey);
                    break;
            }
        } catch (\Throwable $e) {
            Log::warning('API integration connection test failed.', [
                'service' => $apiKey->service,
                'exception' => $e::class,
            ]);
            $message = 'Connection test failed. Check the service configuration and try again.';
        }

        $apiKey->update([
            'status' => $status,
            'last_tested_at' => now(),
            'last_test_message' => $message,
        ]);
        app(ApiCredentialResolver::class)->invalidate($apiKey->service, $apiKey->client_id);
        app(CardCreationReadinessService::class)->clearCache();
        $this->invalidateTrendingCache($apiKey->service);

        return response()->json([
            'status' => $status,
            'message' => $message,
        ]);
    }

    private function testGeminiConnection(ApiKey $apiKey): array
    {
        $apiKeyValue = $apiKey->api_key ?: config('services.gemini.api_key');
        if (!$apiKeyValue) {
            return ['error', 'Gemini API key is not configured. Add a key from Google AI Studio and save it first.'];
        }

        $model = SystemSetting::get('gemini_model', config('services.gemini.model', 'gemini-helium'));
        $headers = ['x-goog-api-key' => $apiKeyValue];
        try {
            $modelsResponse = Http::withHeaders($headers)
                ->timeout(10)
                ->get('https://generativelanguage.googleapis.com/v1beta/models');
        } catch (ConnectionException $exception) {
            Log::warning('Gemini model-list request could not connect.', [
                'exception' => $exception::class,
            ]);

            return [
                'error',
                'Could not reach the Gemini API while checking the key. Verify outbound HTTPS, DNS, and TLS access from the PHP server, then retry.',
            ];
        }

        if (!$modelsResponse->successful()) {
            $message = match ($modelsResponse->status()) {
                400, 401, 403 => 'Gemini rejected this API key. Verify it was created in Google AI Studio and that its Google project has Generative Language API access enabled.',
                429 => 'Gemini accepted the key but its project quota or rate limit has been reached. Check the quota in Google AI Studio, then retry.',
                default => 'Could not verify the Gemini API key (HTTP ' . $modelsResponse->status() . '). Check the key and project API access, then retry.',
            };

            return ['error', $message];
        }

        $availableModels = collect($modelsResponse->json('models', []))
            ->filter(fn (array $availableModel): bool => in_array(
                'generateContent',
                $availableModel['supportedGenerationMethods'] ?? [],
                true
            ));
        $selectedModel = $availableModels->first(fn (array $availableModel): bool => ($availableModel['baseModelId'] ?? null) === $model
            || basename($availableModel['name'] ?? '') === $model);

        if (!$selectedModel) {
            return [
                'error',
                "Gemini accepted the API key, but model \"{$model}\" is unavailable for content generation. In Admin > System Settings, set Gemini model to an available model such as gemini-helium, then test again.",
            ];
        }

        try {
            $response = Http::withHeaders($headers)
                ->timeout(30)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'contents' => [['parts' => [['text' => 'Reply with OK']]]],
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Gemini generation test could not connect.', [
                'exception' => $exception::class,
            ]);

            return [
                'error',
                'The API key and model are available, but the Gemini generation request could not complete. Check outbound HTTPS, TLS, or proxy settings on the PHP server, then retry.',
            ];
        }

        if ($response->successful()) {
            return ['connected', 'Gemini API key and model are connected and working.'];
        }

        $message = match ($response->status()) {
            400 => 'Gemini accepted the API key, but rejected the test request. Check the selected model in Admin > System Settings.',
            401, 403 => 'Gemini accepted the API key for model listing, but denied generation access. Check project access and model availability in Google AI Studio.',
            404 => "Gemini accepted the API key, but model \"{$model}\" is no longer available. Update Gemini model in Admin > System Settings.",
            429 => 'Gemini API quota or rate limit reached. Check the project quota in Google AI Studio, then retry.',
            502, 503, 504 => 'Gemini accepted the API key and model, but Google returned HTTP ' . $response->status() . ' (temporary service unavailability). Retry later or choose another available Gemini model on the Gemini page.',
            default => 'Gemini generation test failed (HTTP ' . $response->status() . '). Check project access, model settings, and API quota.',
        };

        return ['error', $message];
    }

    private function invalidateTrendingCache(string $service): void
    {
        if ($service === 'lastfm') {
            Cache::forget('trending_chart_global');
        }
    }

    private function apiKeyData(ApiKey $key): array
    {
        return [
            'id' => $key->id,
            'service' => $key->service,
            'has_saved_client_id' => !empty($key->client_id),
            'has_saved_client_secret' => !empty($key->client_secret),
            'has_saved_api_key' => !empty($key->api_key),
            'has_client_id' => !empty($key->client_id) || ($key->service === 'spotify' && !empty(config('services.spotify.client_id'))),
            'has_client_secret' => !empty($key->client_secret) || ($key->service === 'spotify' && !empty(config('services.spotify.client_secret'))),
            'has_api_key' => !empty($key->api_key)
                || ($key->service === 'gemini' && !empty(config('services.gemini.api_key')))
                || ($key->service === 'openai' && !empty(config('services.openai.api_key'))),
            'status' => $key->status,
            'last_tested_at' => $key->last_tested_at,
            'last_test_message' => $key->last_test_message,
            'daily_calls' => $key->daily_calls,
        ];
    }

    private function isOptionalProvider(string $service, array $connectedAiProviders): bool
    {
        return in_array($service, ['lastfm', 'musicbrainz', 'lrclib'], true)
            || (in_array($service, ['gemini', 'openai'], true)
                && count(array_diff($connectedAiProviders, [$service])) > 0);
    }
}
