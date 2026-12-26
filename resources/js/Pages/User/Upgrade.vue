<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import dayjs from 'dayjs';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { confirmAction } from '@/Composables/useActionAlerts';

const props = defineProps({
    plan: String,
    daily_card_limit: Number,
    daily_card_count: Number,
    premiumPlan: {
        type: Object,
        required: true,
    },
    entitlement: {
        type: Object,
        default: null,
    },
    checkout_state: {
        type: String,
        default: null,
    },
    latest_payment: {
        type: Object,
        default: null,
    },
});

const liveEntitlement = ref(props.entitlement);
const livePayment = ref(props.latest_payment);
const checkoutLoading = ref(false);
const actionLoading = ref(false);
const billingError = ref('');
const pollingConfirmation = ref(false);
const confirmationTimedOut = ref(false);
let pollTimer = null;
let pollAttempts = 0;

const isPremium = computed(() => Boolean(liveEntitlement.value?.is_premium ?? props.plan === 'premium'));
const checkoutAvailable = computed(() => Boolean(liveEntitlement.value?.checkout_available));
const subscription = computed(() => liveEntitlement.value?.subscription || null);
const manualGrant = computed(() => liveEntitlement.value?.manual_grant || null);
const hasActivePaidSubscription = computed(() => Boolean(subscription.value?.is_active));

const subscriptionStatusLabel = computed(() => {
    if (!subscription.value) return '';
    if (subscription.value.status === 'revoked') return 'Revoked';
    if (subscription.value.status === 'past_due' && subscription.value.in_grace_period) return 'Past due (grace period)';
    if (subscription.value.status === 'active' && subscription.value.cancel_at_period_end) return 'Canceling at period end';
    if (subscription.value.status === 'active') return 'Active';
    if (subscription.value.status === 'canceled') return 'Canceled';
    if (subscription.value.status === 'expired') return 'Expired';
    return subscription.value.status;
});

const formatDate = (value) => (value ? dayjs(value).format('MMM D, YYYY') : '');

const startCheckout = async () => {
    checkoutLoading.value = true;
    billingError.value = '';
    try {
        const response = await axios.post(route('user.billing.checkout'));
        if (response.data?.checkout_url) {
            window.location.href = response.data.checkout_url;
            return;
        }
        billingError.value = 'Checkout URL was not returned. Please try again.';
    } catch (error) {
        billingError.value = error.response?.data?.error || 'Could not start checkout. Please try again.';
    } finally {
        checkoutLoading.value = false;
    }
};

const openPortal = async () => {
    actionLoading.value = true;
    billingError.value = '';
    try {
        const response = await axios.post(route('user.billing.portal'));
        if (response.data?.portal_url) {
            window.location.href = response.data.portal_url;
            return;
        }
        billingError.value = 'Could not open the billing portal.';
    } catch (error) {
        billingError.value = error.response?.data?.error || 'Could not open the billing portal.';
    } finally {
        actionLoading.value = false;
    }
};

const cancelSubscription = async () => {
    const confirmed = await confirmAction({
        title: 'Cancel at end of billing period?',
        message: 'You will keep Premium access until the end of your current paid period. Your cards, saved songs, and workspaces stay intact.',
        confirmLabel: 'Schedule cancellation',
        tone: 'danger',
    });
    if (!confirmed) return;

    actionLoading.value = true;
    billingError.value = '';
    try {
        const response = await axios.post(route('user.billing.cancel'));
        liveEntitlement.value = response.data.entitlement;
        router.reload({ only: ['auth', 'plan', 'entitlement', 'daily_card_limit'] });
    } catch (error) {
        billingError.value = error.response?.data?.error || 'Could not cancel subscription.';
    } finally {
        actionLoading.value = false;
    }
};

const resumeSubscription = async () => {
    actionLoading.value = true;
    billingError.value = '';
    try {
        const response = await axios.post(route('user.billing.resume'));
        liveEntitlement.value = response.data.entitlement;
        router.reload({ only: ['auth', 'plan', 'entitlement', 'daily_card_limit'] });
    } catch (error) {
        billingError.value = error.response?.data?.error || 'Could not resume subscription.';
    } finally {
        actionLoading.value = false;
    }
};

const pollBillingStatus = async () => {
    if (pollAttempts >= 15) {
        pollingConfirmation.value = false;
        confirmationTimedOut.value = true;
        return;
    }

    pollAttempts += 1;
    try {
        const response = await axios.get(route('user.billing.status'));
        liveEntitlement.value = response.data.entitlement;
        livePayment.value = response.data.latest_payment;

        if (response.data.entitlement?.is_premium) {
            pollingConfirmation.value = false;
            router.reload();
            return;
        }
    } catch {
        // Keep polling transiently until the limit is reached.
    }

    pollTimer = window.setTimeout(pollBillingStatus, 2000);
};

onMounted(() => {
    if (props.checkout_state === 'success' && !isPremium.value) {
        pollingConfirmation.value = true;
        pollBillingStatus();
    }
});

onBeforeUnmount(() => {
    if (pollTimer) {
        window.clearTimeout(pollTimer);
    }
});
</script>

<template>
    <Head title="Upgrade" />
    <AuthenticatedLayout>
        <template #header>Upgrade Vibely</template>

        <section class="mx-auto max-w-5xl">
            <div class="text-center">
                <p class="text-xs font-bold uppercase tracking-widest text-[var(--vibely-primary)]">Plans</p>
                <h1 class="mt-2 text-3xl sm:text-4xl font-black text-[var(--vibely-text)]">Choose your Vibely workflow</h1>
                <p class="mx-auto mt-3 max-w-xl text-sm text-[var(--vibely-text-muted)]">Continue creating music cards and connecting your favourite discovery tools.</p>
            </div>

            <div v-if="checkout_state === 'success' && pollingConfirmation" class="mt-6 rounded-xl border border-amber-500/35 bg-amber-500/10 p-4 text-sm text-amber-900 dark:text-amber-200">
                <p class="font-bold">Confirming your payment…</p>
                <p class="mt-1 text-xs leading-5 opacity-90">Returning from checkout does not unlock Premium on its own. We are waiting for Stripe’s signed webhook confirmation and will unlock your account automatically.</p>
            </div>
            <div v-else-if="checkout_state === 'success' && confirmationTimedOut && !isPremium" class="mt-6 rounded-xl border border-amber-500/35 bg-amber-500/10 p-4 text-sm text-amber-900 dark:text-amber-200">
                <p class="font-bold">Payment confirmation is still pending</p>
                <p class="mt-1 text-xs leading-5 opacity-90">If your payment method settles asynchronously, Premium will unlock automatically once Stripe confirms payment. Refresh this page shortly to check again.</p>
            </div>
            <div v-else-if="checkout_state === 'cancelled'" class="mt-6 rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-4 text-sm text-[var(--vibely-text-muted)]">
                <p class="font-bold text-[var(--vibely-text)]">Checkout was cancelled</p>
                <p class="mt-1 text-xs">No payment was completed and your current access level has not changed.</p>
            </div>

            <div v-if="billingError" class="mt-4 rounded-xl border border-red-500/35 bg-red-500/10 p-3 text-sm font-medium text-red-700 dark:text-red-300">
                {{ billingError }}
            </div>

            <div class="mt-8 grid md:grid-cols-2 gap-5">
                <article class="vibely-panel p-6">
                    <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">Free</p>
                    <p class="mt-3 text-3xl font-black text-[var(--vibely-text)]">$0</p>
                    <p class="mt-2 text-sm text-[var(--vibely-text-muted)]">{{ !isPremium ? 'Current plan' : 'Available plan' }}</p>
                    <ul class="mt-5 space-y-3 text-sm text-[var(--vibely-text-muted)]">
                        <li>✓ Music discovery &amp; saved songs</li>
                        <li>✓ SongCard Studio &amp; fallback captions</li>
                        <li>✓ Personal Spotify connection &amp; single-playlist editing</li>
                        <li>✓ {{ premiumPlan.free_daily_card_limit || daily_card_limit }} cards per day</li>
                    </ul>
                </article>

                <article v-if="premiumPlan.visible || isPremium" class="vibely-panel border-[var(--vibely-primary)] p-6">
                    <p class="text-xs font-bold uppercase text-[var(--vibely-primary)]">Premium</p>
                    <p class="mt-3 text-2xl font-black text-[var(--vibely-text)] sm:text-3xl">
                        {{ isPremium ? 'Your Premium plan is active' : 'Premium access' }}
                    </p>
                    <p class="mt-2 text-sm text-[var(--vibely-text-muted)]">{{ premiumPlan.description }}</p>
                    <p class="mt-3 text-lg font-bold text-[var(--vibely-text)] sm:text-xl">
                        {{ premiumPlan.price_label || 'Pricing available on request' }}
                    </p>
                    <ul class="mt-5 space-y-3 text-sm text-[var(--vibely-text-muted)]">
                        <li>✓ {{ premiumPlan.premium_daily_card_limit || 100 }} cards per day</li>
                        <li v-for="feature in premiumPlan.features" :key="feature">✓ {{ feature }}</li>
                    </ul>

                    <div v-if="hasActivePaidSubscription" class="mt-6 space-y-3 rounded-xl border border-[var(--vibely-primary)]/40 bg-[var(--vibely-surface-alt)] p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-bold text-[var(--vibely-text)]">Paid subscription</p>
                            <span class="rounded-full bg-[var(--vibely-primary)]/15 px-2.5 py-0.5 text-xs font-bold text-[var(--vibely-primary)]">
                                {{ subscriptionStatusLabel }}
                            </span>
                        </div>
                        <p v-if="subscription.in_grace_period && subscription.grace_period_ends_at" class="text-xs text-amber-700 dark:text-amber-300">
                            Renewal failed. Please update your payment method before <strong>{{ formatDate(subscription.grace_period_ends_at) }}</strong> to avoid losing access.
                        </p>
                        <p v-else-if="subscription.cancel_at_period_end && subscription.current_period_end" class="text-xs text-[var(--vibely-text-muted)]">
                            Scheduled to end on <strong>{{ formatDate(subscription.current_period_end) }}</strong>.
                        </p>
                        <p v-else-if="subscription.current_period_end" class="text-xs text-[var(--vibely-text-muted)]">
                            Current period ends on <strong>{{ formatDate(subscription.current_period_end) }}</strong>.
                        </p>

                        <div class="flex flex-wrap gap-2 pt-1">
                            <button
                                v-if="checkoutAvailable"
                                type="button"
                                :disabled="actionLoading"
                                @click="openPortal"
                                class="rounded-lg border border-[var(--vibely-border)] px-3 py-2 text-xs font-bold text-[var(--vibely-text)] disabled:opacity-50"
                            >
                                Manage billing in Stripe
                            </button>
                            <button
                                v-if="!subscription.cancel_at_period_end"
                                type="button"
                                :disabled="actionLoading"
                                @click="cancelSubscription"
                                class="rounded-lg border border-red-400/50 px-3 py-2 text-xs font-bold text-red-600 dark:text-red-300 disabled:opacity-50"
                            >
                                Cancel at period end
                            </button>
                            <button
                                v-else
                                type="button"
                                :disabled="actionLoading"
                                @click="resumeSubscription"
                                class="vibely-primary-button px-3 py-2 text-xs disabled:opacity-50"
                            >
                                Resume subscription
                            </button>
                        </div>
                    </div>

                    <div v-else-if="manualGrant" class="mt-6 rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-4">
                        <p class="text-sm font-bold text-[var(--vibely-text)]">Admin-granted Premium access</p>
                        <p class="mt-1 text-xs leading-5 text-[var(--vibely-text-muted)]">
                            Your access is currently granted manually by our team<span v-if="manualGrant.expires_at"> until {{ formatDate(manualGrant.expires_at) }}</span>.
                        </p>
                    </div>

                    <div v-else-if="checkoutAvailable" class="mt-6 rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-4">
                        <p v-if="subscription?.status === 'revoked'" class="mb-2 text-xs font-semibold text-red-600 dark:text-red-300">
                            Your previous subscription was revoked ({{ subscription.revoke_reason || 'billing event' }}).
                        </p>
                        <p v-else-if="subscription?.status === 'expired'" class="mb-2 text-xs font-semibold text-[var(--vibely-text-muted)]">
                            Your previous subscription has ended. Subscribe again anytime to restore Premium.
                        </p>
                        <p class="text-sm font-bold text-[var(--vibely-text)]">Monthly subscription via Stripe</p>
                        <p class="mt-1 text-xs leading-5 text-[var(--vibely-text-muted)]">
                            Cancel anytime — access stays active until the end of your paid period. Failed renewals include a {{ premiumPlan.grace_period_days ?? 3 }}-day grace period.
                        </p>
                        <button
                            type="button"
                            :disabled="checkoutLoading"
                            @click="startCheckout"
                            class="vibely-primary-button mt-4 inline-flex w-full justify-center px-4 py-2.5 text-sm disabled:opacity-50"
                        >
                            {{ checkoutLoading ? 'Redirecting to Stripe…' : 'Upgrade to Premium' }}
                        </button>
                    </div>

                    <div v-else class="mt-6 rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-4">
                        <p class="text-sm font-bold text-[var(--vibely-text)]">Online checkout is not available yet</p>
                        <p class="mt-1 text-sm leading-6 text-[var(--vibely-text-muted)]">
                            Premium access is arranged manually. Contact us to ask about getting access.
                        </p>
                        <Link
                            v-if="!isPremium"
                            :href="route('contact.index')"
                            class="vibely-primary-button mt-4 inline-flex px-4 py-2.5 text-sm"
                        >
                            Contact us about Premium
                        </Link>
                    </div>

                    <p v-if="livePayment && livePayment.status === 'failed'" class="mt-3 text-xs text-red-600 dark:text-red-300">
                        Last payment failed: {{ livePayment.failure_reason || 'Please try again.' }}
                    </p>
                </article>
            </div>
            <p
                v-if="!premiumPlan.visible && !isPremium"
                class="mt-6 text-center text-sm text-[var(--vibely-text-muted)]"
            >
                Premium is not currently displayed on this page.
            </p>
        </section>
    </AuthenticatedLayout>
</template>
