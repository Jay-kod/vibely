<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get(route('user.profile.edit'));

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();
        $user->forceFill([
            'email_verification_code_hash' => hash_hmac('sha256', '004291', (string) config('app.key')),
            'email_verification_code_expires_at' => now()->addMinutes(10),
            'email_verification_code_sent_at' => now()->subSeconds(30),
            'email_verification_code_attempts' => 2,
        ])->save();

        $response = $this
            ->actingAs($user)
            ->patch(route('user.profile.update'), [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('user.profile.edit'));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->email_verification_code_hash);
        $this->assertNull($user->email_verification_code_expires_at);
        $this->assertNull($user->email_verification_code_sent_at);
        $this->assertSame(0, $user->email_verification_code_attempts);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('user.profile.update'), [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('user.profile.edit'));

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_deactivate_their_account_without_losing_account_data(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->put(route('user.profile.deactivate'), [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('user.login'))
            ->assertSessionHas('status', 'Your account has been deactivated. Your account details and content remain stored while it is suspended.');

        $this->assertGuest();
        $this->assertNotNull($user->fresh());
        $this->assertTrue($user->fresh()->is_suspended);

        $this->actingAs($user->fresh())
            ->get(route('user.dashboard'))
            ->assertRedirect(route('user.login'))
            ->assertSessionHasErrors('email');

        $this->post(route('user.login'), [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertSessionHasErrors('email', 'Your account is deactivated. Please contact support if you need help restoring access.');

        $this->assertGuest();
    }

    public function test_correct_password_must_be_provided_to_deactivate_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('user.profile.edit'))
            ->put(route('user.profile.deactivate'), [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect(route('user.profile.edit'));

        $this->assertNotNull($user->fresh());
        $this->assertFalse($user->fresh()->is_suspended);
    }
}
