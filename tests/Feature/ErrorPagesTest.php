<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_page_renders_the_branded_not_found_page(): void
    {
        $this->get('/page-that-does-not-exist')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 404)
            );
    }

    public function test_forbidden_page_renders_for_users_without_admin_access(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('admin.profile.edit'))
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 403)
            );
    }

    public function test_expired_session_renders_the_branded_error_page(): void
    {
        Route::middleware('web')->get('/_test/errors/419', fn () => abort(419));

        $this->get('/_test/errors/419')
            ->assertStatus(419)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 419)
            );
    }

    public function test_rate_limit_renders_the_branded_error_page(): void
    {
        Route::middleware('web')->get('/_test/errors/429', fn () => abort(429));

        $this->get('/_test/errors/429')
            ->assertStatus(429)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 429)
            );
    }
}
