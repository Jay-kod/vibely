<?php

namespace Tests\Feature;

use App\Models\PremiumGrant;
use App\Models\Subscription;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\EntitlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PremiumEntitlementTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_grant_and_paid_subscription_are_tracked_separately(): void
    {
        $service = app(EntitlementService::class);
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user', 'plan' => 'free']);

        $this->assertFalse($service->hasActivePremium($user));
        $this->assertSame('none', $service->resolve($user)['source']);

        // Manual grant activates Premium independently.
        $grant = $service->grantManualPremium($user, $admin, 'Partner account');
        $user->refresh();

        $this->assertTrue($service->hasActivePremium($user));
        $this->assertSame('premium', $user->plan);
        $this->assertSame('manual', $service->resolve($user)['source']);
        $this->assertSame($grant->id, $service->resolve($user)['manual_grant']['id']);

        // Adding a paid subscription reports source = 'both'.
        $sub = Subscription::create([
            'user_id' => $user->id,
            'provider' => 'stripe',
            'provider_subscription_id' => 'sub_both_123',
            'status' => Subscription::STATUS_ACTIVE,
            'currency' => 'USD',
            'amount_cents' => 999,
            'current_period_start' => now()->subDay(),
            'current_period_end' => now()->addMonth(),
        ]);

        $this->assertSame('both', $service->resolve($user)['source']);

        // Revoking manual grant does not remove active paid subscription.
        $this->actingAs($admin)
            ->delete(route('admin.users.manual-grant.destroy', $user))
            ->assertRedirect();

        $user->refresh();
        $this->assertTrue($service->hasActivePremium($user));
        $this->assertSame('subscription', $service->resolve($user)['source']);
        $this->assertSame($sub->id, $service->resolve($user)['subscription']['id']);
    }

    public function test_expired_manual_grant_reverts_to_free_on_sync(): void
    {
        $service = app(EntitlementService::class);
        $user = User::factory()->create(['role' => 'user', 'plan' => 'premium']);

        PremiumGrant::create([
            'user_id' => $user->id,
            'reason' => 'Short trial',
            'starts_at' => now()->subDays(10),
            'expires_at' => now()->subMinute(),
        ]);

        $this->assertFalse($service->hasActivePremium($user));

        $this->artisan('billing:sync-entitlements')->assertExitCode(0);
        $user->refresh();
        $this->assertSame('free', $user->plan);
    }

    public function test_canceled_and_past_due_grace_period_entitlement_rules(): void
    {
        $service = app(EntitlementService::class);
        $user = User::factory()->create(['role' => 'user', 'plan' => 'free']);

        $sub = Subscription::create([
            'user_id' => $user->id,
            'provider' => 'stripe',
            'provider_subscription_id' => 'sub_grace_1',
            'status' => Subscription::STATUS_PAST_DUE,
            'currency' => 'USD',
            'amount_cents' => 999,
            'current_period_start' => now()->subMonth(),
            'current_period_end' => now()->subHour(),
            'grace_period_ends_at' => now()->addDays(2),
        ]);

        $this->assertTrue($service->hasActivePremium($user));
        $this->assertTrue($service->resolve($user)['subscription']['in_grace_period']);

        // Past grace deadline -> no access and command expires it.
        $sub->forceFill(['grace_period_ends_at' => now()->subMinute()])->save();
        $this->assertFalse($service->hasActivePremium($user));

        $this->artisan('billing:sync-entitlements')->assertExitCode(0);
        $sub->refresh();
        $this->assertSame(Subscription::STATUS_EXPIRED, $sub->status);

        // Canceled subscription retains access until current_period_end.
        $canceled = Subscription::create([
            'user_id' => $user->id,
            'provider' => 'stripe',
            'provider_subscription_id' => 'sub_cancel_1',
            'status' => Subscription::STATUS_CANCELED,
            'currency' => 'USD',
            'amount_cents' => 999,
            'current_period_start' => now()->subDays(10),
            'current_period_end' => now()->addDays(5),
        ]);

        $this->assertTrue($service->hasActivePremium($user));

        $canceled->forceFill(['current_period_end' => now()->subMinute()])->save();
        $this->assertFalse($service->hasActivePremium($user));

        $this->artisan('billing:sync-entitlements')->assertExitCode(0);
        $canceled->refresh();
        $this->assertSame(Subscription::STATUS_EXPIRED, $canceled->status);
    }

    public function test_beta_rollout_enforces_only_for_allowlisted_emails(): void
    {
        SystemSetting::set('premium_rollout_mode', 'beta');
        SystemSetting::set('premium_beta_emails', "beta@example.com\nOTHER@example.com");

        $service = app(EntitlementService::class);
        $betaUser = User::factory()->create(['email' => 'Beta@Example.com', 'plan' => 'free']);
        $otherUser = User::factory()->create(['email' => 'regular@example.com', 'plan' => 'free']);

        $this->assertTrue($service->isRolloutEnforcedFor($betaUser));
        $this->assertFalse($service->canAccessFeature($betaUser, EntitlementService::FEATURE_AI_ASSISTANT));

        $this->assertFalse($service->isRolloutEnforcedFor($otherUser));
        $this->assertTrue($service->canAccessFeature($otherUser, EntitlementService::FEATURE_AI_ASSISTANT));
    }

    public function test_admin_can_save_rollout_limits_and_view_entitlement_distinction(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $manualUser = User::factory()->create(['role' => 'user', 'name' => 'Manual User']);
        $paidUser = User::factory()->create(['role' => 'user', 'name' => 'Paid User']);

        app(EntitlementService::class)->grantManualPremium($manualUser, $admin, 'VIP');
        Subscription::create([
            'user_id' => $paidUser->id,
            'provider' => 'stripe',
            'provider_subscription_id' => 'sub_paid_admin',
            'status' => Subscription::STATUS_ACTIVE,
            'currency' => 'USD',
            'amount_cents' => 1200,
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.plans.update'), [
                'visible' => true,
                'price_amount' => '12.00',
                'currency' => 'USD',
                'billing_period' => 'monthly',
                'description' => 'Monthly Premium',
                'features' => ['Higher daily limits'],
                'premium_daily_card_limit' => 250,
                'grace_period_days' => 5,
                'rollout_mode' => 'beta',
                'beta_emails' => 'pilot@example.com',
                'stripe_price_id' => 'price_test_123',
            ])
            ->assertRedirect();

        $this->assertSame('250', SystemSetting::get('premium_daily_card_limit'));
        $this->assertSame('5', SystemSetting::get('premium_grace_period_days'));
        $this->assertSame('beta', SystemSetting::get('premium_rollout_mode'));
        $this->assertSame('pilot@example.com', SystemSetting::get('premium_beta_emails'));
        $this->assertSame('price_test_123', SystemSetting::get('stripe_price_id'));

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users')
                ->where('users.data', function ($users) use ($manualUser, $paidUser) {
                    $collection = collect($users);
                    return $collection->firstWhere('id', $manualUser->id)['entitlement_source'] === 'manual'
                        && $collection->firstWhere('id', $paidUser->id)['entitlement_source'] === 'subscription';
                })
            );
    }

    public function test_admin_user_update_plan_creates_and_revokes_manual_grants(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user', 'plan' => 'free']);

        $this->actingAs($admin)
            ->put(route('admin.users.plan', $user), ['plan' => 'premium'])
            ->assertRedirect();

        $this->assertDatabaseHas('premium_grants', [
            'user_id' => $user->id,
            'revoked_at' => null,
        ]);
        $this->assertSame('premium', $user->fresh()->plan);

        $this->actingAs($admin)
            ->put(route('admin.users.plan', $user), ['plan' => 'free'])
            ->assertRedirect();

        $this->assertSame('free', $user->fresh()->plan);
        $this->assertSame(0, $user->premiumGrants()->whereNull('revoked_at')->count());
    }
}
