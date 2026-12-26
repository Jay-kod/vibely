<?php

namespace Tests\Feature;

use App\Jobs\ProcessAIRequest;
use App\Jobs\ProcessSpotifyRequest;
use App\Jobs\QueueWorkerHealthHeartbeat;
use App\Models\AiRequest;
use App\Models\ApiKey;
use App\Models\SpotifyConnection;
use App\Models\SpotifyRequest;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\MusicAIService;
use App\Services\SpotifyAccountService;
use Illuminate\Contracts\Queue\Job as QueueJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class PhaseBQueueResilienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_heartbeat_jobs_are_deduplicated_per_component(): void
    {
        config(['queue.default' => 'database']);

        QueueWorkerHealthHeartbeat::dispatch('stems')->onQueue('stems');
        QueueWorkerHealthHeartbeat::dispatch('stems')->onQueue('stems');
        QueueWorkerHealthHeartbeat::dispatch('default')->onQueue('default');
        QueueWorkerHealthHeartbeat::dispatch('default')->onQueue('default');

        $this->assertSame(1, DB::table('jobs')->where('queue', 'stems')->count());
        $this->assertSame(1, DB::table('jobs')->where('queue', 'default')->count());
    }

    public function test_failed_ai_provider_calls_refund_daily_user_quota(): void
    {
        $user = User::factory()->create();
        SystemSetting::set('ai_primary_provider', 'gemini');
        SystemSetting::set('ai_fallback_provider', 'openai');
        SystemSetting::set('ai_assistant_enabled', 'true');
        SystemSetting::set('ai_daily_request_limit', '1');

        ApiKey::create([
            'service' => 'gemini',
            'api_key' => 'test-gemini-key',
            'status' => 'connected',
        ]);

        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->push(['error' => ['code' => 503]], 503)
            ->push([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'Recovered response']]]],
                ],
            ], 200);

        $ai = app(MusicAIService::class);

        $failed = $ai->generate('First attempt', 'assistant', null, $user->id);
        $this->assertNotEmpty($failed['error']);
        $this->assertTrue($failed['retryable']);

        // Because the outage refunded the reserved slot, the user can still succeed once.
        $succeeded = $ai->generate('Second attempt', 'assistant', null, $user->id);
        $this->assertSame('Recovered response', $succeeded['text']);

        // Now the quota of 1 is genuinely consumed.
        $limited = $ai->generate('Third attempt', 'assistant', null, $user->id);
        $this->assertStringContainsString('daily AI request limit', $limited['error']);
        $this->assertFalse($limited['retryable']);

        // Disabled feature is also non-retryable.
        SystemSetting::set('ai_assistant_enabled', 'false');
        $disabled = $ai->generate('Disabled attempt', 'assistant', null, $user->id);
        $this->assertFalse($disabled['retryable']);
    }

    public function test_process_ai_request_releases_on_transient_failure_and_fails_on_permanent_error(): void
    {
        $user = User::factory()->create();
        SystemSetting::set('ai_primary_provider', 'gemini');
        SystemSetting::set('ai_assistant_enabled', 'true');
        ApiKey::create([
            'service' => 'gemini',
            'api_key' => 'test-gemini-key',
            'status' => 'connected',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['code' => 503]], 503),
        ]);

        $transientId = (string) Str::uuid();
        AiRequest::create([
            'id' => $transientId,
            'user_id' => $user->id,
            'feature' => 'assistant',
            'status' => 'queued',
        ]);

        $mockJob = Mockery::mock(QueueJob::class);
        $mockJob->shouldReceive('attempts')->andReturn(1);
        $mockJob->shouldReceive('release')->once()->with(5);

        $job = new ProcessAIRequest($transientId, 'Hello', 'assistant', null, $user->id);
        $job->setJob($mockJob);
        $job->handle(app(MusicAIService::class));

        $this->assertSame('queued', AiRequest::findOrFail($transientId)->status);

        // Permanent error (disabled feature) must NOT call release().
        SystemSetting::set('ai_assistant_enabled', 'false');
        $permanentId = (string) Str::uuid();
        AiRequest::create([
            'id' => $permanentId,
            'user_id' => $user->id,
            'feature' => 'assistant',
            'status' => 'queued',
        ]);

        $permanentMock = Mockery::mock(QueueJob::class);
        $permanentMock->shouldReceive('attempts')->andReturn(1);
        $permanentMock->shouldNotReceive('release');

        $permanentJob = new ProcessAIRequest($permanentId, 'Hello', 'assistant', null, $user->id);
        $permanentJob->setJob($permanentMock);
        $permanentJob->handle(app(MusicAIService::class));

        $this->assertSame('failed', AiRequest::findOrFail($permanentId)->status);
    }

    public function test_process_spotify_request_retries_429_respecting_retry_after_and_fails_401(): void
    {
        $user = User::factory()->create();
        SpotifyConnection::create([
            'user_id' => $user->id,
            'spotify_user_id' => 'sp_retry_user',
            'access_token' => 'valid-token',
            'refresh_token' => 'valid-refresh',
            'expires_at' => now()->addHour(),
        ]);

        Http::fakeSequence('api.spotify.com/v1/playlists/pl_retry/items')
            ->push(['error' => ['message' => 'Rate limited']], 429, ['Retry-After' => '12'])
            ->push(['error' => ['message' => 'Unauthorized']], 401);

        $rateLimitId = (string) Str::uuid();
        SpotifyRequest::create([
            'id' => $rateLimitId,
            'user_id' => $user->id,
            'operation' => 'playlist.tracks.add',
            'spotify_resource_id' => 'pl_retry',
            'payload' => ['uris' => ['spotify:track:1']],
            'status' => 'queued',
        ]);

        $retryJobMock = Mockery::mock(QueueJob::class);
        $retryJobMock->shouldReceive('attempts')->andReturn(1);
        $retryJobMock->shouldReceive('release')->once()->with(12);

        $retryJob = new ProcessSpotifyRequest($rateLimitId);
        $retryJob->setJob($retryJobMock);
        $retryJob->handle(app(SpotifyAccountService::class));

        $this->assertSame('queued', SpotifyRequest::findOrFail($rateLimitId)->status);

        $authFailId = (string) Str::uuid();
        SpotifyRequest::create([
            'id' => $authFailId,
            'user_id' => $user->id,
            'operation' => 'playlist.tracks.add',
            'spotify_resource_id' => 'pl_retry',
            'payload' => ['uris' => ['spotify:track:1']],
            'status' => 'queued',
        ]);

        $authMock = Mockery::mock(QueueJob::class);
        $authMock->shouldReceive('attempts')->andReturn(1);
        $authMock->shouldNotReceive('release');

        $authJob = new ProcessSpotifyRequest($authFailId);
        $authJob->setJob($authMock);
        $authJob->handle(app(SpotifyAccountService::class));

        $this->assertSame('failed', SpotifyRequest::findOrFail($authFailId)->status);
    }

    public function test_process_spotify_request_chunks_bulk_track_removals(): void
    {
        $user = User::factory()->create();
        SpotifyConnection::create([
            'user_id' => $user->id,
            'spotify_user_id' => 'sp_chunk_user',
            'access_token' => 'valid-token',
            'refresh_token' => 'valid-refresh',
            'expires_at' => now()->addHour(),
        ]);

        Http::fake([
            'api.spotify.com/v1/playlists/pl_chunk/items' => Http::response(['snapshot_id' => 'snap_1'], 200),
        ]);

        $tracks = [];
        for ($i = 0; $i < 150; $i++) {
            $tracks[] = ['uri' => "spotify:track:{$i}"];
        }

        $requestId = (string) Str::uuid();
        SpotifyRequest::create([
            'id' => $requestId,
            'user_id' => $user->id,
            'operation' => 'playlist.tracks.remove',
            'spotify_resource_id' => 'pl_chunk',
            'payload' => ['tracks' => $tracks],
            'status' => 'queued',
        ]);

        (new ProcessSpotifyRequest($requestId))->handle(app(SpotifyAccountService::class));

        $this->assertSame('completed', SpotifyRequest::findOrFail($requestId)->status);
        Http::assertSentCount(2);
    }
}
