<?php

namespace Tests\Feature\Auth;

use App\Models\ApiKey;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\EmailVerificationOtp;
use App\Providers\AppServiceProvider;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('user.verification.notice'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/VerifyEmail'));
    }

    public function test_failed_verification_email_send_shows_a_retry_message(): void
    {
        $user = User::factory()->unverified()->create();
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

        $this->actingAs($user)
            ->post(route('user.verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status', 'verification-code-failed');

        $this->assertNull($user->fresh()->email_verification_code_sent_at);
    }

    public function test_verification_code_resend_waits_thirty_seconds(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->post(route('user.verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status', 'verification-code-sent');

        $firstCodeHash = $user->fresh()->email_verification_code_hash;
        $firstSentAt = $user->fresh()->email_verification_code_sent_at;

        $blockedResponse = $this->post(route('user.verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status', 'verification-code-cooldown');

        $this->assertGreaterThan(0, $blockedResponse->getSession()->get('verification_retry_after'));
        $this->assertSame($firstCodeHash, $user->fresh()->email_verification_code_hash);
        $this->assertSame(
            $firstSentAt->toDateTimeString(),
            $user->fresh()->email_verification_code_sent_at->toDateTimeString()
        );

        $this->travel(30)->seconds();
        $this->post(route('user.verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status', 'verification-code-sent');

        $this->assertNotSame($firstCodeHash, $user->fresh()->email_verification_code_hash);
    }

    public function test_unverified_user_can_skip_verification_and_access_the_user_app(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk();

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_unverified_user_can_return_to_the_verification_prompt_later(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk();

        $this->get(route('user.verification.notice'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/VerifyEmail'));
    }

    public function test_unverified_admin_remains_blocked_from_admin_pages(): void
    {
        $admin = User::factory()->unverified()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.verification.notice'));

        $this->get(route('admin.verification.notice'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/VerifyEmail')
                ->where('area', 'admin')
            );
    }

    public function test_verification_codes_are_generated_for_user_and_admin_accounts(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create(['role' => 'user']);
        $admin = User::factory()->unverified()->create(['role' => 'admin']);

        $user->sendEmailVerificationNotification();
        $admin->sendEmailVerificationNotification();

        Notification::assertSentTo($user, EmailVerificationOtp::class, function ($notification) use ($user) {
            return preg_match('/^\d{6}$/', $notification->code) === 1
                && $user->fresh()->email_verification_code_hash === hash_hmac(
                    'sha256',
                    $notification->code,
                    (string) config('app.key')
                );
        });

        Notification::assertSentTo($admin, EmailVerificationOtp::class, function ($notification) use ($admin) {
            return preg_match('/^\d{6}$/', $notification->code) === 1
                && $admin->fresh()->email_verification_code_hash === hash_hmac(
                    'sha256',
                    $notification->code,
                    (string) config('app.key')
                );
        });
    }

    public function test_email_can_be_verified_with_a_single_use_otp(): void
    {
        $user = User::factory()->unverified()->create();
        $code = '004291';
        $user->forceFill([
            'email_verification_code_hash' => hash_hmac('sha256', $code, (string) config('app.key')),
            'email_verification_code_expires_at' => now()->addMinutes(10),
            'email_verification_code_attempts' => 0,
        ])->save();

        Event::fake();

        $response = $this->actingAs($user)
            ->post(route('user.verification.verify-code'), ['code' => $code]);

        Event::assertDispatched(Verified::class);
        $verifiedUser = $user->fresh();
        $this->assertTrue($verifiedUser->hasVerifiedEmail());
        $this->assertNull($verifiedUser->email_verification_code_hash);
        $this->assertNull($verifiedUser->email_verification_code_expires_at);
        $response->assertRedirect(route('user.dashboard', absolute: false).'?verified=1');
    }

    public function test_expired_otp_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $user->forceFill([
            'email_verification_code_hash' => hash_hmac('sha256', '004291', (string) config('app.key')),
            'email_verification_code_expires_at' => now()->subMinute(),
        ])->save();

        $this->actingAs($user)
            ->post(route('user.verification.verify-code'), ['code' => '004291'])
            ->assertSessionHasErrors('code');

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_otp_is_locked_after_five_incorrect_attempts(): void
    {
        $user = User::factory()->unverified()->create();
        $user->forceFill([
            'email_verification_code_hash' => hash_hmac('sha256', '004291', (string) config('app.key')),
            'email_verification_code_expires_at' => now()->addMinutes(10),
            'email_verification_code_attempts' => 0,
        ])->save();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->actingAs($user)
                ->post(route('user.verification.verify-code'), ['code' => '000000'])
                ->assertSessionHasErrors('code');
        }

        $this->actingAs($user)
            ->post(route('user.verification.verify-code'), ['code' => '004291'])
            ->assertSessionHasErrors('code');

        $this->assertSame(5, $user->fresh()->email_verification_code_attempts);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_legacy_signed_verification_links_redirect_to_the_role_prefixed_route(): void
    {
        foreach (['user', 'admin'] as $role) {
            $account = User::factory()->unverified()->create(['role' => $role]);
            $legacyUrl = URL::temporarySignedRoute(
                'legacy.verification.verify',
                now()->addMinutes(60),
                ['id' => $account->id, 'hash' => sha1($account->email)]
            );

            $response = $this->actingAs($account)->get($legacyUrl);
            $location = $response->headers->get('Location');

            $this->assertStringStartsWith('/'.$role.'/verify-email/', parse_url($location, PHP_URL_PATH));
            $this->get($location);
            $this->assertTrue($account->fresh()->hasVerifiedEmail());
        }
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'user.verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
