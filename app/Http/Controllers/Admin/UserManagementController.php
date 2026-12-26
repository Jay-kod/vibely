<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UserManagementController extends Controller
{
    public function index(Request $request, EntitlementService $entitlements): Response
    {
        $query = User::where('role', 'user')
            ->with(['premiumGrants', 'subscriptions']);

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return Inertia::render('Admin/Users', [
            'users' => $query->latest()->paginate(20)->through(function (User $user) use ($entitlements): User {
                $entitlement = $entitlements->resolve($user);
                $user->setAttribute('email_verified', $user->hasVerifiedEmail());
                $user->setAttribute('plan', $entitlement['plan']);
                $user->setAttribute('entitlement_source', $entitlement['source']);
                $user->setAttribute('subscription_status', $entitlement['subscription']['status'] ?? null);
                $user->setAttribute('subscription_in_grace', (bool) ($entitlement['subscription']['in_grace_period'] ?? false));
                $user->setAttribute('subscription_canceling', (bool) ($entitlement['subscription']['cancel_at_period_end'] ?? false));

                return $user;
            }),
            'filters' => $request->only('search'),
        ]);
    }

    public function show(User $user, EntitlementService $entitlements): Response
    {
        $user->setAttribute('email_verified', $user->hasVerifiedEmail());
        $entitlement = $entitlements->resolve($user);

        return Inertia::render('Admin/UserDetail', [
            'user' => $user->load([
                'cards',
                'savedSongs',
                'premiumGrants' => fn ($q) => $q->with(['granter:id,name', 'revoker:id,name'])->latest('id')->limit(10),
                'subscriptions' => fn ($q) => $q->latest('id')->limit(10),
                'payments' => fn ($q) => $q->latest('id')->limit(15),
            ]),
            'cardCount' => $user->cards()->count(),
            'entitlement' => $entitlement,
        ]);
    }

    public function unverifyEmail(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            abort(403, 'Cannot change email verification for administrator accounts from here.');
        }

        if (! $user->hasVerifiedEmail()) {
            return redirect()->back()->with('success', "{$user->name} is already unverified.");
        }

        $user->forceFill([
            'email_verified_at' => null,
            'email_verification_code_hash' => null,
            'email_verification_code_expires_at' => null,
            'email_verification_code_sent_at' => null,
            'email_verification_code_attempts' => 0,
        ])->save();

        return redirect()->back()->with(
            'success',
            "{$user->name} is now unverified and can request a new verification code."
        );
    }

    public function suspend(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            abort(403, 'Cannot suspend admin accounts from here.');
        }

        $user->update(['is_suspended' => true]);

        return redirect()->back()->with('success', "User {$user->name} has been suspended.");
    }

    public function unsuspend(User $user): RedirectResponse
    {
        $user->update(['is_suspended' => false]);

        return redirect()->back()->with('success', "User {$user->name} has been unsuspended.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            abort(403, 'Cannot delete admin accounts from here.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }

    public function resetPassword(User $user): RedirectResponse
    {
        $newPassword = Str::random(12);
        $user->update(['password' => bcrypt($newPassword)]);

        return redirect()->back()->with('success', "Password reset. Temporary password: {$newPassword}");
    }

    public function updatePlan(Request $request, User $user, EntitlementService $entitlements): RedirectResponse
    {
        if ($user->isAdmin()) {
            abort(403, 'Cannot change plans for administrator accounts here.');
        }

        $validated = $request->validate([
            'plan' => ['required', 'in:free,premium'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['plan'] === 'premium') {
            $entitlements->grantManualPremium(
                $user,
                $request->user(),
                $validated['reason'] ?? 'Manually assigned by admin'
            );

            return redirect()->back()->with(
                'success',
                "Manual Premium access granted to {$user->name}."
            );
        }

        $entitlements->revokeManualPremium(
            $user,
            $request->user(),
            $validated['reason'] ?? 'Revoked by admin'
        );

        if ($entitlements->activeSubscription($user) !== null) {
            return redirect()->back()->with(
                'success',
                "Manual Premium grants revoked for {$user->name}. Note: they still have an active paid subscription."
            );
        }

        return redirect()->back()->with(
            'success',
            "{$user->name} is now on the free plan."
        );
    }

    public function grantManualPremium(Request $request, User $user, EntitlementService $entitlements): RedirectResponse
    {
        if ($user->isAdmin()) {
            abort(403, 'Cannot change plans for administrator accounts here.');
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $expiresAt = ! empty($validated['expires_at'])
            ? Carbon::parse($validated['expires_at'])
            : null;

        $entitlements->grantManualPremium(
            $user,
            $request->user(),
            $validated['reason'] ?? 'Manually granted by admin',
            $expiresAt
        );

        return redirect()->back()->with('success', "Manual Premium access granted to {$user->name}.");
    }

    public function revokeManualPremium(Request $request, User $user, EntitlementService $entitlements): RedirectResponse
    {
        if ($user->isAdmin()) {
            abort(403, 'Cannot change plans for administrator accounts here.');
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $entitlements->revokeManualPremium(
            $user,
            $request->user(),
            $validated['reason'] ?? 'Revoked by admin'
        );

        $message = $entitlements->activeSubscription($user) !== null
            ? "Manual grant revoked for {$user->name}. Their active paid subscription remains unaffected."
            : "Manual grant revoked for {$user->name}.";

        return redirect()->back()->with('success', $message);
    }
}
