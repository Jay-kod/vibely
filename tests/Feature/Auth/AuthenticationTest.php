<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get(route('user.login'));

        $response->assertStatus(200);
    }

    public function test_legacy_user_pages_redirect_into_the_user_url_prefix(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->get('/login')
            ->assertRedirect(route('user.login'));
        $this->get('/register')
            ->assertRedirect(route('user.register'));
        $this->get('/forgot-password')
            ->assertRedirect(route('user.password.request'));
        $this->get('/verify-email')
            ->assertRedirect(route('user.verification.notice'));
        $this->get('/confirm-password')
            ->assertRedirect(route('user.password.confirm'));
        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('user.dashboard'));
        $this->actingAs($user)
            ->get('/profile')
            ->assertRedirect(route('user.profile.edit'));
    }

    public function test_guests_visiting_admin_dashboard_are_sent_to_admin_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_regular_users_cannot_view_the_admin_login_page(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('admin.login'))
            ->assertRedirect(route('user.dashboard'));
    }

    public function test_regular_users_cannot_access_admin_dashboard_or_user_details(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $targetUser = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('admin.users.show', $targetUser))
            ->assertForbidden();
    }

    public function test_admins_are_redirected_to_admin_dashboard_from_user_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('user.dashboard'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)
            ->get(route('user.notifications.index'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admins_can_view_user_details_from_the_admin_console(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $targetUser = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $targetUser))
            ->assertOk();
    }

    public function test_guests_can_view_the_admin_login_page(): void
    {
        $this->get(route('admin.login'))
            ->assertOk();
    }

    public function test_admins_visiting_the_admin_login_page_are_sent_to_the_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post(route('user.login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('user.dashboard'));
    }

    public function test_admin_login_does_not_follow_a_user_intended_url(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->get(route('user.dashboard'))
            ->assertRedirect(route('user.login'));

        $this->post(route('admin.login'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_user_login_does_not_follow_an_admin_intended_url(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        $this->post(route('user.login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('user.dashboard'));
    }

    public function test_admin_accounts_cannot_authenticate_using_the_user_login_screen(): void
    {
        foreach (['admin', 'super_admin'] as $role) {
            $admin = User::factory()->create(['role' => $role]);

            $this->post(route('user.login'), [
                'email' => $admin->email,
                'password' => 'password',
            ])->assertSessionHasErrors('email');

            $this->assertGuest();
        }
    }

    public function test_user_accounts_cannot_authenticate_using_the_admin_login_screen(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->post(route('admin.login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post(route('user.login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('user.logout'));

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
