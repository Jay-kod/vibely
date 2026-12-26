<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\EmailVerificationOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminUserVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_user_email_verification_status_in_list_and_detail(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $verifiedUser = User::factory()->create(['role' => 'user']);
        $unverifiedUser = User::factory()->unverified()->create(['role' => 'user']);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => $verifiedUser->email]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users')
                ->where('users.data.0.email_verified', true)
            );

        $this->get(route('admin.users.index', ['search' => $unverifiedUser->email]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users')
                ->where('users.data.0.email_verified', false)
            );

        $this->get(route('admin.users.show', $unverifiedUser))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/UserDetail')
                ->where('user.email_verified', false)
            );
    }

    public function test_admin_can_unverify_a_user_and_the_user_can_request_a_fresh_code(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $user->forceFill([
            'email_verification_code_hash' => hash_hmac('sha256', '004291', (string) config('app.key')),
            'email_verification_code_expires_at' => now()->addMinutes(10),
            'email_verification_code_sent_at' => now()->subSeconds(30),
            'email_verification_code_attempts' => 3,
        ])->save();

        $this->actingAs($admin)
            ->put(route('admin.users.unverify-email', $user))
            ->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->email_verification_code_hash);
        $this->assertNull($user->email_verification_code_expires_at);
        $this->assertNull($user->email_verification_code_sent_at);
        $this->assertSame(0, $user->email_verification_code_attempts);

        $this->actingAs($user)
            ->post(route('user.verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status', 'verification-code-sent');

        Notification::assertSentTo($user, EmailVerificationOtp::class);
    }

    public function test_admin_cannot_unverify_another_admin_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->put(route('admin.users.unverify-email', $otherAdmin))
            ->assertForbidden();

        $this->assertNotNull($otherAdmin->fresh()->email_verified_at);
    }
}
