<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_operations_page_shows_system_readiness_and_safe_integration_metadata(): void
    {
        $this->fakePublicProviders();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.operations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Operations')
                ->has('systemHealth.checks.database')
                ->where('systemHealth.summary.total', 10)
                ->where('systemHealth.summary.percentage', 70)
                ->where('systemHealth.checks.public_itunes.status', 'healthy')
                ->where('systemHealth.checks.public_musicbrainz.optional', true)
                ->where('systemHealth.checks.public_lrclib.optional', true)
                ->has('systemHealth.checks.defaultWorker.impact')
                ->has('readiness', 4)
                ->has('integrations', 8)
                ->where('integrations.0.service', 'spotify')
                ->where('integrations.1.backendChecked', true)
                ->where('integrations.1.status', 'connected')
                ->where('integrations.6.optional', false)
                ->where('integrations.7.optional', false)
                ->where('integrations.4.optional', true)
                ->where('integrations.5.optional', true)
                ->has('integrations.0.testUrl')
                ->has('integrations.0.settingsUrl')
                ->missing('integrations.0.client_secret')
                ->missing('integrations.0.api_key')
            );
    }

    public function test_operations_connection_tests_persist_specific_provider_results(): void
    {
        Http::fake([
            'itunes.apple.com/*' => Http::response(['results' => []]),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $apiKey = ApiKey::create(['service' => 'itunes']);

        $this->actingAs($admin)
            ->postJson(route('admin.api-keys.test', $apiKey))
            ->assertOk()
            ->assertJsonPath('status', 'connected')
            ->assertJsonPath('message', 'iTunes API is connected and working.');

        $this->assertDatabaseHas('api_keys', [
            'id' => $apiKey->id,
            'status' => 'connected',
            'last_test_message' => 'iTunes API is connected and working.',
        ]);
    }

    public function test_one_connected_ai_provider_makes_the_other_optional_and_keeps_ai_ready(): void
    {
        $this->fakePublicProviders();
        $admin = User::factory()->create(['role' => 'admin']);
        ApiKey::create(['service' => 'gemini', 'status' => 'connected']);

        $this->actingAs($admin)
            ->get(route('admin.operations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('integrations.6.optional', false)
                ->where('integrations.7.optional', true)
                ->where('systemHealth.summary.total', 10)
                ->where('readiness.2.name', 'AI tools')
                ->where('readiness.2.status', 'healthy')
            );
    }

    public function test_failed_optional_provider_does_not_reduce_health_percentage(): void
    {
        $this->fakePublicProviders('musicbrainz');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.operations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('systemHealth.summary.total', 10)
                ->where('systemHealth.summary.percentage', 70)
                ->where('systemHealth.summary.unavailable', 0)
                ->where('systemHealth.checks.public_musicbrainz.status', 'unavailable')
                ->where('systemHealth.checks.public_musicbrainz.optional', true)
                ->where('integrations.4.status', 'error')
                ->where('integrations.4.optional', true)
            );
    }

    public function test_operations_page_reports_missing_heartbeat_table_with_a_fix_instead_of_crashing(): void
    {
        $this->fakePublicProviders();
        Schema::dropIfExists('system_health_heartbeats');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.operations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('systemHealth.status', 'unavailable')
                ->where('systemHealth.checks.defaultWorker.status', 'unavailable')
                ->where('systemHealth.checks.defaultWorker.diagnostic', 'Illuminate\\Database\\QueryException')
                ->where('systemHealth.checks.defaultWorker.fix', 'Run php artisan migrate, then start the scheduler and the matching queue worker.')
            );
    }

    public function test_public_provider_failures_reduce_backend_health_percentage(): void
    {
        $this->fakePublicProviders('deezer');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.operations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('systemHealth.status', 'unavailable')
                ->where('systemHealth.summary.total', 10)
                ->where('systemHealth.summary.unavailable', 1)
                ->where('systemHealth.summary.percentage', 60)
                ->where('systemHealth.checks.public_deezer.status', 'unavailable')
                ->where('integrations.3.backendChecked', true)
                ->where('integrations.3.status', 'error')
            );

        Http::assertSentCount(4);
    }

    private function fakePublicProviders(?string $failingService = null): void
    {
        Cache::flush();
        $response = fn (string $service) => Http::response(
            match ($service) {
                'itunes' => ['results' => []],
                'deezer' => ['data' => []],
                'musicbrainz' => ['recordings' => []],
                'lrclib' => [],
            },
            $failingService === $service ? 503 : 200
        );

        Http::fake([
            'itunes.apple.com/*' => $response('itunes'),
            'api.deezer.com/*' => $response('deezer'),
            'musicbrainz.org/*' => $response('musicbrainz'),
            'lrclib.net/*' => $response('lrclib'),
        ]);
    }
}
