<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\SystemSetting;
use App\Models\User;
use App\Jobs\QueueWorkerHealthHeartbeat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminApiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_runtime_health_and_queue_metrics(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('systemHealth.checks.application.status', 'healthy')
                ->where('systemHealth.checks.database.status', 'healthy')
                ->where('systemHealth.checks.cache.status', 'healthy')
                ->where('systemHealth.checks.storage.status', 'healthy')
                ->where('systemHealth.checks.queue.status', 'healthy')
                ->where('systemHealth.checks.queue.metrics.failedJobs', 0)
                ->where('systemHealth.checks.scheduler.status', 'degraded')
            );
    }

    public function test_health_heartbeat_command_records_scheduler_and_queues_worker_probes(): void
    {
        Queue::fake();

        Artisan::call('system:health-heartbeat');

        $this->assertDatabaseHas('system_health_heartbeats', [
            'component' => 'scheduler',
        ]);
        Queue::assertPushed(
            QueueWorkerHealthHeartbeat::class,
            fn (QueueWorkerHealthHeartbeat $job) => $job->component === 'default'
                && $job->queue === 'default'
        );
        Queue::assertPushed(
            QueueWorkerHealthHeartbeat::class,
            fn (QueueWorkerHealthHeartbeat $job) => $job->component === 'stem-worker'
                && $job->queue === 'stems'
        );
    }

    public function test_admin_dashboard_flags_failed_queue_jobs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        DB::table('failed_jobs')->insert([
            'uuid' => 'failed-health-check',
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'test failure',
            'failed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('systemHealth.status', 'degraded')
                ->where('systemHealth.checks.queue.status', 'degraded')
                ->where('systemHealth.checks.queue.metrics.failedJobs', 1)
            );
    }

    public function test_admin_can_view_integration_health_and_ai_routing_without_receiving_api_secrets(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ApiKey::create([
            'service' => 'openai',
            'api_key' => 'private-test-key',
            'status' => 'connected',
            'daily_calls' => 12,
        ]);
        SystemSetting::set('ai_primary_provider', 'gemini');
        SystemSetting::set('ai_fallback_provider', 'openai');
        SystemSetting::set('ai_assistant_enabled', 'false');

        $this->actingAs($admin)
            ->get(route('admin.api-keys.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ApiKeys')
                ->where('aiSettings.primary_provider', 'gemini')
                ->where('aiSettings.fallback_provider', 'openai')
                ->where('aiSettings.gemini_model', 'gemini-helium')
                ->where('aiSettings.assistant_enabled', false)
                ->has('apiKeys', 8)
                ->where('apiKeys.1.optional', true)
                ->where('apiKeys.4.optional', true)
                ->where('apiKeys.5.optional', true)
                ->where('apiKeys.6.optional', true)
                ->where('apiKeys.7.optional', false)
                ->missing('apiKeys.0.api_key')
            );
    }

    public function test_admin_can_open_dedicated_connection_pages_without_receiving_api_secrets(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ApiKey::create([
            'service' => 'lastfm',
            'api_key' => 'private-lastfm-key',
            'status' => 'untested',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.api-keys.show', 'lastfm'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ApiIntegration')
                ->where('apiKey.service', 'lastfm')
                ->where('apiKey.has_saved_api_key', true)
                ->missing('apiKey.api_key')
            );

        $this->get(route('admin.api-keys.show', 'itunes'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ApiIntegration')
                ->where('apiKey.service', 'itunes')
                ->where('apiKey.has_saved_api_key', false)
                ->missing('apiKey.api_key')
            );

        $this->get(route('admin.api-keys.show', 'not-a-provider'))->assertNotFound();
    }

    public function test_lastfm_connection_explains_the_pro_requirement_and_remains_optional(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $apiKey = ApiKey::create([
            'service' => 'lastfm',
            'api_key' => 'test-lastfm-key',
        ]);
        Http::fake([
            'ws.audioscrobbler.com/*' => Http::response([
                'error' => 33,
                'message' => 'This method requires a Pro account',
            ]),
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.api-keys.test', $apiKey))
            ->assertOk()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Last.fm requires an active Pro account for chart data. This connection is optional; Deezer provides global charts without a key.');
    }

    public function test_saved_api_key_remains_identifiable_after_page_reload_without_exposing_secret(): void
    {
        config()->set('services.gemini.api_key', null);
        $admin = User::factory()->create(['role' => 'admin']);
        $apiKey = ApiKey::create(['service' => 'gemini']);

        $this->actingAs($admin)
            ->put(route('admin.api-keys.update', $apiKey), ['api_key' => 'private-gemini-key'])
            ->assertRedirect();

        $this->assertSame('private-gemini-key', $apiKey->fresh()->api_key);

        $this->get(route('admin.gemini.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Gemini')
                ->where('credential.configured', true)
                ->where('credential.hasSavedApiKey', true)
                ->missing('credential.api_key')
            );
    }
}
