<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get(route('user.password.request'));

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('user.password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('user.password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->get(route('user.password.reset', [
                'token' => $notification->token,
                'email' => $user->email,
            ]));

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('user.password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post(route('user.password.store'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('user.login'));

            return true;
        });
    }

    public function test_admin_password_reset_stays_under_the_admin_url_prefix(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);

        $this->post(route('admin.password.email'), ['email' => $admin->email])
            ->assertRedirect();

        Notification::assertSentTo($admin, ResetPassword::class, function ($notification) use ($admin) {
            $resetPath = parse_url($notification->toMail($admin)->actionUrl, PHP_URL_PATH);
            $this->assertTrue(Str::startsWith($resetPath, '/admin/reset-password/'));

            $this->get(route('admin.password.reset', [
                'token' => $notification->token,
                'email' => $admin->email,
            ]))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Auth/ResetPassword')
                    ->where('area', 'admin')
                );

            return true;
        });
    }
}
