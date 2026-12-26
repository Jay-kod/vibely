<?php

namespace App\Services;

use App\Models\PremiumGrant;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Support\PremiumPlanConfiguration;
use Illuminate\Support\Carbon;

class EntitlementService
{
    public const FEATURE_AI_ASSISTANT = 'ai_assistant';
    public const FEATURE_AI_CAPTION = 'ai_caption';
    public const FEATURE_STEM_SPLITTING = 'stem_splitting';
    public const FEATURE_WORKSPACE_COLLAB = 'workspace_collaboration';
    public const FEATURE_SPOTIFY_BULK = 'spotify_bulk';

    public const ALL_FEATURES = [
        self::FEATURE_AI_ASSISTANT,
        self::FEATURE_AI_CAPTION,
        self::FEATURE_STEM_SPLITTING,
        self::FEATURE_WORKSPACE_COLLAB,
        self::FEATURE_SPOTIFY_BULK,
    ];

    public function activeManualGrant(User $user, ?Carbon $at = null): ?PremiumGrant
    {
        return $user->premiumGrants()
            ->active($at)
            ->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END DESC')
            ->orderByDesc('expires_at')
            ->orderByDesc('id')
            ->first();
    }

    public function activeSubscription(User $user, ?Carbon $at = null): ?Subscription
    {
        $now = $at ?? now();

        $subscriptions = $user->subscriptions()
            ->whereNull('revoked_at')
            ->whereIn('status', [
                Subscription::STATUS_ACTIVE,
                Subscription::STATUS_PAST_DUE,
                Subscription::STATUS_CANCELED,
            ])
            ->orderByDesc('current_period_end')
            ->orderByDesc('id')
            ->get();

        foreach ($subscriptions as $subscription) {
            if ($subscription->grantsAccess($now)) {
                return $subscription;
            }
        }

        return null;
    }

    public function latestSubscription(User $user): ?Subscription
    {
        return $user->subscriptions()
            ->orderByDesc('id')
            ->first();
    }

    public function hasActivePremium(User $user, ?Carbon $at = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $this->activeManualGrant($user, $at) !== null
            || $this->activeSubscription($user, $at) !== null;
    }

    public function isRolloutEnforcedFor(?User $user): bool
    {
        $config = PremiumPlanConfiguration::current();
        $mode = $config['rollout_mode'] ?? 'off';

        if ($mode === 'everyone') {
            return true;
        }

        if ($mode === 'beta') {
            if (! $user) {
                return false;
            }

            $email = strtolower(trim((string) $user->email));

            return $email !== '' && in_array($email, $config['beta_emails'] ?? [], true);
        }

        return false;
    }

    public function isCheckoutAvailableFor(?User $user): bool
    {
        if (! $this->isRolloutEnforcedFor($user)) {
            return false;
        }

        if (! app(StripeClient::class)->isConfigured()) {
            return false;
        }

        $config = PremiumPlanConfiguration::current();

        return ! empty($config['stripe_price_id'])
            || (($config['price_amount_cents'] ?? 0) > 0);
    }

    public function canAccessFeature(User $user, string $feature): bool
    {
        if (! $this->isRolloutEnforcedFor($user)) {
            return true;
        }

        return $this->hasActivePremium($user);
    }

    public function canUseWorkspaceCollaboration(Workspace $workspace, ?User $actingUser = null): bool
    {
        $owner = $workspace->relationLoaded('owner')
            ? $workspace->owner
            : $workspace->owner()->first();

        if (! $owner) {
            return false;
        }

        $enforced = $this->isRolloutEnforcedFor($owner)
            || ($actingUser !== null && $this->isRolloutEnforcedFor($actingUser));

        if (! $enforced) {
            return true;
        }

        return $this->hasActivePremium($owner);
    }

    public function dailyCardLimitFor(User $user): int
    {
        $config = PremiumPlanConfiguration::current();

        return $this->hasActivePremium($user)
            ? (int) $config['premium_daily_card_limit']
            : (int) $config['free_daily_card_limit'];
    }

    public function dailyCardsUsedToday(User $user): int
    {
        if (! $user->daily_card_reset_date || ! $user->daily_card_reset_date->isToday()) {
            return 0;
        }

        return max(0, (int) $user->daily_card_count);
    }

    public function resolve(User $user): array
    {
        $config = PremiumPlanConfiguration::current();
        $manualGrant = $this->activeManualGrant($user);
        $activeSub = $this->activeSubscription($user);
        $latestSub = $activeSub ?? $this->latestSubscription($user);
        $isPremium = $user->isAdmin() || $manualGrant !== null || $activeSub !== null;

        $source = match (true) {
            $manualGrant !== null && $activeSub !== null => 'both',
            $activeSub !== null => 'subscription',
            $manualGrant !== null => 'manual',
            default => 'none',
        };

        $rolloutEnforced = $this->isRolloutEnforcedFor($user);
        $checkoutAvailable = $this->isCheckoutAvailableFor($user);
        $dailyLimit = $isPremium
            ? (int) $config['premium_daily_card_limit']
            : (int) $config['free_daily_card_limit'];
        $dailyUsed = $this->dailyCardsUsedToday($user);

        $features = [];
        foreach (self::ALL_FEATURES as $feature) {
            $features[$feature] = ! $rolloutEnforced || $isPremium;
        }

        return [
            'is_premium' => $isPremium,
            'plan' => $isPremium ? 'premium' : 'free',
            'source' => $source,
            'rollout_mode' => $config['rollout_mode'],
            'rollout_enforced' => $rolloutEnforced,
            'checkout_available' => $checkoutAvailable,
            'daily_card_limit' => $dailyLimit,
            'daily_card_count' => $dailyUsed,
            'cards_remaining_today' => max(0, $dailyLimit - $dailyUsed),
            'features' => $features,
            'manual_grant' => $manualGrant ? [
                'id' => $manualGrant->id,
                'reason' => $manualGrant->reason,
                'starts_at' => $manualGrant->starts_at?->toIso8601String(),
                'expires_at' => $manualGrant->expires_at?->toIso8601String(),
            ] : null,
            'subscription' => $latestSub ? [
                'id' => $latestSub->id,
                'provider' => $latestSub->provider,
                'status' => $latestSub->status,
                'is_active' => $latestSub->grantsAccess(),
                'in_grace_period' => $latestSub->isInGracePeriod(),
                'cancel_at_period_end' => (bool) $latestSub->cancel_at_period_end,
                'billing_interval' => $latestSub->billing_interval,
                'currency' => $latestSub->currency,
                'amount_cents' => $latestSub->amount_cents,
                'current_period_start' => $latestSub->current_period_start?->toIso8601String(),
                'current_period_end' => $latestSub->current_period_end?->toIso8601String(),
                'canceled_at' => $latestSub->canceled_at?->toIso8601String(),
                'grace_period_ends_at' => $latestSub->grace_period_ends_at?->toIso8601String(),
                'ended_at' => $latestSub->ended_at?->toIso8601String(),
                'revoked_at' => $latestSub->revoked_at?->toIso8601String(),
                'revoke_reason' => $latestSub->revoke_reason,
            ] : null,
        ];
    }

    public function syncUserPlanColumn(User $user): string
    {
        $desiredPlan = $this->hasActivePremium($user) ? 'premium' : 'free';

        if ($user->plan !== $desiredPlan) {
            $user->forceFill(['plan' => $desiredPlan])->save();
        }

        return $desiredPlan;
    }

    public function grantManualPremium(
        User $user,
        ?User $admin = null,
        ?string $reason = null,
        ?Carbon $expiresAt = null
    ): PremiumGrant {
        $grant = PremiumGrant::create([
            'user_id' => $user->id,
            'granted_by' => $admin?->id,
            'reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : 'Manually granted by admin',
            'starts_at' => now(),
            'expires_at' => $expiresAt,
        ]);

        $this->syncUserPlanColumn($user);

        return $grant;
    }

    public function revokeManualPremium(
        User $user,
        ?User $admin = null,
        ?string $reason = null
    ): int {
        $updated = $user->premiumGrants()
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
                'revoked_by' => $admin?->id,
                'revoke_reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : 'Revoked by admin',
                'updated_at' => now(),
            ]);

        $this->syncUserPlanColumn($user);

        return $updated;
    }
}
