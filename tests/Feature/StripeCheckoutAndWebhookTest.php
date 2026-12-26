<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\EntitlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StripeCheckoutAndWebhookTest extends TestCase
{
    use RefreshDatabase;

    private string $webhookSecret = 'whsec_test_secret_12345';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.stripe.secret' => 'sk_test_12345',
            'services.stripe.webhook_secret' => $this->webhookSecret,
            'services.stripe.publishable_key' => 'pk_test_12345',
        ]);

        SystemSetting::set('premium_rollout_mode', 'everyone');
        SystemSetting::set('premium_price_amount', '9.99');
        SystemSetting::set('premium_currency', 'USD');
        SystemSetting::set('premium_billing_period', 'monthly');
        SystemSetting::set('premium_grace_period_days', '3');
    }

    private function signWebhook(array $event, ?int $timestamp = null, ?string $secret = null): array
    {
        $payload = json_encode($event, JSON_THROW_ON_ERROR);
        $ts = $timestamp ?? now()->timestamp;
        $sig = hash_hmac('sha256', "{$ts}.{$payload}", $secret ?? $this->webhookSecret);

        return [$payload, "t={$ts},v1={$sig}"];
    }

    private function sendSignedWebhook(array $event, ?int $timestamp = null, ?string $secret = null)
    {
        [$payload, $header] = $this->signWebhook($event, $timestamp, $secret);

        return $this->call(
            'POST',
            route('webhooks.stripe'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => $header,
            ],
            $payload
        );
    }

    public function test_checkout_creates_pending_payment_and_return_alone_does_not_unlock(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/customers' => Http::response(['id' => 'cus_test_1'], 200),
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_1',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_1',
            ], 200),
        ]);

        $user = User::factory()->create(['plan' => 'free']);

        $response = $this->actingAs($user)
            ->postJson(route('user.billing.checkout'))
            ->assertOk()
            ->assertJson([
                'session_id' => 'cs_test_1',
                'checkout_url' => 'https://checkout.stripe.com/c/pay/cs_test_1',
            ]);

        $paymentId = $response->json('payment_id');
        $this->assertDatabaseHas('payments', [
            'id' => $paymentId,
            'user_id' => $user->id,
            'provider_checkout_session_id' => 'cs_test_1',
            'status' => Payment::STATUS_PENDING,
            'quoted_amount_cents' => 999,
            'currency' => 'USD',
        ]);

        // Returning to upgrade?checkout=success MUST NOT unlock Premium.
        $this->actingAs($user)
            ->get(route('user.upgrade', ['checkout' => 'success', 'session_id' => 'cs_test_1']))
            ->assertOk();

        $this->actingAs($user)
            ->getJson(route('user.billing.status'))
            ->assertOk()
            ->assertJsonPath('entitlement.is_premium', false)
            ->assertJsonPath('pending_payment.id', $paymentId);

        $this->assertFalse(app(EntitlementService::class)->hasActivePremium($user->fresh()));
    }

    public function test_invalid_or_expired_webhook_signature_is_rejected(): void
    {
        $event = [
            'id' => 'evt_bad_sig',
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => 'cs_fake']],
        ];

        $this->sendSignedWebhook($event, null, 'whsec_wrong')
            ->assertStatus(400);

        $this->sendSignedWebhook($event, now()->subMinutes(10)->timestamp)
            ->assertStatus(400);

        $this->assertSame(0, WebhookEvent::count());
    }

    public function test_confirmed_webhook_unlocks_and_duplicate_events_are_idempotent(): void
    {
        $user = User::factory()->create(['plan' => 'free', 'stripe_customer_id' => 'cus_abc']);
        $payment = Payment::create([
            'user_id' => $user->id,
            'provider' => 'stripe',
            'provider_checkout_session_id' => 'cs_paid_1',
            'status' => Payment::STATUS_PENDING,
            'quoted_amount_cents' => 999,
            'currency' => 'USD',
            'billing_interval' => 'month',
        ]);

        $event = [
            'id' => 'evt_checkout_1',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_paid_1',
                    'customer' => 'cus_abc',
                    'subscription' => 'sub_live_1',
                    'payment_intent' => 'pi_live_1',
                    'payment_status' => 'paid',
                    'currency' => 'usd',
                    'amount_total' => 999,
                    'metadata' => [
                        'user_id' => (string) $user->id,
                        'payment_id' => (string) $payment->id,
                    ],
                ],
            ],
        ];

        $this->sendSignedWebhook($event)
            ->assertOk()
            ->assertJson(['status' => 'activated']);

        $this->assertTrue(app(EntitlementService::class)->hasActivePremium($user->fresh()));
        $this->assertSame('premium', $user->fresh()->plan);
        $this->assertSame(Payment::STATUS_SUCCEEDED, $payment->fresh()->status);

        // Sending the exact same event again is safely ignored.
        $this->sendSignedWebhook($event)
            ->assertOk()
            ->assertJson(['status' => 'duplicate']);

        $this->assertSame(1, Subscription::where('user_id', $user->id)->count());
        $this->assertSame(1, Payment::where('user_id', $user->id)->count());
    }

    public function test_delayed_unpaid_checkout_does_not_unlock_until_async_succeeded(): void
    {
        $user = User::factory()->create(['plan' => 'free', 'stripe_customer_id' => 'cus_delay']);
        $payment = Payment::create([
            'user_id' => $user->id,
            'provider' => 'stripe',
            'provider_checkout_session_id' => 'cs_delay_1',
            'status' => Payment::STATUS_PENDING,
            'quoted_amount_cents' => 999,
            'currency' => 'USD',
            'billing_interval' => 'month',
        ]);

        $this->sendSignedWebhook([
            'id' => 'evt_delay_start',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_delay_1',
                    'customer' => 'cus_delay',
                    'subscription' => 'sub_delay_1',
                    'payment_status' => 'unpaid',
                    'currency' => 'usd',
                    'amount_total' => 999,
                    'metadata' => ['payment_id' => (string) $payment->id, 'user_id' => (string) $user->id],
                ],
            ],
        ])->assertOk()->assertJson(['status' => 'pending_payment']);

        $this->assertFalse(app(EntitlementService::class)->hasActivePremium($user->fresh()));
        $this->assertSame(Payment::STATUS_PENDING, $payment->fresh()->status);

        $this->sendSignedWebhook([
            'id' => 'evt_delay_ok',
            'type' => 'checkout.session.async_payment_succeeded',
            'data' => [
                'object' => [
                    'id' => 'cs_delay_1',
                    'customer' => 'cus_delay',
                    'subscription' => 'sub_delay_1',
                    'currency' => 'usd',
                    'amount_total' => 999,
                    'metadata' => ['payment_id' => (string) $payment->id, 'user_id' => (string) $user->id],
                ],
            ],
        ])->assertOk()->assertJson(['status' => 'activated']);

        $this->assertTrue(app(EntitlementService::class)->hasActivePremium($user->fresh()));
    }

    public function test_failed_renewal_sets_grace_once_and_does_not_extend_on_retries(): void
    {
        $user = User::factory()->create(['plan' => 'premium', 'stripe_customer_id' => 'cus_fail']);
        $sub = Subscription::create([
            'user_id' => $user->id,
            'provider' => 'stripe',
            'provider_customer_id' => 'cus_fail',
            'provider_subscription_id' => 'sub_fail_1',
            'status' => Subscription::STATUS_ACTIVE,
            'currency' => 'USD',
            'amount_cents' => 999,
            'current_period_start' => now()->subMonth(),
            'current_period_end' => now()->addDay(),
        ]);

        $this->sendSignedWebhook([
            'id' => 'evt_fail_1',
            'type' => 'invoice.payment_failed',
            'data' => [
                'object' => [
                    'id' => 'in_fail_1',
                    'customer' => 'cus_fail',
                    'subscription' => 'sub_fail_1',
                    'amount_due' => 999,
                    'currency' => 'usd',
                ],
            ],
        ])->assertOk()->assertJson(['status' => 'past_due']);

        $firstGrace = $sub->fresh()->grace_period_ends_at;
        $this->assertNotNull($firstGrace);
        $this->assertTrue(app(EntitlementService::class)->hasActivePremium($user->fresh()));

        // Advance time by 1 day and send another failed retry -> grace deadline MUST NOT move forward.
        $this->travel(1)->days();

        $this->sendSignedWebhook([
            'id' => 'evt_fail_2',
            'type' => 'invoice.payment_failed',
            'data' => [
                'object' => [
                    'id' => 'in_fail_2',
                    'customer' => 'cus_fail',
                    'subscription' => 'sub_fail_1',
                    'amount_due' => 999,
                    'currency' => 'usd',
                ],
            ],
        ])->assertOk()->assertJson(['status' => 'past_due']);

        $this->assertSame(
            $firstGrace->getTimestamp(),
            $sub->fresh()->grace_period_ends_at->getTimestamp()
        );

        // Travel past grace period -> access lapses to Free.
        $this->travel(3)->days();
        $this->assertFalse(app(EntitlementService::class)->hasActivePremium($user->fresh()));
    }

    public function test_refund_and_chargeback_immediately_revoke_access(): void
    {
        $user = User::factory()->create(['plan' => 'premium', 'stripe_customer_id' => 'cus_ref']);
        $sub = Subscription::create([
            'user_id' => $user->id,
            'provider' => 'stripe',
            'provider_customer_id' => 'cus_ref',
            'provider_subscription_id' => 'sub_ref_1',
            'status' => Subscription::STATUS_ACTIVE,
            'currency' => 'USD',
            'amount_cents' => 999,
            'current_period_start' => now()->subDay(),
            'current_period_end' => now()->addMonth(),
        ]);
        $payment = Payment::create([
            'user_id' => $user->id,
            'subscription_id' => $sub->id,
            'provider' => 'stripe',
            'provider_charge_id' => 'ch_ref_1',
            'provider_payment_intent_id' => 'pi_ref_1',
            'status' => Payment::STATUS_SUCCEEDED,
            'quoted_amount_cents' => 999,
            'currency' => 'USD',
            'paid_at' => now()->subDay(),
        ]);

        $this->sendSignedWebhook([
            'id' => 'evt_refund_1',
            'type' => 'charge.refunded',
            'data' => [
                'object' => [
                    'id' => 'ch_ref_1',
                    'payment_intent' => 'pi_ref_1',
                    'customer' => 'cus_ref',
                ],
            ],
        ])->assertOk()->assertJson(['status' => 'revoked', 'reason' => 'refund']);

        $this->assertSame(Payment::STATUS_REFUNDED, $payment->fresh()->status);
        $this->assertSame(Subscription::STATUS_REVOKED, $sub->fresh()->status);
        $this->assertFalse(app(EntitlementService::class)->hasActivePremium($user->fresh()));
        $this->assertSame('free', $user->fresh()->plan);

        // Dispute test on a second user.
        $user2 = User::factory()->create(['plan' => 'premium', 'stripe_customer_id' => 'cus_disp']);
        $sub2 = Subscription::create([
            'user_id' => $user2->id,
            'provider' => 'stripe',
            'provider_customer_id' => 'cus_disp',
            'provider_subscription_id' => 'sub_disp_1',
            'status' => Subscription::STATUS_ACTIVE,
            'currency' => 'USD',
            'amount_cents' => 999,
            'current_period_start' => now()->subDay(),
            'current_period_end' => now()->addMonth(),
        ]);
        $payment2 = Payment::create([
            'user_id' => $user2->id,
            'subscription_id' => $sub2->id,
            'provider' => 'stripe',
            'provider_charge_id' => 'ch_disp_1',
            'status' => Payment::STATUS_SUCCEEDED,
            'quoted_amount_cents' => 999,
            'currency' => 'USD',
            'paid_at' => now()->subDay(),
        ]);

        $this->sendSignedWebhook([
            'id' => 'evt_disp_1',
            'type' => 'charge.dispute.created',
            'data' => [
                'object' => [
                    'id' => 'dp_1',
                    'charge' => 'ch_disp_1',
                    'customer' => 'cus_disp',
                ],
            ],
        ])->assertOk()->assertJson(['status' => 'revoked', 'reason' => 'chargeback']);

        $this->assertSame(Payment::STATUS_DISPUTED, $payment2->fresh()->status);
        $this->assertSame(Subscription::STATUS_REVOKED, $sub2->fresh()->status);
        $this->assertFalse(app(EntitlementService::class)->hasActivePremium($user2->fresh()));
    }

    public function test_cancel_and_resume_subscription_keep_access_through_period_end(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/subscriptions/sub_cancel_flow' => Http::response([
                'id' => 'sub_cancel_flow',
                'cancel_at_period_end' => true,
            ], 200),
        ]);

        $user = User::factory()->create(['plan' => 'premium', 'stripe_customer_id' => 'cus_cf']);
        $sub = Subscription::create([
            'user_id' => $user->id,
            'provider' => 'stripe',
            'provider_customer_id' => 'cus_cf',
            'provider_subscription_id' => 'sub_cancel_flow',
            'status' => Subscription::STATUS_ACTIVE,
            'currency' => 'USD',
            'amount_cents' => 999,
            'current_period_start' => now()->subDay(),
            'current_period_end' => now()->addMonth(),
        ]);

        $this->actingAs($user)
            ->postJson(route('user.billing.cancel'))
            ->assertOk()
            ->assertJsonPath('entitlement.is_premium', true)
            ->assertJsonPath('entitlement.subscription.cancel_at_period_end', true);

        $this->assertTrue($sub->fresh()->cancel_at_period_end);
        $this->assertTrue(app(EntitlementService::class)->hasActivePremium($user->fresh()));

        $this->actingAs($user)
            ->postJson(route('user.billing.resume'))
            ->assertOk()
            ->assertJsonPath('entitlement.subscription.cancel_at_period_end', false);

        $this->assertFalse($sub->fresh()->cancel_at_period_end);
    }
}
