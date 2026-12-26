<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Models\User;
use App\Services\EntitlementService;
use Illuminate\Console\Command;

class SyncPremiumEntitlements extends Command
{
    protected $signature = 'billing:sync-entitlements';

    protected $description = 'Expire lapsed subscriptions and reconcile users.plan with active entitlements.';

    public function handle(EntitlementService $entitlements): int
    {
        $now = now();

        $expiredPastDue = Subscription::query()
            ->whereNull('revoked_at')
            ->where('status', Subscription::STATUS_PAST_DUE)
            ->whereNotNull('grace_period_ends_at')
            ->where('grace_period_ends_at', '<=', $now)
            ->update([
                'status' => Subscription::STATUS_EXPIRED,
                'ended_at' => $now,
                'cancel_at_period_end' => false,
                'updated_at' => $now,
            ]);

        $expiredCanceled = Subscription::query()
            ->whereNull('revoked_at')
            ->where('status', Subscription::STATUS_CANCELED)
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', $now)
            ->update([
                'status' => Subscription::STATUS_EXPIRED,
                'ended_at' => $now,
                'cancel_at_period_end' => false,
                'updated_at' => $now,
            ]);

        $syncedUsers = 0;
        User::query()
            ->where('role', 'user')
            ->chunkById(200, function ($users) use ($entitlements, &$syncedUsers): void {
                foreach ($users as $user) {
                    $before = $user->plan;
                    $after = $entitlements->syncUserPlanColumn($user);
                    if ($before !== $after) {
                        $syncedUsers++;
                    }
                }
            });

        $this->info("Expired {$expiredPastDue} past-due and {$expiredCanceled} canceled subscriptions; reconciled {$syncedUsers} user plan records.");

        return self::SUCCESS;
    }
}
