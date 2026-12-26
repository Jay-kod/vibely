<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref } from 'vue';

const props = defineProps({
    credential: {
        type: Object,
        required: true,
    },
    settings: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    api_key: '',
    remove_api_key: false,
    sender_name: props.settings.sender_name || '',
    sender_email: props.settings.sender_email || '',
    reply_to: props.settings.reply_to || '',
    enabled: props.settings.enabled,
});
const testingConnection = ref(false);
const connectionResult = ref(null);
const testRecipient = ref('');
const sendingTest = ref(false);
const emailTestResult = ref(null);
const checkingDelivery = ref(false);
const deliveryResult = ref(null);
const connectionStatus = computed(() => connectionResult.value?.status || props.credential.status);
const testMessageId = computed(() => emailTestResult.value?.message_id || props.credential.last_test_message_id);

const handleApiKeyInput = () => {
    form.remove_api_key = false;
    connectionResult.value = null;
};

const saveSettings = () => {
    const removingApiKey = form.remove_api_key;

    form.put(route('admin.brevo.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.api_key = '';
            form.remove_api_key = false;
            if (removingApiKey) form.enabled = false;
            form.defaults();
            connectionResult.value = null;
            emailTestResult.value = null;
            deliveryResult.value = null;
        },
    });
};

const testConnection = async () => {
    testingConnection.value = true;
    connectionResult.value = null;
    try {
        const response = await axios.post(route('admin.brevo.test-connection'));
        connectionResult.value = response.data;
    } catch (error) {
        connectionResult.value = {
            status: 'error',
            message: error.response?.data?.message || 'Could not test the Brevo API connection.',
        };
    } finally {
        testingConnection.value = false;
    }
};

const sendTestEmail = async () => {
    sendingTest.value = true;
    emailTestResult.value = null;
    deliveryResult.value = null;
    try {
        const response = await axios.post(route('admin.brevo.test-send'), {
            recipient: testRecipient.value,
        });
        emailTestResult.value = response.data;
    } catch (error) {
        emailTestResult.value = {
            status: 'error',
            message: error.response?.data?.message || 'Could not send the test email.',
        };
    } finally {
        sendingTest.value = false;
    }
};

const checkDeliveryStatus = async () => {
    checkingDelivery.value = true;
    deliveryResult.value = null;
    try {
        const response = await axios.post(route('admin.brevo.test-delivery-status'));
        deliveryResult.value = response.data;
    } catch (error) {
        deliveryResult.value = {
            status: 'error',
            message: error.response?.data?.message || 'Could not check the delivery status.',
        };
    } finally {
        checkingDelivery.value = false;
    }
};
</script>

<template>
    <Head title="Brevo Email Settings" />
    <AdminLayout>
        <template #header>Brevo Email Settings</template>

        <div class="mx-auto max-w-5xl space-y-6 pb-10">
            <section class="vibely-panel overflow-hidden rounded-2xl border border-[var(--vibely-border)]">
                <div class="border-b border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-5 sm:p-6">
                    <div class="flex flex-wrap items-start gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand/10 text-brand">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 6.75A2.25 2.25 0 0 1 5.25 4.5h13.5A2.25 2.25 0 0 1 21 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 17.25V6.75Zm0 .75 9 6 9-6" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-3">
                                <h1 class="text-xl font-black text-[var(--vibely-text)]">Transactional email</h1>
                                <span
                                    class="rounded-full border px-2.5 py-1 text-[11px] font-bold"
                                    :class="connectionStatus === 'connected'
                                        ? 'border-green-500/30 bg-green-500/10 text-green-600'
                                        : connectionStatus === 'error'
                                            ? 'border-red-500/30 bg-red-500/10 text-red-500'
                                            : 'border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text-muted)]'"
                                >
                                    {{ connectionStatus === 'connected' ? 'Connected' : connectionStatus === 'error' ? 'Needs attention' : 'Not tested' }}
                                </span>
                            </div>
                            <p class="mt-1 text-sm leading-6 text-[var(--vibely-text-muted)]">
                                Configure Brevo to deliver Vibely invitations, verification messages, and other application emails.
                            </p>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="saveSettings" class="space-y-6 p-5 sm:p-6">
                    <section>
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="text-base font-black text-[var(--vibely-text)]">API credentials</h2>
                                <p class="mt-1 text-xs leading-5 text-[var(--vibely-text-muted)]">
                                    The API key is encrypted at rest and is never shown after saving.
                                </p>
                            </div>
                            <span
                                v-if="credential.configured"
                                class="rounded-full border border-green-500/30 bg-green-500/10 px-2.5 py-1 text-[11px] font-bold text-green-600"
                            >
                                Key saved
                            </span>
                        </div>
                        <div class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                            <label class="block text-sm font-bold text-[var(--vibely-text-muted)]">
                                Brevo API key
                                <input
                                    v-model="form.api_key"
                                    type="password"
                                    autocomplete="new-password"
                                    placeholder="Paste a new API key to replace the saved key"
                                    @input="handleApiKeyInput"
                                    class="mt-1.5 w-full rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-sm text-[var(--vibely-text)]"
                                />
                                <span v-if="credential.configured" class="mt-1 block text-[11px] font-normal">
                                    Leave empty to keep the current key.
                                </span>
                                <span v-if="form.errors.api_key" class="mt-1 block text-xs font-semibold text-red-500">{{ form.errors.api_key }}</span>
                            </label>
                            <button
                                type="button"
                                @click="testConnection"
                                :disabled="!credential.configured || testingConnection || form.processing || form.api_key.trim() || form.remove_api_key"
                                class="min-h-10 rounded-xl border border-[var(--vibely-border)] px-4 py-2 text-sm font-bold text-[var(--vibely-text)] transition hover:border-brand hover:text-brand disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {{ testingConnection ? 'Testing…' : 'Test API connection' }}
                            </button>
                        </div>
                        <label v-if="credential.configured" class="mt-3 flex cursor-pointer items-center gap-2 text-xs text-red-500">
                            <input v-model="form.remove_api_key" type="checkbox" class="accent-red-500" />
                            Remove the saved key and disable Brevo
                        </label>
                        <div
                            v-if="connectionResult"
                            class="mt-3 rounded-xl border px-3 py-2.5 text-xs font-semibold"
                            :class="connectionResult.status === 'connected'
                                ? 'border-green-500/30 bg-green-500/10 text-green-600'
                                : 'border-red-500/30 bg-red-500/10 text-red-500'"
                            role="status"
                        >
                            {{ connectionResult.message }}
                        </div>
                        <a
                            href="https://app.brevo.com/settings/keys/api"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-3 inline-flex text-xs font-bold text-brand hover:underline"
                        >
                            Manage API keys in Brevo
                        </a>
                    </section>

                    <section class="border-t border-[var(--vibely-border)] pt-6">
                        <h2 class="text-base font-black text-[var(--vibely-text)]">Sender details</h2>
                        <p class="mt-1 text-xs leading-5 text-[var(--vibely-text-muted)]">
                            Verify the sender address and authenticate its domain in Brevo. A valid API key alone does not guarantee inbox delivery.
                        </p>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                                Sender name
                                <input
                                    v-model="form.sender_name"
                                    required
                                    maxlength="100"
                                    placeholder="Vibely"
                                    class="mt-1.5 w-full rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-sm text-[var(--vibely-text)]"
                                />
                                <span v-if="form.errors.sender_name" class="mt-1 block text-xs font-semibold text-red-500">{{ form.errors.sender_name }}</span>
                            </label>
                            <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                                Sender email
                                <input
                                    v-model="form.sender_email"
                                    type="email"
                                    required
                                    maxlength="254"
                                    placeholder="hello@example.com"
                                    class="mt-1.5 w-full rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-sm text-[var(--vibely-text)]"
                                />
                                <span v-if="form.errors.sender_email" class="mt-1 block text-xs font-semibold text-red-500">{{ form.errors.sender_email }}</span>
                            </label>
                            <label class="text-sm font-bold text-[var(--vibely-text-muted)] sm:col-span-2">
                                Reply-to email <span class="font-normal">(optional)</span>
                                <input
                                    v-model="form.reply_to"
                                    type="email"
                                    maxlength="254"
                                    placeholder="support@example.com"
                                    class="mt-1.5 w-full rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-sm text-[var(--vibely-text)]"
                                />
                                <span v-if="form.errors.reply_to" class="mt-1 block text-xs font-semibold text-red-500">{{ form.errors.reply_to }}</span>
                            </label>
                        </div>
                        <label class="mt-5 flex cursor-pointer items-start gap-3 rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-3.5">
                            <input v-model="form.enabled" type="checkbox" class="mt-0.5 h-4 w-4 accent-brand" />
                            <span>
                                <span class="block text-sm font-bold text-[var(--vibely-text)]">Use Brevo for application email</span>
                                <span class="mt-1 block text-xs leading-5 text-[var(--vibely-text-muted)]">
                                    When enabled, new application emails use the Brevo API instead of the configured default mailer.
                                </span>
                            </span>
                        </label>
                        <p v-if="form.errors.enabled" class="mt-2 text-xs font-semibold text-red-500">{{ form.errors.enabled }}</p>
                    </section>

                    <div class="flex flex-col-reverse gap-3 border-t border-[var(--vibely-border)] pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-[11px] leading-5 text-[var(--vibely-text-muted)]">
                            Restart long-running queue workers after changing the active mail provider.
                        </p>
                        <button :disabled="form.processing" class="vibely-primary-button min-h-10 px-5 py-2 text-sm disabled:opacity-50">
                            {{ form.processing ? 'Saving…' : 'Save email settings' }}
                        </button>
                    </div>
                </form>
            </section>

            <section class="vibely-panel rounded-2xl border border-[var(--vibely-border)] p-5 sm:p-6">
                <div>
                    <h2 class="text-base font-black text-[var(--vibely-text)]">Send a test email</h2>
                    <p class="mt-1 text-xs leading-5 text-[var(--vibely-text-muted)]">
                        Save your settings first. Brevo acceptance confirms the request was received, not that it reached the inbox.
                    </p>
                </div>
                <form class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end" @submit.prevent="sendTestEmail">
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Recipient email
                        <input
                            v-model="testRecipient"
                            type="email"
                            required
                            maxlength="254"
                            placeholder="you@example.com"
                            class="mt-1.5 w-full rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-sm text-[var(--vibely-text)]"
                        />
                    </label>
                    <button
                        type="submit"
                        :disabled="!credential.configured || sendingTest || !testRecipient || form.processing || form.isDirty || form.remove_api_key"
                        class="min-h-10 rounded-xl border border-[var(--vibely-border)] px-4 py-2 text-sm font-bold text-[var(--vibely-text)] transition hover:border-brand hover:text-brand disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ sendingTest ? 'Sending…' : 'Send test email' }}
                    </button>
                </form>
                <p v-if="credential.last_test_message && !emailTestResult" class="mt-3 rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] px-3 py-2.5 text-xs leading-5 text-[var(--vibely-text-muted)]" role="status">
                    Last result: {{ credential.last_test_message }}
                </p>
                <div
                    v-if="emailTestResult"
                    class="mt-3 rounded-xl border px-3 py-2.5 text-xs font-semibold"
                    :class="emailTestResult.status === 'sent'
                        ? 'border-green-500/30 bg-green-500/10 text-green-600'
                        : 'border-red-500/30 bg-red-500/10 text-red-500'"
                    role="status"
                >
                    {{ emailTestResult.message }}
                </div>
                <div v-if="testMessageId" class="mt-4 flex flex-wrap items-center gap-3">
                    <button
                        type="button"
                        @click="checkDeliveryStatus"
                        :disabled="checkingDelivery || form.processing || form.isDirty"
                        class="min-h-9 rounded-xl border border-[var(--vibely-border)] px-3 py-2 text-xs font-bold text-[var(--vibely-text)] transition hover:border-brand hover:text-brand disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ checkingDelivery ? 'Checking Brevo…' : 'Check delivery status' }}
                    </button>
                    <span class="break-all text-[11px] text-[var(--vibely-text-muted)]">
                        Message ID: {{ testMessageId }}
                    </span>
                </div>
                <div
                    v-if="deliveryResult"
                    class="mt-3 rounded-xl border px-3 py-2.5 text-xs leading-5"
                    :class="deliveryResult.status === 'delivered'
                        ? 'border-green-500/30 bg-green-500/10 text-green-600'
                        : deliveryResult.status === 'error'
                            ? 'border-red-500/30 bg-red-500/10 text-red-500'
                            : 'border-amber-500/30 bg-amber-500/10 text-amber-700'"
                    role="status"
                >
                    {{ deliveryResult.message }}
                    <span v-if="deliveryResult.date" class="mt-1 block opacity-75">{{ deliveryResult.date }}</span>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
