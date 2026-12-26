<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhaseCSecurityGuardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_added_to_web_responses(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_maintenance_mode_blocks_users_and_guests_while_allowing_admins_and_webhooks(): void
    {
        SystemSetting::set('maintenance_mode', 'true');

        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

        // Guest blocked on public page, but admin login remains reachable.
        $this->get('/')
            ->assertStatus(503)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 503)
            );
        $this->get(route('admin.login'))->assertOk();

        // Regular user blocked on web & JSON routes.
        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertStatus(503)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 503)
            );

        $this->actingAs($user)
            ->getJson(route('user.search.query', ['q' => 'test']))
            ->assertStatus(503)
            ->assertJson(['code' => 'maintenance_mode']);

        // Admin dashboard and public pages stay accessible to authenticated admins.
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get('/')->assertOk();

        // Stripe webhook endpoint bypasses maintenance mode (fails signature check with 400, not 503).
        config(['services.stripe.webhook_secret' => 'whsec_maint_test']);
        $this->postJson(route('webhooks.stripe'), ['id' => 'evt_1'])
            ->assertStatus(400);

        // Turning maintenance mode off restores normal access.
        SystemSetting::set('maintenance_mode', 'false');
        $this->actingAs($user)->get(route('user.dashboard'))->assertOk();
    }

    public function test_contact_form_is_rate_limited(): void
    {
        Notification::fake();

        $payload = [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'subject' => 'Question',
            'message' => 'Hello Vibely team.',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('contact.store'), $payload)->assertRedirect();
        }

        $this->post(route('contact.store'), $payload)->assertStatus(429);
    }

    public function test_search_log_validates_fields_allows_integer_external_id_and_sanitizes_album_art(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('user.search.log'), [
                'query' => 'midnight city',
                'song' => 'Midnight City',
                'artist' => 'M83',
                'source' => 'itunes',
                'external_id' => 1440812345,
                'album' => 'Hurry Up, We\'re Dreaming',
                'album_art' => 'javascript:alert(1)',
                'duration_ms' => 244000,
                'release_year' => 2011,
                'results_count' => 5,
            ])
            ->assertOk()
            ->assertJson(['logged' => true]);

        $this->assertDatabaseHas('search_logs', [
            'user_id' => $user->id,
            'source' => 'itunes',
            'external_id' => '1440812345',
            'album_art' => null,
        ]);

        // Data URI album art is also stripped.
        $this->actingAs($user)
            ->postJson(route('user.search.log'), [
                'query' => 'track',
                'source' => 'deezer',
                'external_id' => 987654,
                'album_art' => 'data:image/png;base64,abc',
            ])
            ->assertOk();

        $this->assertDatabaseHas('search_logs', [
            'user_id' => $user->id,
            'source' => 'deezer',
            'external_id' => '987654',
            'album_art' => null,
        ]);

        // Invalid source and oversized query rejected.
        $this->actingAs($user)
            ->postJson(route('user.search.log'), [
                'query' => str_repeat('a', 300),
                'source' => 'unknown_provider',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['query', 'source']);
    }
}
