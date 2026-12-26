<?php

namespace Tests\Feature\Auth;

use App\Models\ApiKey;
use App\Models\SystemSetting;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get(route('user.register'));

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post(route('user.register'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('user.dashboard'));
    }

    public function test_registration_completes_and_prompts_for_resend_if_verification_email_fails(): void
    {
        ApiKey::create([
            'service' => 'brevo',
            'api_key' => 'private-brevo-key',
            'status' => 'connected',
        ]);
        SystemSetting::set('brevo_email_enabled', 'true');
        SystemSetting::set('brevo_sender_name', 'Vibely');
        SystemSetting::set('brevo_sender_email', 'hello@example.com');
        Http::fake([
            'api.brevo.com/v3/smtp/email' => Http::response([
                'message' => 'Sender is not verified',
            ], 400),
        ]);
        (new AppServiceProvider($this->app))->boot();

        $response = $this->post(route('user.register'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('user.verification.notice'))
            ->assertSessionHas('status', 'verification-code-failed');
    }
}
