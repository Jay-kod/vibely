<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import dayjs from 'dayjs';
import { confirmAction } from '@/Composables/useActionAlerts';

const props = defineProps({
    user: Object,
    cardCount: Number,
    entitlement: {
        type: Object,
        default: null,
    },
});

const grantForm = useForm({
    reason: '',
    expires_at: '',
});

const grantManualAccess = () => {
    grantForm.post(route('admin.users.manual-grant.store', props.user.id), {
        preserveScroll: true,
        onSuccess: () => grantForm.reset(),
    });
};

const revokeManualAccess = async () => {
    const confirmed = await confirmAction({
        title: 'Revoke manual Premium grant?',
        message: `This revokes any admin-granted Premium access for ${props.user.name}. Paid subscriptions are not affected.`,
        confirmLabel: 'Revoke manual grant',
        tone: 'danger',
    });
    if (!confirmed) return;

    router.delete(route('admin.users.manual-grant.destroy', props.user.id), { preserveScroll: true });
};

const formatMoney = (cents, currency = 'USD') => `${currency} ${(Number(cents || 0) / 100).toFixed(2)}`;

const toggleSuspension = async () => {
    const action = props.user.is_suspended ? 'unsuspend' : 'suspend';
    const confirmed = await confirmAction({
        title: `${action === 'suspend' ? 'Suspend' : 'Unsuspend'} user?`,
        message: action === 'suspend'
            ? `${props.user.name} will lose access until an administrator unsuspends the account.`
            : `${props.user.name} will be able to access the account again.`,
        confirmLabel: action === 'suspend' ? 'Suspend user' : 'Unsuspend user',
        tone: action === 'suspend' ? 'danger' : 'primary',
    });
    if (!confirmed) return;

    router.put(route(`admin.users.${action}`, props.user.id), {}, { preserveScroll: true });
};

const resetPassword = async () => {
    const confirmed = await confirmAction({
        title: "Reset this user's password?",
        message: 'A new temporary password will be generated and the current password will stop working.',
        confirmLabel: 'Reset password',
    });
    if (!confirmed) return;

    router.put(route('admin.users.reset-password', props.user.id), {}, { preserveScroll: true });
};

const deleteUser = async () => {
    const confirmed = await confirmAction({
        title: 'Delete this user?',
        message: `This permanently deletes ${props.user.name} and all of their cards. This action cannot be undone.`,
        confirmLabel: 'Delete user',
    });
    if (!confirmed) return;

    router.delete(route('admin.users.destroy', props.user.id));
};

const updatePlan = async (plan) => {
    if (plan === props.user.plan) return;
    const confirmed = await confirmAction({
        title: "Change this user's plan?",
        message: `This changes ${props.user.name} from ${props.user.plan} to ${plan}.`,
        confirmLabel: 'Change plan',
        tone: 'primary',
    });
    if (!confirmed) return;

    router.put(route('admin.users.plan', props.user.id), { plan }, { preserveScroll: true });
};

const unverifyEmail = async () => {
    const confirmed = await confirmAction({
        title: 'Require email verification again?',
        message: `${props.user.name} will become unverified. Their current code will be invalidated, and they can request a new code from the verification page.`,
        confirmLabel: 'Reset verification',
        tone: 'danger',
    });
    if (!confirmed) return;

    router.put(route('admin.users.unverify-email', props.user.id), {}, { preserveScroll: true });
};
</script>

<template>
    <Head :title="`${user.name} - User Profile`" />

    <AdminLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    <Link :href="route('admin.users.index')" class="text-brand hover:underline">Users</Link>
                    <span class="text-gray-400 mx-2">/</span>
                    {{ user.name }}
                </h2>
                
                <span v-if="user.is_suspended" class="bg-red-100 text-red-800 text-sm font-bold px-3 py-1 rounded-full uppercase tracking-wide border border-red-200">
                    Suspended
                </span>
            </div>
        </template>

        <div class="pb-8">
            <div class="max-w-7xl mx-auto space-y-6">
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    
                    <!-- Left: Profile Info -->
                    <div class="md:col-span-1 space-y-6">
                        <div class="vibely-panel p-6">
                            <div class="w-20 h-20 bg-brand/10 text-brand rounded-full flex items-center justify-center text-3xl font-black mb-4 mx-auto border-4 border-white shadow-sm">
                                {{ user.name.charAt(0).toUpperCase() }}
                            </div>
                            <h3 class="text-xl font-bold text-center text-gray-900">{{ user.name }}</h3>
                            <p class="text-sm text-center text-gray-500 mb-6">{{ user.email }}</p>

                            <div class="space-y-3">
                                <div class="flex justify-between border-b border-gray-50 pb-2">
                                    <span class="text-sm text-gray-500">Effective Plan</span>
                                    <span class="text-sm font-bold capitalize">{{ entitlement?.plan || user.plan }}</span>
                                </div>
                                <div class="flex justify-between border-b border-gray-50 pb-2">
                                    <span class="text-sm text-gray-500">Access Source</span>
                                    <span class="text-sm font-bold capitalize">{{ entitlement?.source || 'none' }}</span>
                                </div>
                                <div class="flex justify-between border-b border-gray-50 pb-2">
                                    <span class="text-sm text-gray-500">Joined</span>
                                    <span class="text-sm font-medium">{{ dayjs(user.created_at).format('MMM D, YYYY') }}</span>
                                </div>
                                <div class="flex items-center justify-between border-b border-gray-50 pb-2">
                                    <span class="text-sm text-gray-500">Email verification</span>
                                    <span
                                        class="rounded-full px-2 py-1 text-xs font-bold"
                                        :class="user.email_verified ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-800'"
                                    >
                                        {{ user.email_verified ? 'Verified' : 'Unverified' }}
                                    </span>
                                </div>
                                <div v-if="user.email_verified_at" class="flex justify-between border-b border-gray-50 pb-2">
                                    <span class="text-sm text-gray-500">Verified on</span>
                                    <span class="text-sm font-medium">{{ dayjs(user.email_verified_at).format('MMM D, YYYY') }}</span>
                                </div>
                                <div class="flex justify-between pb-2">
                                    <span class="text-sm text-gray-500">Total Cards</span>
                                    <span class="text-sm font-bold">{{ cardCount }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="vibely-panel p-6">
                            <h4 class="text-sm font-bold text-gray-900 uppercase tracking-wide mb-4">Admin Actions</h4>
                            
                            <div class="space-y-3">
                                <div class="rounded-xl border border-[var(--vibely-border)] p-3 space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <div class="text-sm font-bold text-[var(--vibely-text)]">Manual Premium Grant</div>
                                        <span
                                            class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase"
                                            :class="entitlement?.manual_grant ? 'bg-indigo-100 text-indigo-800' : 'bg-gray-100 text-gray-600'"
                                        >
                                            {{ entitlement?.manual_grant ? 'Active' : 'None' }}
                                        </span>
                                    </div>
                                    <p v-if="entitlement?.manual_grant" class="text-xs text-[var(--vibely-text-muted)]">
                                        {{ entitlement.manual_grant.reason || 'Granted by admin' }}
                                        <span v-if="entitlement.manual_grant.expires_at"> · Expires {{ dayjs(entitlement.manual_grant.expires_at).format('MMM D, YYYY') }}</span>
                                    </p>
                                    <form class="space-y-2" @submit.prevent="grantManualAccess">
                                        <input v-model="grantForm.reason" maxlength="255" placeholder="Reason (optional)" class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-2.5 py-1.5 text-xs text-[var(--vibely-text)]" />
                                        <input v-model="grantForm.expires_at" type="date" class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-2.5 py-1.5 text-xs text-[var(--vibely-text)]" />
                                        <button type="submit" :disabled="grantForm.processing" class="w-full rounded-lg bg-[var(--vibely-primary)] px-3 py-2 text-xs font-bold text-black disabled:opacity-50">
                                            Grant manual Premium
                                        </button>
                                    </form>
                                    <button
                                        v-if="entitlement?.manual_grant"
                                        type="button"
                                        @click="revokeManualAccess"
                                        class="w-full rounded-lg border border-red-300 px-3 py-1.5 text-xs font-bold text-red-600 hover:bg-red-50"
                                    >
                                        Revoke manual grant
                                    </button>
                                    <p class="text-[11px] text-[var(--vibely-text-muted)]">Manual grants are tracked separately from paid Stripe subscriptions.</p>
                                </div>
                                <button
                                    v-if="user.email_verified && user.role === 'user'"
                                    type="button"
                                    @click="unverifyEmail"
                                    class="w-full rounded-xl border border-amber-200 px-4 py-3 text-left transition-colors hover:bg-amber-50"
                                >
                                    <div class="font-bold text-amber-700">Require email verification</div>
                                    <div class="text-xs text-amber-600/70">Invalidate this verification and require a new code</div>
                                </button>
                                <div v-else-if="!user.email_verified" class="rounded-xl border border-[var(--vibely-border)] p-3 text-xs leading-5 text-[var(--vibely-text-muted)]">
                                    This account is unverified. The user can request a new code from their verification page.
                                </div>
                                <button @click="resetPassword" class="w-full text-left px-4 py-3 rounded-xl border border-gray-200 hover:bg-gray-50 transition-colors">
                                    <div class="font-bold text-gray-900">Reset Password</div>
                                    <div class="text-xs text-gray-500">Generates a temporary password</div>
                                </button>
                                
                                <button @click="toggleSuspension" class="w-full text-left px-4 py-3 rounded-xl border" :class="user.is_suspended ? 'border-green-200 hover:bg-green-50' : 'border-amber-200 hover:bg-amber-50'">
                                    <div class="font-bold" :class="user.is_suspended ? 'text-green-700' : 'text-amber-700'">
                                        {{ user.is_suspended ? 'Unsuspend Account' : 'Suspend Account' }}
                                    </div>
                                    <div class="text-xs" :class="user.is_suspended ? 'text-green-600/70' : 'text-amber-600/70'">
                                        {{ user.is_suspended ? 'Restore access to the platform' : 'Temporarily disable login access' }}
                                    </div>
                                </button>
                                
                                <button @click="deleteUser" class="w-full text-left px-4 py-3 rounded-xl border border-red-200 hover:bg-red-50 transition-colors">
                                    <div class="font-bold text-red-700">Delete Account</div>
                                    <div class="text-xs text-red-600/70">Permanently erase user and data</div>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Billing & User Data -->
                    <div class="md:col-span-2 space-y-6">
                        <div class="vibely-panel p-6">
                            <h3 class="text-lg font-bold text-[var(--vibely-text)] mb-4">Paid Subscription</h3>
                            <div v-if="entitlement?.subscription" class="rounded-xl border border-[var(--vibely-border)] p-4 text-sm space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-bold text-[var(--vibely-text)] capitalize">{{ entitlement.subscription.provider }} · {{ entitlement.subscription.billing_interval }}</span>
                                    <span
                                        class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase"
                                        :class="entitlement.subscription.status === 'revoked' ? 'bg-red-100 text-red-700' : (entitlement.subscription.in_grace_period ? 'bg-amber-100 text-amber-800' : (entitlement.subscription.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700'))"
                                    >
                                        {{ entitlement.subscription.status }}
                                    </span>
                                </div>
                                <div class="grid sm:grid-cols-2 gap-2 text-xs text-[var(--vibely-text-muted)]">
                                    <div>Amount: <strong>{{ formatMoney(entitlement.subscription.amount_cents, entitlement.subscription.currency) }}</strong></div>
                                    <div v-if="entitlement.subscription.current_period_end">Period ends: <strong>{{ dayjs(entitlement.subscription.current_period_end).format('MMM D, YYYY') }}</strong></div>
                                    <div v-if="entitlement.subscription.cancel_at_period_end" class="text-amber-700 font-semibold">Scheduled to cancel at period end</div>
                                    <div v-if="entitlement.subscription.grace_period_ends_at" class="text-amber-700 font-semibold">Grace ends: {{ dayjs(entitlement.subscription.grace_period_ends_at).format('MMM D, YYYY') }}</div>
                                    <div v-if="entitlement.subscription.revoked_at" class="text-red-700 font-semibold">Revoked: {{ entitlement.subscription.revoke_reason || 'billing event' }}</div>
                                </div>
                            </div>
                            <div v-else class="text-sm text-[var(--vibely-text-muted)]">No paid subscription recorded for this user.</div>

                            <h4 class="text-sm font-bold text-[var(--vibely-text)] mt-6 mb-3">Recent Payments</h4>
                            <div v-if="user.payments?.length" class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead>
                                        <tr class="border-b border-[var(--vibely-border)] text-[var(--vibely-text-muted)] uppercase">
                                            <th class="py-2 pr-3">Date</th>
                                            <th class="py-2 pr-3">Amount</th>
                                            <th class="py-2 pr-3">Status</th>
                                            <th class="py-2">Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[var(--vibely-border)]">
                                        <tr v-for="payment in user.payments" :key="payment.id">
                                            <td class="py-2 pr-3 whitespace-nowrap">{{ dayjs(payment.created_at).format('MMM D, YYYY') }}</td>
                                            <td class="py-2 pr-3 font-semibold">{{ formatMoney(payment.quoted_amount_cents, payment.currency) }}</td>
                                            <td class="py-2 pr-3">
                                                <span class="rounded-full px-2 py-0.5 font-bold uppercase text-[10px]" :class="payment.status === 'succeeded' ? 'bg-emerald-100 text-emerald-800' : (['failed','refunded','disputed'].includes(payment.status) ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700')">
                                                    {{ payment.status }}
                                                </span>
                                            </td>
                                            <td class="py-2 text-[var(--vibely-text-muted)]">{{ payment.failure_reason || payment.provider_invoice_id || payment.provider_checkout_session_id || '—' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <p v-else class="text-xs text-[var(--vibely-text-muted)]">No payment records yet.</p>
                        </div>

                        <div class="vibely-panel p-6">
                            <h3 class="text-lg font-bold text-gray-900 mb-4">Recent Cards</h3>
                            <div v-if="user.cards.length > 0" class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                <div v-for="card in user.cards.slice(0,8)" :key="card.id" class="rounded-xl overflow-hidden border border-gray-200 aspect-[9/16] relative">
                                    <img v-if="card.album_art_url" :src="card.album_art_url" class="absolute inset-0 w-full h-full object-cover" />
                                    <div class="absolute inset-x-0 bottom-0 bg-black/70 p-2 text-white">
                                        <div class="text-xs font-bold truncate">{{ card.song_title }}</div>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="text-gray-500 py-8 text-center border-2 border-dashed border-gray-100 rounded-xl">
                                This user hasn't created any cards yet.
                            </div>
                        </div>

                    </div>

                </div>

            </div>
        </div>
    </AdminLayout>
</template>

