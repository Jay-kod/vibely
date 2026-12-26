<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Support\PremiumPlanConfiguration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class StripeWebhookProcessor
{
    public function __construct(private EntitlementService $entitlements)
    {
    }

    public function process(array $event): array
    {
        $eventId = (string) ($event['id'] ?? '');
        $eventType = (string) ($event['type'] ?? '');

        $webhookEvent = $this->claimEvent($eventId, $eventType, $event);

        if ($webhookEvent === null) {
            return [
                'status' => 'duplicate',
                'event_id' => $eventId,
                'event_type' => $eventType,
            ];
        }

        try {
            $result = DB::transaction(function () use ($eventType, $event): array {
                $object = $event['data']['object'] ?? [];
                if (! is_array($object)) {
                    return ['status' => 'ignored', 'reason' => 'missing_object'];
                }

                return match ($eventType) {
                    'checkout.session.completed' => $this->handleCheckoutSessionCompleted($object, false),
                    'checkout.session.async_payment_succeeded' => $this->handleCheckoutSessionCompleted($object, true),
                    'checkout.session.async_payment_failed' => $this->handleCheckoutSessionFailed($object, Payment::STATUS_FAILED),
                    'checkout.session.expired' => $this->handleCheckoutSessionFailed($object, Payment::STATUS_EXPIRED),
                    'invoice.paid', 'invoice.payment_succeeded' => $this->handleInvoicePaid($object),
                    'invoice.payment_failed' => $this->handleInvoicePaymentFailed($object),
                    'customer.subscription.updated' => $this->handleSubscriptionUpdated($object),
                    'customer.subscription.deleted' => $this->handleSubscriptionDeleted($object),
                    'charge.refunded' => $this->handleChargeRevoked($object, Payment::STATUS_REFUNDED, 'refund'),
                    'charge.dispute.created' => $this->handleDisputeCreated($object),
                    default => ['status' => 'ignored', 'reason' => 'unhandled_event'],
                };
            });

            $webhookEvent->forceFill([
                'status' => 'processed',
                'error' => null,
                'processed_at' => now(),
            ])->save();

            return [
                'event_id' => $eventId,
                'event_type' => $eventType,
                ...$result,
            ];
        } catch (Throwable $exception) {
            $webhookEvent->forceFill([
                'status' => 'failed',
                'error' => mb_substr($exception->getMessage(), 0, 1000),
            ])->save();

            throw $exception;
        }
    }

    private function claimEvent(string $eventId, string $eventType, array $payload): ?WebhookEvent
    {
        try {
            return WebhookEvent::create([
                'provider' => 'stripe',
                'provider_event_id' => $eventId,
                'event_type' => $eventType,
                'status' => 'processing',
                'payload' => $payload,
            ]);
        } catch (QueryException $exception) {
            $existing = WebhookEvent::query()
                ->where('provider', 'stripe')
                ->where('provider_event_id', $eventId)
                ->first();

            if (! $existing) {
                throw $exception;
            }

            if ($existing->status === 'failed') {
                $existing->forceFill([
                    'status' => 'processing',
                    'error' => null,
                ])->save();

                return $existing;
            }

            return null;
        }
    }

    private function handleCheckoutSessionCompleted(array $session, bool $forcePaid): array
    {
        $payment = $this->findPaymentForSession($session);
        $user = $payment?->user ?? $this->findUserFromObject($session);

        if (! $user) {
            return ['status' => 'ignored', 'reason' => 'user_not_found'];
        }

        $paymentStatus = strtolower((string) ($session['payment_status'] ?? ''));
        if (! $forcePaid && $paymentStatus !== 'paid') {
            if ($payment) {
                $metadata = $payment->metadata ?? [];
                $metadata['payment_status'] = $paymentStatus ?: 'unpaid';
                $payment->forceFill([
                    'status' => Payment::STATUS_PENDING,
                    'provider_checkout_session_id' => $payment->provider_checkout_session_id ?: ($session['id'] ?? null),
                    'metadata' => $metadata,
                ])->save();
            }

            return ['status' => 'pending_payment'];
        }

        if ($payment) {
            $sessionCurrency = strtoupper((string) ($session['currency'] ?? $payment->currency));
            if ($sessionCurrency !== strtoupper($payment->currency)) {
                $payment->forceFill([
                    'status' => Payment::STATUS_FAILED,
                    'failure_reason' => "Currency mismatch: expected {$payment->currency}, got {$sessionCurrency}.",
                ])->save();

                return ['status' => 'rejected', 'reason' => 'currency_mismatch'];
            }

            if (array_key_exists('amount_total', $session) && $session['amount_total'] !== null) {
                $amountTotal = (int) $session['amount_total'];
                if ($amountTotal !== (int) $payment->quoted_amount_cents) {
                    $payment->forceFill([
                        'status' => Payment::STATUS_FAILED,
                        'failure_reason' => "Amount mismatch: expected {$payment->quoted_amount_cents}, got {$amountTotal}.",
                    ])->save();

                    return ['status' => 'rejected', 'reason' => 'amount_mismatch'];
                }
            }
        }

        $customerId = (string) ($session['customer'] ?? $user->stripe_customer_id ?? '');
        if ($customerId !== '' && ! $user->stripe_customer_id) {
            $user->forceFill(['stripe_customer_id' => $customerId])->save();
        }

        $providerSubscriptionId = isset($session['subscription']) ? (string) $session['subscription'] : null;
        $periodStart = $this->timestampToCarbon($session['current_period_start'] ?? null) ?? now();
        $periodEnd = $this->timestampToCarbon($session['current_period_end'] ?? null) ?? $periodStart->copy()->addMonth();

        $currency = strtoupper((string) ($session['currency'] ?? $payment?->currency ?? 'USD'));
        $amountCents = (int) ($session['amount_total'] ?? $payment?->quoted_amount_cents ?? 0);

        $subscription = $this->upsertActiveSubscription(
            $user,
            $customerId !== '' ? $customerId : null,
            $providerSubscriptionId,
            $currency,
            $amountCents,
            $periodStart,
            $periodEnd
        );

        if ($payment) {
            $payment->forceFill([
                'subscription_id' => $subscription->id,
                'provider_checkout_session_id' => $payment->provider_checkout_session_id ?: ($session['id'] ?? null),
                'provider_payment_intent_id' => $session['payment_intent'] ?? $payment->provider_payment_intent_id,
                'provider_invoice_id' => $session['invoice'] ?? $payment->provider_invoice_id,
                'status' => Payment::STATUS_SUCCEEDED,
                'paid_at' => $payment->paid_at ?? now(),
                'failure_reason' => null,
            ])->save();
        } else {
            Payment::create([
                'user_id' => $user->id,
                'subscription_id' => $subscription->id,
                'provider' => 'stripe',
                'provider_checkout_session_id' => $session['id'] ?? null,
                'provider_payment_intent_id' => $session['payment_intent'] ?? null,
                'provider_invoice_id' => $session['invoice'] ?? null,
                'status' => Payment::STATUS_SUCCEEDED,
                'quoted_amount_cents' => $amountCents,
                'currency' => $currency,
                'billing_interval' => 'month',
                'paid_at' => now(),
            ]);
        }

        $this->entitlements->syncUserPlanColumn($user);

        return ['status' => 'activated', 'subscription_id' => $subscription->id];
    }

    private function handleCheckoutSessionFailed(array $session, string $status): array
    {
        $payment = $this->findPaymentForSession($session);

        if ($payment && $payment->status === Payment::STATUS_PENDING) {
            $payment->forceFill([
                'status' => $status,
                'failure_reason' => $status === Payment::STATUS_EXPIRED
                    ? 'Checkout session expired before payment completed.'
                    : 'Payment failed.',
            ])->save();
        }

        return ['status' => $status];
    }

    private function handleInvoicePaid(array $invoice): array
    {
        $subscription = $this->findSubscriptionFromInvoice($invoice);
        $user = $subscription?->user ?? $this->findUserFromObject($invoice);

        if (! $user) {
            return ['status' => 'ignored', 'reason' => 'user_not_found'];
        }

        $providerSubscriptionId = $this->extractSubscriptionIdFromInvoice($invoice);
        $customerId = (string) ($invoice['customer'] ?? $user->stripe_customer_id ?? '');
        if ($customerId !== '' && ! $user->stripe_customer_id) {
            $user->forceFill(['stripe_customer_id' => $customerId])->save();
        }

        $linePeriod = $invoice['lines']['data'][0]['period'] ?? [];
        $periodStart = $this->timestampToCarbon($linePeriod['start'] ?? $invoice['period_start'] ?? null) ?? now();
        $periodEnd = $this->timestampToCarbon($linePeriod['end'] ?? $invoice['period_end'] ?? null);
        if (! $periodEnd || ! $periodEnd->isAfter($periodStart)) {
            $periodEnd = $periodStart->copy()->addMonth();
        }

        $currency = strtoupper((string) ($invoice['currency'] ?? $subscription?->currency ?? 'USD'));
        $amountCents = (int) ($invoice['amount_paid'] ?? $invoice['total'] ?? $subscription?->amount_cents ?? 0);

        $subscription = $this->upsertActiveSubscription(
            $user,
            $customerId !== '' ? $customerId : null,
            $providerSubscriptionId,
            $currency,
            $amountCents,
            $periodStart,
            $periodEnd,
            $subscription
        );

        $invoiceId = isset($invoice['id']) ? (string) $invoice['id'] : null;
        $paymentIntentId = isset($invoice['payment_intent']) ? (string) $invoice['payment_intent'] : null;
        $chargeId = isset($invoice['charge']) ? (string) $invoice['charge'] : null;

        $payment = null;
        if ($invoiceId) {
            $payment = Payment::query()->where('provider_invoice_id', $invoiceId)->first();
        }
        if (! $payment && $paymentIntentId) {
            $payment = Payment::query()->where('provider_payment_intent_id', $paymentIntentId)->first();
        }

        if ($payment) {
            $payment->forceFill([
                'subscription_id' => $subscription->id,
                'provider_invoice_id' => $invoiceId ?? $payment->provider_invoice_id,
                'provider_payment_intent_id' => $paymentIntentId ?? $payment->provider_payment_intent_id,
                'provider_charge_id' => $chargeId ?? $payment->provider_charge_id,
                'status' => Payment::STATUS_SUCCEEDED,
                'paid_at' => $payment->paid_at ?? now(),
                'failure_reason' => null,
            ])->save();
        } else {
            Payment::create([
                'user_id' => $user->id,
                'subscription_id' => $subscription->id,
                'provider' => 'stripe',
                'provider_invoice_id' => $invoiceId,
                'provider_payment_intent_id' => $paymentIntentId,
                'provider_charge_id' => $chargeId,
                'status' => Payment::STATUS_SUCCEEDED,
                'quoted_amount_cents' => $amountCents,
                'currency' => $currency,
                'billing_interval' => $subscription->billing_interval,
                'paid_at' => now(),
            ]);
        }

        $this->entitlements->syncUserPlanColumn($user);

        return ['status' => 'renewed', 'subscription_id' => $subscription->id];
    }

    private function handleInvoicePaymentFailed(array $invoice): array
    {
        $subscription = $this->findSubscriptionFromInvoice($invoice);
        $user = $subscription?->user ?? $this->findUserFromObject($invoice);

        if (! $subscription || ! $user) {
            return ['status' => 'ignored', 'reason' => 'subscription_not_found'];
        }

        if ($subscription->revoked_at !== null) {
            return ['status' => 'ignored', 'reason' => 'already_revoked'];
        }

        $graceDays = (int) (PremiumPlanConfiguration::current()['grace_period_days'] ?? 3);

        // Preserve an existing grace deadline so repeated failed retries never extend it.
        $graceEndsAt = $subscription->grace_period_ends_at
            ?? ($graceDays > 0 ? now()->addDays($graceDays) : now());

        $subscription->forceFill([
            'status' => Subscription::STATUS_PAST_DUE,
            'grace_period_ends_at' => $graceEndsAt,
        ])->save();

        $invoiceId = isset($invoice['id']) ? (string) $invoice['id'] : null;
        $failureReason = (string) ($invoice['last_finalization_error']['message'] ?? 'Renewal payment failed.');

        if ($invoiceId) {
            Payment::updateOrCreate(
                ['provider_invoice_id' => $invoiceId],
                [
                    'user_id' => $user->id,
                    'subscription_id' => $subscription->id,
                    'provider' => 'stripe',
                    'provider_payment_intent_id' => $invoice['payment_intent'] ?? null,
                    'provider_charge_id' => $invoice['charge'] ?? null,
                    'status' => Payment::STATUS_FAILED,
                    'quoted_amount_cents' => (int) ($invoice['amount_due'] ?? $subscription->amount_cents ?? 0),
                    'currency' => strtoupper((string) ($invoice['currency'] ?? $subscription->currency ?? 'USD')),
                    'billing_interval' => $subscription->billing_interval,
                    'failure_reason' => mb_substr($failureReason, 0, 255),
                ]
            );
        }

        $this->entitlements->syncUserPlanColumn($user);

        return [
            'status' => 'past_due',
            'subscription_id' => $subscription->id,
            'grace_period_ends_at' => $graceEndsAt->toIso8601String(),
        ];
    }

    private function handleSubscriptionUpdated(array $subObject): array
    {
        $providerSubId = (string) ($subObject['id'] ?? '');
        if ($providerSubId === '') {
            return ['status' => 'ignored', 'reason' => 'missing_subscription_id'];
        }

        $subscription = Subscription::query()
            ->where('provider_subscription_id', $providerSubId)
            ->first();

        if (! $subscription) {
            return ['status' => 'ignored', 'reason' => 'subscription_not_found'];
        }

        if ($subscription->revoked_at !== null) {
            return ['status' => 'ignored', 'reason' => 'already_revoked'];
        }

        $stripeStatus = strtolower((string) ($subObject['status'] ?? $subscription->status));
        $graceDays = (int) (PremiumPlanConfiguration::current()['grace_period_days'] ?? 3);

        $mappedStatus = match ($stripeStatus) {
            'active', 'trialing' => Subscription::STATUS_ACTIVE,
            'past_due' => Subscription::STATUS_PAST_DUE,
            'canceled' => Subscription::STATUS_CANCELED,
            'unpaid' => Subscription::STATUS_UNPAID,
            default => $subscription->status,
        };

        $graceEndsAt = $subscription->grace_period_ends_at;
        if ($mappedStatus === Subscription::STATUS_ACTIVE) {
            $graceEndsAt = null;
        } elseif ($mappedStatus === Subscription::STATUS_PAST_DUE && ! $graceEndsAt) {
            $graceEndsAt = $graceDays > 0 ? now()->addDays($graceDays) : now();
        }

        $periodStart = $this->timestampToCarbon($subObject['current_period_start'] ?? null) ?? $subscription->current_period_start;
        $periodEnd = $this->timestampToCarbon($subObject['current_period_end'] ?? null) ?? $subscription->current_period_end;
        $canceledAt = $this->timestampToCarbon($subObject['canceled_at'] ?? null) ?? $subscription->canceled_at;
        $endedAt = $this->timestampToCarbon($subObject['ended_at'] ?? null) ?? $subscription->ended_at;

        $subscription->forceFill([
            'status' => $mappedStatus,
            'cancel_at_period_end' => (bool) ($subObject['cancel_at_period_end'] ?? $subscription->cancel_at_period_end),
            'canceled_at' => $canceledAt,
            'ended_at' => $endedAt,
            'current_period_start' => $periodStart,
            'current_period_end' => $periodEnd,
            'grace_period_ends_at' => $graceEndsAt,
        ])->save();

        $this->entitlements->syncUserPlanColumn($subscription->user);

        return ['status' => 'updated', 'subscription_id' => $subscription->id];
    }

    private function handleSubscriptionDeleted(array $subObject): array
    {
        $providerSubId = (string) ($subObject['id'] ?? '');
        if ($providerSubId === '') {
            return ['status' => 'ignored', 'reason' => 'missing_subscription_id'];
        }

        $subscription = Subscription::query()
            ->where('provider_subscription_id', $providerSubId)
            ->first();

        if (! $subscription) {
            return ['status' => 'ignored', 'reason' => 'subscription_not_found'];
        }

        $now = now();
        $subscription->forceFill([
            'status' => $subscription->revoked_at ? Subscription::STATUS_REVOKED : Subscription::STATUS_EXPIRED,
            'cancel_at_period_end' => false,
            'ended_at' => $now,
            'grace_period_ends_at' => null,
            'current_period_end' => $subscription->current_period_end && $subscription->current_period_end->isFuture()
                ? $now
                : $subscription->current_period_end,
        ])->save();

        $this->entitlements->syncUserPlanColumn($subscription->user);

        return ['status' => 'expired', 'subscription_id' => $subscription->id];
    }

    private function handleChargeRevoked(array $charge, string $paymentStatus, string $revokeReason): array
    {
        $chargeId = isset($charge['id']) ? (string) $charge['id'] : null;
        $paymentIntentId = isset($charge['payment_intent']) ? (string) $charge['payment_intent'] : null;
        $invoiceId = isset($charge['invoice']) ? (string) $charge['invoice'] : null;

        $payment = $this->findPaymentByIdentifiers($chargeId, $paymentIntentId, $invoiceId);
        $subscription = $payment?->subscription;

        if (! $subscription) {
            $user = $payment?->user ?? $this->findUserFromObject($charge);
            if ($user) {
                $subscription = $this->entitlements->activeSubscription($user)
                    ?? $this->entitlements->latestSubscription($user);
            }
        }

        if ($payment) {
            $payment->forceFill([
                'provider_charge_id' => $chargeId ?? $payment->provider_charge_id,
                'status' => $paymentStatus,
                'refunded_at' => now(),
                'failure_reason' => $revokeReason === 'chargeback'
                    ? 'Chargeback dispute opened.'
                    : 'Payment refunded.',
            ])->save();
        }

        if ($subscription) {
            $now = now();
            $subscription->forceFill([
                'status' => Subscription::STATUS_REVOKED,
                'revoked_at' => $now,
                'ended_at' => $now,
                'grace_period_ends_at' => null,
                'cancel_at_period_end' => false,
                'revoke_reason' => $revokeReason,
            ])->save();

            $this->entitlements->syncUserPlanColumn($subscription->user);
        }

        return [
            'status' => 'revoked',
            'reason' => $revokeReason,
            'subscription_id' => $subscription?->id,
        ];
    }

    private function handleDisputeCreated(array $dispute): array
    {
        return $this->handleChargeRevoked([
            'id' => $dispute['charge'] ?? null,
            'payment_intent' => $dispute['payment_intent'] ?? null,
            'customer' => $dispute['customer'] ?? null,
            'metadata' => $dispute['metadata'] ?? [],
        ], Payment::STATUS_DISPUTED, 'chargeback');
    }

    private function upsertActiveSubscription(
        User $user,
        ?string $customerId,
        ?string $providerSubscriptionId,
        string $currency,
        int $amountCents,
        Carbon $periodStart,
        Carbon $periodEnd,
        ?Subscription $existing = null
    ): Subscription {
        $subscription = $existing;

        if (! $subscription && $providerSubscriptionId) {
            $subscription = Subscription::query()
                ->where('provider_subscription_id', $providerSubscriptionId)
                ->first();
        }

        if (! $subscription) {
            $subscription = new Subscription([
                'user_id' => $user->id,
                'provider' => 'stripe',
                'plan_code' => 'premium',
                'billing_interval' => 'month',
            ]);
        }

        $subscription->forceFill([
            'user_id' => $user->id,
            'provider' => 'stripe',
            'provider_customer_id' => $customerId ?? $subscription->provider_customer_id,
            'provider_subscription_id' => $providerSubscriptionId ?? $subscription->provider_subscription_id,
            'status' => Subscription::STATUS_ACTIVE,
            'currency' => $currency,
            'amount_cents' => $amountCents > 0 ? $amountCents : $subscription->amount_cents,
            'current_period_start' => $periodStart,
            'current_period_end' => $periodEnd,
            'cancel_at_period_end' => false,
            'canceled_at' => null,
            'grace_period_ends_at' => null,
            'ended_at' => null,
            'revoked_at' => null,
            'revoke_reason' => null,
        ])->save();

        return $subscription;
    }

    private function findPaymentForSession(array $session): ?Payment
    {
        $sessionId = isset($session['id']) ? (string) $session['id'] : null;
        if ($sessionId) {
            $payment = Payment::query()->where('provider_checkout_session_id', $sessionId)->first();
            if ($payment) {
                return $payment;
            }
        }

        $paymentId = $session['metadata']['payment_id'] ?? $session['client_reference_id'] ?? null;
        if ($paymentId && ctype_digit((string) $paymentId)) {
            return Payment::query()->find((int) $paymentId);
        }

        return null;
    }

    private function findPaymentByIdentifiers(?string $chargeId, ?string $paymentIntentId, ?string $invoiceId): ?Payment
    {
        if ($chargeId) {
            $payment = Payment::query()->where('provider_charge_id', $chargeId)->first();
            if ($payment) {
                return $payment;
            }
        }

        if ($paymentIntentId) {
            $payment = Payment::query()->where('provider_payment_intent_id', $paymentIntentId)->first();
            if ($payment) {
                return $payment;
            }
        }

        if ($invoiceId) {
            return Payment::query()->where('provider_invoice_id', $invoiceId)->first();
        }

        return null;
    }

    private function findSubscriptionFromInvoice(array $invoice): ?Subscription
    {
        $providerSubId = $this->extractSubscriptionIdFromInvoice($invoice);

        if ($providerSubId) {
            $sub = Subscription::query()
                ->where('provider_subscription_id', $providerSubId)
                ->first();
            if ($sub) {
                return $sub;
            }
        }

        $customerId = isset($invoice['customer']) ? (string) $invoice['customer'] : null;
        if ($customerId) {
            return Subscription::query()
                ->where('provider_customer_id', $customerId)
                ->orderByDesc('id')
                ->first();
        }

        return null;
    }

    private function extractSubscriptionIdFromInvoice(array $invoice): ?string
    {
        if (! empty($invoice['subscription']) && is_string($invoice['subscription'])) {
            return $invoice['subscription'];
        }

        $parentSub = $invoice['parent']['subscription_details']['subscription'] ?? null;
        if (is_string($parentSub) && $parentSub !== '') {
            return $parentSub;
        }

        return null;
    }

    private function findUserFromObject(array $object): ?User
    {
        $userId = $object['metadata']['user_id']
            ?? $object['subscription_details']['metadata']['user_id']
            ?? null;

        if ($userId && ctype_digit((string) $userId)) {
            $user = User::query()->find((int) $userId);
            if ($user) {
                return $user;
            }
        }

        $customerId = isset($object['customer']) ? (string) $object['customer'] : null;
        if ($customerId) {
            return User::query()->where('stripe_customer_id', $customerId)->first();
        }

        return null;
    }

    private function timestampToCarbon(mixed $value): ?Carbon
    {
        if (is_numeric($value) && (int) $value > 0) {
            return Carbon::createFromTimestamp((int) $value);
        }

        return null;
    }
}
