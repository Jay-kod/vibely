<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\AiActivityLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class MusicAIService
{
    private bool $lastCallWasTransient = false;

    public function generate(string $prompt, string $feature = 'assistant', ?int $workspaceId = null, ?int $userId = null): array
    {
        $featureSettings = [
            'assistant' => 'ai_assistant_enabled',
            'playlist_proposal' => 'ai_playlist_proposals_enabled',
            'mood_genre_playlist' => 'ai_playlist_proposals_enabled',
            'songcard_caption' => 'ai_songcard_enabled',
        ];
        $settingKey = $featureSettings[$feature] ?? 'ai_assistant_enabled';
        if (SystemSetting::get($settingKey, 'true') !== 'true') {
            return [
                'provider' => null,
                'model' => null,
                'text' => null,
                'error' => 'This AI feature is disabled by the system administrator.',
                'retryable' => false,
            ];
        }

        $cacheKey = null;
        $reservedQuota = false;

        if ($userId) {
            $limit = (int) SystemSetting::get('ai_daily_request_limit', '50');
            $cacheKey = 'ai_requests_' . $userId . '_' . now()->format('Y-m-d');
            $expiresAt = now()->endOfDay();
            $current = Cache::add($cacheKey, 1, $expiresAt)
                ? 1
                : Cache::increment($cacheKey);

            if ($current > $limit) {
                Cache::decrement($cacheKey);

                return [
                    'provider' => null,
                    'model' => null,
                    'text' => null,
                    'error' => 'Your daily AI request limit has been reached.',
                    'retryable' => false,
                ];
            }

            $reservedQuota = true;
        }

        $primary = SystemSetting::get('ai_primary_provider', 'gemini');
        $fallback = SystemSetting::get('ai_fallback_provider', 'openai');

        $providers = array_values(array_unique([$primary, $fallback]));
        $hadTransientFailure = false;

        foreach ($providers as $provider) {
            $result = $provider === 'gemini'
                ? $this->callGemini($prompt)
                : $this->callOpenAI($prompt);

            if ($result !== null) {
                $status = $provider === $primary ? 'success' : 'fallback';
                $this->log($provider, $feature, $result['model'], $status, $workspaceId, $userId);
                return $result + ['provider' => $provider];
            }

            $hadTransientFailure = $hadTransientFailure || $this->lastCallWasTransient;
            $this->log($provider, $feature, null, 'failed', $workspaceId, $userId);
        }

        if ($reservedQuota && $cacheKey) {
            Cache::decrement($cacheKey);
        }

        return [
            'provider' => null,
            'model' => null,
            'text' => null,
            'error' => 'No AI provider is currently available. Configure Gemini or OpenAI in API Key Manager.',
            'retryable' => $hadTransientFailure,
        ];
    }

    private function callGemini(string $prompt): ?array
    {
        $this->lastCallWasTransient = false;
        $apiKey = app(ApiCredentialResolver::class)->resolve('gemini')['api_key'];
        $model = SystemSetting::get('gemini_model', config('services.gemini.model', 'gemini-helium'));

        if (!$apiKey) {
            return null;
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $apiKey])->timeout(30)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
                [
                    'contents' => [
                        ['parts' => [['text' => $prompt]]],
                    ],
                ]
            );
        } catch (ConnectionException $exception) {
            $this->lastCallWasTransient = true;
            Log::warning('Gemini AI request could not connect.', [
                'exception' => $exception::class,
            ]);
            return null;
        }

        if ($response->successful()) {
            return [
                'model' => $model,
                'text' => $response->json('candidates.0.content.parts.0.text'),
            ];
        }

        $this->lastCallWasTransient = $response->status() === 429 || $response->status() >= 500;
        Log::warning('Gemini AI request failed', [
            'status' => $response->status(),
            'code' => $response->json('error.code'),
        ]);

        return null;
    }

    private function callOpenAI(string $prompt): ?array
    {
        $this->lastCallWasTransient = false;
        $apiKey = app(ApiCredentialResolver::class)->resolve('openai')['api_key'];
        $model = SystemSetting::get('openai_model', config('services.openai.model', 'gpt-4o-mini'));

        if (!$apiKey) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(30)->post('https://api.openai.com/v1/chat/completions', [
                'model' => $model,
                'max_tokens' => 700,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);
        } catch (ConnectionException $exception) {
            $this->lastCallWasTransient = true;
            Log::warning('OpenAI fallback request could not connect.', [
                'exception' => $exception::class,
            ]);
            return null;
        }

        if ($response->successful()) {
            return [
                'model' => $model,
                'text' => $response->json('choices.0.message.content'),
            ];
        }

        $this->lastCallWasTransient = $response->status() === 429 || $response->status() >= 500;
        Log::warning('OpenAI fallback request failed', [
            'status' => $response->status(),
        ]);

        return null;
    }

    private function log(string $provider, string $feature, ?string $model, string $status, ?int $workspaceId, ?int $userId): void
    {
        if (!$userId) {
            return;
        }

        \App\Models\AiActivityLog::create([
            'user_id' => $userId,
            'workspace_id' => $workspaceId,
            'provider' => $provider,
            'model' => $model,
            'feature' => $feature,
            'status' => $status,
        ]);
    }
}
