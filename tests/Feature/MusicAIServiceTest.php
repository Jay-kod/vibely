<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\AiActivityLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\MusicAIService;
use App\Services\SpotifyAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MusicAIServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_ai_limit_is_enforced_with_atomic_cache_increments(): void
    {
        $user = User::factory()->create();
        SystemSetting::set('ai_primary_provider', 'gemini');
        SystemSetting::set('ai_fallback_provider', 'openai');
        SystemSetting::set('ai_assistant_enabled', 'true');
        SystemSetting::set('ai_daily_request_limit', '1');
        ApiKey::create([
            'service' => 'gemini',
            'api_key' => 'test-gemini-key',
            'status' => 'untested',
        ]);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'First response']]]],
                ],
            ], 200),
        ]);

        $ai = app(MusicAIService::class);
        $first = $ai->generate('First prompt', 'assistant', null, $user->id);
        $second = $ai->generate('Second prompt', 'assistant', null, $user->id);

        $this->assertSame('First response', $first['text']);
        $this->assertStringContainsString('daily AI request limit', $second['error']);
        Http::assertSentCount(1);
    }

    public function test_ai_provider_connection_failure_uses_the_fallback_provider(): void
    {
        $user = User::factory()->create();
        SystemSetting::set('ai_primary_provider', 'gemini');
        SystemSetting::set('ai_fallback_provider', 'openai');
        SystemSetting::set('ai_assistant_enabled', 'true');
        ApiKey::create([
            'service' => 'gemini',
            'api_key' => 'test-gemini-key',
            'status' => 'untested',
        ]);
        ApiKey::create([
            'service' => 'openai',
            'api_key' => 'test-openai-key',
            'status' => 'untested',
        ]);
        Http::fake([
            'generativelanguage.googleapis.com/*' => function () {
                throw new ConnectionException('Gemini timed out.');
            },
            'api.openai.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Fallback response']],
                ],
            ], 200),
        ]);

        $result = app(MusicAIService::class)->generate(
            'Test prompt',
            'assistant',
            null,
            $user->id
        );

        $this->assertSame('openai', $result['provider']);
        $this->assertSame('Fallback response', $result['text']);
    }

    public function test_gemini_is_used_as_the_primary_provider(): void
    {
        $user = User::factory()->create();
        SystemSetting::set('ai_primary_provider', 'gemini');
        SystemSetting::set('ai_fallback_provider', 'openai');
        SystemSetting::set('gemini_model', 'gemini-test');
        SystemSetting::set('ai_assistant_enabled', 'true');

        ApiKey::create([
            'service' => 'gemini',
            'api_key' => 'test-gemini-key',
            'status' => 'untested',
        ]);

        ApiKey::create([
            'service' => 'openai',
            'api_key' => 'test-openai-key',
            'status' => 'untested',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'Gemini response']]]],
                ],
            ], 200),
            'api.openai.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'OpenAI response']],
                ],
            ], 200),
        ]);

        $result = app(MusicAIService::class)->generate(
            'Test prompt',
            'assistant',
            null,
            $user->id
        );

        $this->assertSame('gemini', $result['provider']);
        $this->assertSame('Gemini response', $result['text']);
        Http::assertSent(fn ($request) => str_contains(
            $request->url(),
            'generativelanguage.googleapis.com'
        ));
        Http::assertNotSent(fn ($request) => str_contains(
            $request->url(),
            'api.openai.com'
        ));
        $this->assertDatabaseHas('ai_activity_logs', [
            'user_id' => $user->id,
            'provider' => 'gemini',
            'feature' => 'assistant',
            'status' => 'success',
        ]);
    }

    public function test_openai_is_used_when_gemini_fails(): void
    {
        $user = User::factory()->create();
        SystemSetting::set('ai_primary_provider', 'gemini');
        SystemSetting::set('ai_fallback_provider', 'openai');
        SystemSetting::set('gemini_model', 'gemini-test');
        SystemSetting::set('openai_model', 'gpt-test');
        SystemSetting::set('ai_assistant_enabled', 'true');

        ApiKey::create([
            'service' => 'gemini',
            'api_key' => 'test-gemini-key',
            'status' => 'untested',
        ]);
        ApiKey::create([
            'service' => 'openai',
            'api_key' => 'test-openai-key',
            'status' => 'untested',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['code' => 503, 'message' => 'Unavailable'],
            ], 503),
            'api.openai.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'OpenAI fallback response']],
                ],
            ], 200),
        ]);

        $result = app(MusicAIService::class)->generate(
            'Test prompt',
            'assistant',
            null,
            $user->id
        );

        $this->assertSame('openai', $result['provider']);
        $this->assertSame('OpenAI fallback response', $result['text']);
        Http::assertSent(fn ($request) => str_contains(
            $request->url(),
            'generativelanguage.googleapis.com'
        ));
        Http::assertSent(fn ($request) => str_contains(
            $request->url(),
            'api.openai.com'
        ));
        $this->assertDatabaseHas('ai_activity_logs', [
            'user_id' => $user->id,
            'provider' => 'gemini',
            'status' => 'failed',
        ]);
        $this->assertDatabaseHas('ai_activity_logs', [
            'user_id' => $user->id,
            'provider' => 'openai',
            'status' => 'fallback',
        ]);
    }

    public function test_no_provider_logs_complete_failure(): void
    {
        $user = User::factory()->create();
        SystemSetting::set('ai_primary_provider', 'gemini');
        SystemSetting::set('ai_fallback_provider', 'openai');
        SystemSetting::set('gemini_model', 'gemini-test');
        SystemSetting::set('openai_model', 'gpt-test');
        SystemSetting::set('ai_assistant_enabled', 'true');

        ApiKey::create([
            'service' => 'gemini',
            'api_key' => 'test-gemini-key',
            'status' => 'untested',
        ]);
        ApiKey::create([
            'service' => 'openai',
            'api_key' => 'test-openai-key',
            'status' => 'untested',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([], 503),
            'api.openai.com/*' => Http::response([], 500),
        ]);

        $result = app(MusicAIService::class)->generate(
            'Test prompt',
            'assistant',
            null,
            $user->id
        );

        $this->assertNull($result['provider']);
        $this->assertStringContainsString('No AI provider', $result['error']);
        $this->assertSame(
            2,
            AiActivityLog::where('user_id', $user->id)
                ->where('status', 'failed')
                ->count()
        );
    }

    public function test_gemini_environment_key_is_supported_as_fallback(): void
    {
        config()->set('services.gemini.api_key', 'environment-gemini-key');
        config()->set('services.gemini.model', 'gemini-env-test');

        $user = User::factory()->create();
        SystemSetting::set('ai_primary_provider', 'gemini');
        SystemSetting::set('ai_fallback_provider', 'openai');
        SystemSetting::set('ai_assistant_enabled', 'true');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'Environment Gemini response']]]],
                ],
            ], 200),
        ]);

        $result = app(MusicAIService::class)->generate(
            'Test prompt',
            'assistant',
            null,
            $user->id
        );

        $this->assertSame('gemini', $result['provider']);
        $this->assertSame('Environment Gemini response', $result['text']);
        Http::assertSent(fn ($request) => $request->hasHeader(
            'x-goog-api-key',
            'environment-gemini-key'
        ) && !str_contains($request->url(), 'environment-gemini-key'));
    }

    public function test_spotify_oauth_diagnostics_are_safe_and_complete(): void
    {
        config()->set('services.spotify.redirect_uri', 'https://example.test/user/spotify/callback');

        $spotify = app(SpotifyAccountService::class);

        $this->assertSame(
            'https://example.test/user/spotify/callback',
            $spotify->redirectUri()
        );
        $this->assertContains('playlist-modify-public', $spotify->scopes());
        $this->assertContains('playlist-modify-private', $spotify->scopes());
    }

    public function test_spotify_429_error_is_classified_with_retry_after(): void
    {
        $response = new \Illuminate\Http\Client\Response(
            new \GuzzleHttp\Psr7\Response(
                429,
                ['Retry-After' => '30'],
                json_encode(['error' => ['status' => 429, 'message' => 'Rate limited']])
            )
        );

        $error = app(SpotifyAccountService::class)->responseError($response);

        $this->assertSame('rate_limited', $error['type']);
        $this->assertSame(30, $error['retry_after']);
        $this->assertStringContainsString('30 seconds', $error['message']);
    }

    public function test_spotify_401_error_is_classified_as_expired_authorization(): void
    {
        $response = new \Illuminate\Http\Client\Response(
            new \GuzzleHttp\Psr7\Response(401, [], '{"error":{"status":401,"message":"Expired"}}')
        );

        $error = app(SpotifyAccountService::class)->responseError($response);

        $this->assertSame('authorization_expired', $error['type']);
        $this->assertStringContainsString('Reconnect', $error['message']);
    }

    public function test_disabled_feature_is_not_sent_to_any_provider(): void
    {
        $user = User::factory()->create();
        SystemSetting::set('ai_assistant_enabled', 'false');

        ApiKey::create([
            'service' => 'gemini',
            'api_key' => 'test-gemini-key',
            'status' => 'untested',
        ]);

        Http::fake();

        $result = app(MusicAIService::class)->generate(
            'Test prompt',
            'assistant',
            null,
            $user->id
        );

        $this->assertNull($result['provider']);
        $this->assertStringContainsString('disabled', $result['error']);
        Http::assertNothingSent();
    }
}
