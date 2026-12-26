<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\EmailVerificationOtp;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminBrevoEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_brevo_settings_without_receiving_the_saved_api_key(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ApiKey::create([
            'service' => 'brevo',
            'api_key' => 'private-brevo-key',
            'status' => 'connected',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.brevo.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/BrevoEmail')
                ->where('credential.configured', true)
                ->where('credential.status', 'connected')
                ->missing('credential.api_key')
                ->where('settings.enabled', false)
            );
    }

    public function test_admin_can_save_encrypted_brevo_credentials_and_sender_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->put(route('admin.brevo.update'), [
                'api_key' => 'private-brevo-key',
                'sender_name' => 'Vibely',
                'sender_email' => 'hello@example.com',
                'reply_to' => 'support@example.com',
                'enabled' => true,
                'remove_api_key' => false,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('private-brevo-key', ApiKey::where('service', 'brevo')->firstOrFail()->api_key);
        $this->assertNotSame(
            'private-brevo-key',
            DB::table('api_keys')->where('service', 'brevo')->value('api_key')
        );
        $this->assertSame('true', SystemSetting::get('brevo_email_enabled'));
        $this->assertSame('hello@example.com', SystemSetting::get('brevo_sender_email'));
        $this->assertSame('support@example.com', SystemSetting::get('brevo_reply_to'));
    }

    public function test_brevo_can_only_be_enabled_with_a_saved_api_key(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->put(route('admin.brevo.update'), [
                'api_key' => '',
                'sender_name' => 'Vibely',
                'sender_email' => 'hello@example.com',
                'reply_to' => '',
                'enabled' => true,
                'remove_api_key' => false,
            ])
            ->assertSessionHasErrors('api_key');

        $this->assertSame('false', SystemSetting::get('brevo_email_enabled', 'false'));
    }

    public function test_brevo_switches_the_default_mailer_and_restores_the_configured_fallback(): void
    {
        SystemSetting::set('brevo_email_enabled', 'true');
        (new AppServiceProvider($this->app))->boot();

        $this->assertSame('brevo', config('mail.default'));

        SystemSetting::set('brevo_email_enabled', 'false');
        (new AppServiceProvider($this->app))->boot();

        $this->assertSame(config('mail.default_fallback'), config('mail.default'));
    }

    public function test_admin_can_test_brevo_api_credentials(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ApiKey::create([
            'service' => 'brevo',
            'api_key' => 'private-brevo-key',
            'status' => 'untested',
        ]);
        Http::fake([
            'api.brevo.com/v3/account' => Http::response(['email' => 'admin@example.com'], 200),
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.brevo.test-connection'))
            ->assertOk()
            ->assertJsonPath('status', 'connected');

        $this->assertSame('connected', ApiKey::where('service', 'brevo')->firstOrFail()->status);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.brevo.com/v3/account'
            && $request->hasHeader('api-key', 'private-brevo-key'));
    }

    public function test_admin_can_send_a_test_email_through_brevo(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ApiKey::create([
            'service' => 'brevo',
            'api_key' => 'private-brevo-key',
            'status' => 'untested',
        ]);
        SystemSetting::set('brevo_sender_name', 'Vibely');
        SystemSetting::set('brevo_sender_email', 'hello@example.com');
        SystemSetting::set('brevo_reply_to', 'support@example.com');
        Http::fake([
            'api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<test-message>'], 201),
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.brevo.test-send'), ['recipient' => 'admin@example.com'])
            ->assertOk()
            ->assertJsonPath('status', 'sent')
            ->assertJsonPath('message_id', '<test-message>')
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'not inbox delivery'));

        Http::assertSent(fn ($request) => $request->url() === 'https://api.brevo.com/v3/smtp/email'
            && $request->hasHeader('api-key', 'private-brevo-key')
            && $request['sender']['email'] === 'hello@example.com'
            && $request['to'][0]['email'] === 'admin@example.com'
            && $request['replyTo']['email'] === 'support@example.com'
            && str_contains($request['htmlContent'], 'Test email received')
            && str_contains($request['textContent'], 'test the saved Brevo sender settings'));
    }

    public function test_brevo_test_send_shows_provider_rejection_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ApiKey::create([
            'service' => 'brevo',
            'api_key' => 'private-brevo-key',
            'status' => 'untested',
        ]);
        Http::fake([
            'api.brevo.com/v3/smtp/email' => Http::response([
                'code' => 'invalid_parameter',
                'message' => 'Sender is not verified',
            ], 400),
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.brevo.test-send'), ['recipient' => 'admin@example.com'])
            ->assertStatus(502)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'Sender is not verified'));

        $apiKey = ApiKey::where('service', 'brevo')->firstOrFail();
        $this->assertSame('error', $apiKey->status);
        $this->assertStringContainsString('Sender is not verified', $apiKey->last_test_message);
    }

    public function test_admin_can_check_brevo_delivery_events_for_the_latest_test_email(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ApiKey::create([
            'service' => 'brevo',
            'api_key' => 'private-brevo-key',
            'status' => 'connected',
        ]);
        SystemSetting::set('brevo_last_test_message_id', '<test-message>');
        Http::fake([
            'api.brevo.com/v3/smtp/statistics/events*' => Http::response([
                'events' => [[
                    'date' => '2026-12-20T14:30:00Z',
                    'event' => 'delivered',
                    'messageId' => '<test-message>',
                ]],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.brevo.test-delivery-status'))
            ->assertOk()
            ->assertJsonPath('status', 'delivered')
            ->assertJsonPath('date', '2026-12-20T14:30:00Z')
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'mail server accepted'));

        Http::assertSent(fn ($request) => $request->url() === 'https://api.brevo.com/v3/smtp/statistics/events?messageId=%3Ctest-message%3E&limit=20'
            && $request->hasHeader('api-key', 'private-brevo-key'));
    }

    public function test_verification_email_uses_minimal_html_and_plain_text_otp_views(): void
    {
        $user = User::factory()->unverified()->create(['name' => 'Maya']);
        $message = (new EmailVerificationOtp('012345', 10))->toMail($user);

        $this->assertSame('Your Vibely verification code', $message->subject);
        $this->assertSame('emails.verify-email', $message->view['html']);
        $this->assertSame('emails.verify-email-text', $message->view['text']);
        $this->assertSame('Maya', $message->viewData['name']);
        $this->assertSame('012345', $message->viewData['code']);
        $this->assertStringContainsString(
            '012345',
            view($message->view['html'], $message->viewData)->render()
        );
    }

    public function test_brevo_receives_a_numeric_verification_code_in_both_email_bodies(): void
    {
        $user = User::factory()->unverified()->create(['name' => 'Maya']);
        ApiKey::create([
            'service' => 'brevo',
            'api_key' => 'private-brevo-key',
            'status' => 'connected',
        ]);
        SystemSetting::set('brevo_email_enabled', 'true');
        SystemSetting::set('brevo_sender_name', 'Vibely');
        SystemSetting::set('brevo_sender_email', 'hello@example.com');
        Http::fake([
            'api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<verify-message>'], 201),
        ]);
        (new AppServiceProvider($this->app))->boot();

        $user->sendEmailVerificationNotification();

        $sentRequest = null;
        Http::assertSent(function ($request) use ($user, &$sentRequest): bool {
            if ($request->url() !== 'https://api.brevo.com/v3/smtp/email') {
                return false;
            }

            $sentRequest = $request;

            return $request['to'][0]['email'] === $user->email
                && str_contains($request['htmlContent'], 'Your verification code')
                && ! str_contains($request['htmlContent'], 'href=')
                && preg_match('/Your verification code is: (\d{6})/', $request['textContent']) === 1;
        });

        $this->assertNotNull($sentRequest);
        preg_match('/Your verification code is: (\d{6})/', $sentRequest['textContent'], $matches);
        $this->assertSame(
            hash_hmac('sha256', $matches[1], (string) config('app.key')),
            $user->fresh()->email_verification_code_hash
        );
    }
}
