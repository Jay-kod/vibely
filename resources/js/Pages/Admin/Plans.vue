<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    plan: {
        type: Object,
        required: true,
    },
    stripeReadiness: {
        type: Object,
        default: () => ({}),
    },
});

const form = useForm({
    visible: props.plan.visible,
    price_amount: props.plan.price_amount,
    currency: props.plan.currency,
    billing_period: props.plan.billing_period,
    description: props.plan.description,
    features: [...props.plan.features],
    premium_daily_card_limit: props.plan.premium_daily_card_limit ?? 100,
    grace_period_days: props.plan.grace_period_days ?? 3,
    rollout_mode: props.plan.rollout_mode ?? 'off',
    beta_emails: props.plan.beta_emails_text ?? '',
    stripe_price_id: props.plan.stripe_price_id ?? '',
});

const save = () => form.put(route('admin.plans.update'), { preserveScroll: true });

const addFeature = () => {
    if (form.features.length < 8) form.features.push('');
};

const removeFeature = (index) => {
    if (form.features.length > 1) form.features.splice(index, 1);
};
</script>

<template>
    <Head title="Plans & Billing" />

    <AdminLayout>
        <template #header>Plans &amp; Billing</template>

        <form @submit.prevent="save" class="mx-auto max-w-5xl space-y-6">
            <section class="vibely-panel border border-amber-500/25 bg-amber-500/5 p-5 sm:p-6">
                <h1 class="text-xl font-black text-[var(--vibely-text)]">Premium plan settings</h1>
                <p class="mt-2 text-sm leading-6 text-[var(--vibely-text-muted)]">
                    These settings control how Premium is presented on the pricing and upgrade pages.
                    Checkout is not configured, so purchases are unavailable and Premium access must still
                    be assigned manually from a user’s admin profile.
                </p>
            </section>

            <section class="vibely-panel space-y-5 p-5 sm:p-6">
                <div>
                    <h2 class="text-lg font-black text-[var(--vibely-text)]">Plan display</h2>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                        Hiding this plan affects its public display only; it does not change existing users’ access.
                    </p>
                </div>

                <label class="block text-sm font-bold text-[var(--vibely-text-muted)]">
                    Premium plan visibility
                    <select
                        v-model="form.visible"
                        class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)] sm:max-w-sm"
                    >
                        <option :value="true">Visible on pricing and upgrade pages</option>
                        <option :value="false">Hidden from pricing and upgrade pages</option>
                    </select>
                    <InputError :message="form.errors.visible" class="mt-2" />
                </label>

                <label class="block text-sm font-bold text-[var(--vibely-text-muted)]">
                    Description
                    <input
                        v-model="form.description"
                        maxlength="200"
                        class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"
                    />
                    <InputError :message="form.errors.description" class="mt-2" />
                </label>
            </section>

            <section class="vibely-panel space-y-5 p-5 sm:p-6">
                <div>
                    <h2 class="text-lg font-black text-[var(--vibely-text)]">Displayed pricing</h2>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                        A displayed price does not enable checkout or charge customers.
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Price amount
                        <input
                            v-model="form.price_amount"
                            type="number"
                            min="0"
                            max="1000000"
                            step="0.01"
                            placeholder="Not set"
                            class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"
                        />
                        <InputError :message="form.errors.price_amount" class="mt-2" />
                    </label>

                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Currency code
                        <input
                            v-model="form.currency"
                            maxlength="3"
                            placeholder="USD"
                            class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] uppercase text-[var(--vibely-text)]"
                        />
                        <InputError :message="form.errors.currency" class="mt-2" />
                    </label>

                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Billing interval
                        <select
                            v-model="form.billing_period"
                            class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"
                        >
                            <option value="monthly">Monthly</option>
                            <option value="yearly">Yearly</option>
                            <option value="one_time">One-time</option>
                        </select>
                        <InputError :message="form.errors.billing_period" class="mt-2" />
                    </label>
                </div>
            </section>

            <section class="vibely-panel space-y-5 p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-black text-[var(--vibely-text)]">Displayed benefits</h2>
                        <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                            These are plan descriptions, not access-control rules. Add up to eight.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="vibely-secondary-button px-3 py-2 text-sm"
                        :disabled="form.features.length >= 8"
                        @click="addFeature"
                    >
                        Add benefit
                    </button>
                </div>

                <div
                    v-for="(feature, index) in form.features"
                    :key="index"
                    class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_auto]"
                >
                    <div>
                        <input
                            v-model="form.features[index]"
                            maxlength="120"
                            :aria-label="`Premium benefit ${index + 1}`"
                            class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"
                        />
                        <InputError :message="form.errors[`features.${index}`]" class="mt-2" />
                    </div>
                    <button
                        type="button"
                        class="rounded-lg border border-red-500/30 px-3 py-2 text-sm font-bold text-red-600 disabled:opacity-40 dark:text-red-300"
                        :disabled="form.features.length <= 1"
                        @click="removeFeature(index)"
                    >
                        Remove
                    </button>
                </div>
                <InputError :message="form.errors.features" />
            </section>

            <section class="vibely-panel space-y-5 p-5 sm:p-6">
                <div>
                    <h2 class="text-lg font-black text-[var(--vibely-text)]">Entitlements, Grace Period &amp; Rollout</h2>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                        Control daily limits, failed-renewal grace days, and gradual rollout of Premium locks and Stripe Checkout.
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Premium daily card limit
                        <input
                            v-model.number="form.premium_daily_card_limit"
                            type="number"
                            min="1"
                            max="10000"
                            class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"
                        />
                        <InputError :message="form.errors.premium_daily_card_limit" class="mt-2" />
                    </label>

                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Grace period (days)
                        <input
                            v-model.number="form.grace_period_days"
                            type="number"
                            min="0"
                            max="30"
                            class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"
                        />
                        <InputError :message="form.errors.grace_period_days" class="mt-2" />
                    </label>

                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Rollout mode
                        <select
                            v-model="form.rollout_mode"
                            class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"
                        >
                            <option value="off">Off (no locks or checkout)</option>
                            <option value="beta">Beta (allowlisted emails only)</option>
                            <option value="everyone">Everyone (enforced for all users)</option>
                        </select>
                        <InputError :message="form.errors.rollout_mode" class="mt-2" />
                    </label>
                </div>

                <label v-if="form.rollout_mode === 'beta'" class="block text-sm font-bold text-[var(--vibely-text-muted)]">
                    Beta allowlist emails (one per line or comma-separated)
                    <textarea
                        v-model="form.beta_emails"
                        rows="4"
                        placeholder="beta1@example.com&#10;beta2@example.com"
                        class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"
                    ></textarea>
                    <InputError :message="form.errors.beta_emails" class="mt-2" />
                </label>

                <label class="block text-sm font-bold text-[var(--vibely-text-muted)]">
                    Stripe Price ID (optional override)
                    <input
                        v-model="form.stripe_price_id"
                        maxlength="100"
                        placeholder="price_..."
                        class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)] sm:max-w-md"
                    />
                    <InputError :message="form.errors.stripe_price_id" class="mt-2" />
                </label>

                <div class="rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-4 text-xs space-y-1.5">
                    <p class="font-bold text-[var(--vibely-text)]">Stripe integration readiness</p>
                    <p class="text-[var(--vibely-text-muted)]">
                        Secret key: <strong :class="stripeReadiness.secret_configured ? 'text-emerald-600' : 'text-amber-600'">{{ stripeReadiness.secret_configured ? 'Configured' : 'Missing' }}</strong>
                        · Webhook secret: <strong :class="stripeReadiness.webhook_secret_configured ? 'text-emerald-600' : 'text-amber-600'">{{ stripeReadiness.webhook_secret_configured ? 'Configured' : 'Missing' }}</strong>
                        · Price ID: <strong>{{ stripeReadiness.price_id_configured ? 'Configured' : 'Using inline amount' }}</strong>
                    </p>
                    <p v-if="stripeReadiness.webhook_url" class="text-[var(--vibely-text-muted)]">
                        Webhook URL: <code class="rounded bg-black/5 px-1.5 py-0.5 dark:bg-white/10">{{ stripeReadiness.webhook_url }}</code>
                    </p>
                </div>
            </section>

            <button
                type="submit"
                class="vibely-primary-button px-6 py-3"
                :disabled="form.processing"
            >
                {{ form.processing ? 'Saving…' : 'Save Premium settings' }}
            </button>
        </form>
    </AdminLayout>
</template>
