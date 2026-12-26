<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\EntitlementService;
use App\Services\StripeClient;
use App\Support\PremiumPlanConfiguration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

class BillingController extends Controller
{
    public function index(Request $request, EntitlementService $entitlements): Response
    {
        $user = $request->user();
        $entitlement = $entitlements->resolve($user);

        $latestPayment = $user->payments()
            ->latest('id')
            ->first();

        return Inertia::render('User/Upgrade', [
            'plan' => $entitlement['plan'],
            'daily_card_limit' => $entitlement['daily_card_limit'],
            'daily_card_count' => $entitlement['daily_card_count'],
            'entitlement' => $entitlement,
            'premiumPlan' => PremiumPlanConfiguration::current(),
            'checkout_state' => $request->query('checkout'),
            'latest_payment' => $latestPayment ? [
                'id' => $latestPayment->id,
                'status' => $latestPayment->status,
                'currency' => $latestPayment->currency,
                'quoted_amount_cents' => $latestPayment->quoted_amount_cents,
                'paid_at' => $latestPayment->paid_at?->toIso8601String(),
                'failure_reason' => $latestPayment->failure_reason,
            ] : null,
        ]);
    }

    public function checkout(
        Request $request,
        EntitlementService $entitlements,
        StripeClient $stripe
    ): JsonResponse|SymfonyResponse {
        $user = $request->user();
        $config = PremiumPlanConfiguration::current();

        if (! $entitlements->isCheckoutAvailableFor($user)) {
            $message = 'Online checkout is not available for your account right now.';

            return $request->expectsJson()
                ? response()->json(['error' => $message], 403)
                : redirect()->route('user.upgrade')->with('error', $message);
        }

        if ($entitlements->activeSubscription($user) !== null) {
            $message = 'You already have an active Premium subscription.';

            return $request->expectsJson()
                ? response()->json(['error' => $message], 409)
                : redirect()->route('user.upgrade')->with('error', $message);
        }

        $quotedAmountCents = (int) ($config['price_amount_cents'] ?? 0);
        if ($quotedAmountCents <= 0 && empty($config['stripe_price_id'])) {
            $message = 'Premium pricing is not configured yet.';

            return $request->expectsJson()
                ? response()->json(['error' => $message], 422)
                : redirect()->route('user.upgrade')->with('error', $message);
        }

        $payment = Payment::create([
            'user_id' => $user->id,
            'provider' => 'stripe',
            'status' => Payment::STATUS_PENDING,
            'quoted_amount_cents' => $quotedAmountCents,
            'currency' => strtoupper((string) $config['currency']),
            'billing_interval' => 'month',
            'metadata' => [
                'stripe_price_id' => $config['stripe_price_id'],
                'price_label' => $config['price_label'],
            ],
        ]);

        $successUrl = route('user.upgrade', ['checkout' => 'success']) . '&session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl = route('user.upgrade', ['checkout' => 'cancelled']);

        try {
            $session = $stripe->createCheckoutSession($user, $payment, $config, $successUrl, $cancelUrl);
            $sessionId = (string) ($session['id'] ?? '');
            $checkoutUrl = (string) ($session['url'] ?? '');

            if ($sessionId === '' || $checkoutUrl === '') {
                throw new \RuntimeException('Stripe did not return a checkout session URL.');
            }

            $payment->forceFill([
                'provider_checkout_session_id' => $sessionId,
            ])->save();
        } catch (Throwable $exception) {
            $payment->forceFill([
                'status' => Payment::STATUS_FAILED,
                'failure_reason' => mb_substr($exception->getMessage(), 0, 255),
            ])->save();

            $message = 'Could not start Stripe checkout. Please try again shortly.';

            return $request->expectsJson()
                ? response()->json(['error' => $message], 502)
                : redirect()->route('user.upgrade')->with('error', $message);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'checkout_url' => $checkoutUrl,
                'payment_id' => $payment->id,
                'session_id' => $sessionId,
            ]);
        }

        return Inertia::location($checkoutUrl);
    }

    public function status(Request $request, EntitlementService $entitlements): JsonResponse
    {
        $user = $request->user();
        $entitlement = $entitlements->resolve($user);

        $pendingPayment = $user->payments()
            ->where('status', Payment::STATUS_PENDING)
            ->latest('id')
            ->first();

        $latestPayment = $user->payments()
            ->latest('id')
            ->first();

        return response()->json([
            'entitlement' => $entitlement,
            'pending_payment' => $pendingPayment ? [
                'id' => $pendingPayment->id,
                'status' => $pendingPayment->status,
                'currency' => $pendingPayment->currency,
                'quoted_amount_cents' => $pendingPayment->quoted_amount_cents,
                'created_at' => $pendingPayment->created_at?->toIso8601String(),
            ] : null,
            'latest_payment' => $latestPayment ? [
                'id' => $latestPayment->id,
                'status' => $latestPayment->status,
                'currency' => $latestPayment->currency,
                'quoted_amount_cents' => $latestPayment->quoted_amount_cents,
                'paid_at' => $latestPayment->paid_at?->toIso8601String(),
                'failure_reason' => $latestPayment->failure_reason,
            ] : null,
            'subscription' => $entitlement['subscription'],
        ]);
    }

    public function portal(Request $request, StripeClient $stripe): JsonResponse|SymfonyResponse
    {
        $user = $request->user();
        if (! $user->stripe_customer_id || ! $stripe->isConfigured()) {
            $message = 'No Stripe billing profile is available for your account.';

            return $request->expectsJson()
                ? response()->json(['error' => $message], 404)
                : redirect()->route('user.upgrade')->with('error', $message);
        }

        try {
            $session = $stripe->createBillingPortalSession(
                $user->stripe_customer_id,
                route('user.upgrade')
            );
            $url = (string) ($session['url'] ?? '');
            if ($url === '') {
                throw new \RuntimeException('Stripe did not return a billing portal URL.');
            }
        } catch (Throwable) {
            $message = 'Could not open the Stripe billing portal. Please try again shortly.';

            return $request->expectsJson()
                ? response()->json(['error' => $message], 502)
                : redirect()->route('user.upgrade')->with('error', $message);
        }

        return $request->expectsJson()
            ? response()->json(['portal_url' => $url])
            : Inertia::location($url);
    }

    public function cancel(
        Request $request,
        EntitlementService $entitlements,
        StripeClient $stripe
    ): RedirectResponse|JsonResponse {
        $user = $request->user();
        $subscription = $entitlements->activeSubscription($user);

        if (! $subscription || ! $subscription->provider_subscription_id) {
            $message = 'No active paid subscription was found to cancel.';

            return $request->expectsJson()
                ? response()->json(['error' => $message], 404)
                : redirect()->back()->with('error', $message);
        }

        try {
            $stripe->updateSubscription($subscription->provider_subscription_id, [
                'cancel_at_period_end' => true,
            ]);
        } catch (Throwable) {
            $message = 'Could not update your subscription in Stripe. Please try again shortly.';

            return $request->expectsJson()
                ? response()->json(['error' => $message], 502)
                : redirect()->back()->with('error', $message);
        }

        $subscription->forceFill([
            'cancel_at_period_end' => true,
            'canceled_at' => $subscription->canceled_at ?? now(),
        ])->save();

        $entitlements->syncUserPlanColumn($user);

        $message = 'Your subscription will cancel at the end of the current billing period. Your Premium access stays active until then.';

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'entitlement' => $entitlements->resolve($user)])
            : redirect()->back()->with('success', $message);
    }

    public function resume(
        Request $request,
        EntitlementService $entitlements,
        StripeClient $stripe
    ): RedirectResponse|JsonResponse {
        $user = $request->user();
        $subscription = $entitlements->activeSubscription($user);

        if (! $subscription || ! $subscription->provider_subscription_id || ! $subscription->cancel_at_period_end) {
            $message = 'There is no scheduled cancellation to resume.';

            return $request->expectsJson()
                ? response()->json(['error' => $message], 404)
                : redirect()->back()->with('error', $message);
        }

        try {
            $stripe->updateSubscription($subscription->provider_subscription_id, [
                'cancel_at_period_end' => false,
            ]);
        } catch (Throwable) {
            $message = 'Could not resume your subscription in Stripe. Please try again shortly.';

            return $request->expectsJson()
                ? response()->json(['error' => $message], 502)
                : redirect()->back()->with('error', $message);
        }

        $subscription->forceFill([
            'cancel_at_period_end' => false,
            'canceled_at' => null,
        ])->save();

        $entitlements->syncUserPlanColumn($user);

        $message = 'Your Premium subscription has been resumed.';

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'entitlement' => $entitlements->resolve($user)])
            : redirect()->back()->with('success', $message);
    }
}
