<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminGeminiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_dedicated_gemini_page_without_exposing_api_key(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ApiKey::create([
            'service' => 'gemini',
            'api_key' => 'private-gemini-secret',
            'status' => 'connected',
        ]);
        SystemSetting::set('gemini_model', 'gemini-helium');

        $this->actingAs($admin)
            ->get(route('admin.gemini.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Gemini')
                ->where('credential.hasSavedApiKey', true)
                ->where('credential.configured', true)
                ->where('credential.status', 'connected')
                ->where('model', 'gemini-helium')
                ->missing('credential.api_key')
            );
    }

    public function test_gemini_is_marked_optional_when_openai_is_connected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ApiKey::create(['service' => 'openai', 'status' => 'connected']);

        $this->actingAs($admin)
            ->get(route('admin.gemini.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Gemini')
                ->where('credential.optional', true)
            );
    }

    public function test_api_connections_directory_includes_gemini_without_exposing_its_key(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ApiKey::create([
            'service' => 'gemini',
            'api_key' => 'private-gemini-secret',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.api-keys.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ApiKeys')
                ->has('apiKeys', 8)
                ->where('apiKeys.6.service', 'gemini')
                ->missing('apiKeys.6.api_key')
            );
    }

    public function test_admin_can_update_gemini_model_and_connection_status_is_reset(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $apiKey = ApiKey::create([
            'service' => 'gemini',
            'api_key' => 'private-gemini-secret',
            'status' => 'connected',
            'last_test_message' => 'Previous test result',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.gemini.update'), ['gemini_model' => 'gemini-4-neon'])
            ->assertRedirect();

        $this->assertSame('gemini-4-neon', SystemSetting::get('gemini_model'));
        $this->assertDatabaseHas('api_keys', [
            'id' => $apiKey->id,
            'status' => 'untested',
            'last_test_message' => null,
        ]);
    }
}
