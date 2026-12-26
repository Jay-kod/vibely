<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { ref, watch } from 'vue';

const props = defineProps({
    credential: {
        type: Object,
        required: true,
    },
    model: {
        type: String,
        required: true,
    },
    testUrl: {
        type: String,
        required: true,
    },
});

const credentialForm = useForm({ api_key: '' });
const modelForm = useForm({ gemini_model: props.model });
const connectionStatus = ref(props.credential.status);
const lastTestMessage = ref(props.credential.lastTestMessage);
const lastTestedAt = ref(props.credential.lastTestedAt);
const isTesting = ref(false);

watch(() => props.credential.status, (status) => {
    connectionStatus.value = status;
});
watch(() => props.credential.lastTestMessage, (message) => {
    lastTestMessage.value = message;
});
watch(() => props.credential.lastTestedAt, (date) => {
    lastTestedAt.value = date;
});
watch(() => props.model, (model) => {
    modelForm.gemini_model = model;
});

const statusClass = (status) => ({
    connected: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    untested: 'bg-slate-500/10 text-slate-600 dark:text-slate-300',
    error: 'bg-red-500/10 text-red-700 dark:text-red-300',
    rate_limited: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
}[status] ?? 'bg-slate-500/10 text-slate-600 dark:text-slate-300');
const statusLabel = (status) => ({
    connected: 'Connected',
    untested: 'Not tested',
    error: 'Needs attention',
    rate_limited: 'Rate limited',
}[status] ?? status);
const formatDate = (date) => {
    if (!date) return 'Never tested';
    const parsedDate = new Date(date);
    return Number.isNaN(parsedDate.getTime()) ? 'Unknown test time' : parsedDate.toLocaleString();
};

const saveCredential = () => credentialForm
    .transform((data) => ({ api_key: data.api_key.trim() }))
    .put(route('admin.api-keys.update', props.credential.id), {
        preserveScroll: true,
        onSuccess: () => credentialForm.reset(),
    });

const saveModel = () => modelForm.put(route('admin.gemini.update'), {
    preserveScroll: true,
});

const testConnection = async () => {
    isTesting.value = true;

    try {
        const response = await axios.post(props.testUrl);
        connectionStatus.value = response.data.status;
        lastTestMessage.value = response.data.message;
        lastTestedAt.value = new Date().toISOString();
    } catch (error) {
        connectionStatus.value = 'error';
        lastTestMessage.value = error.response?.data?.message
            || error.message
            || 'Gemini connection test could not be completed.';
    } finally {
        isTesting.value = false;
    }
};
</script>

<template>
    <Head title="Gemini AI Configuration" />

    <AdminLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-[var(--vibely-text)] leading-tight">Gemini AI</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6">
            <section class="vibely-panel relative overflow-hidden p-6 sm:p-8">
                <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-brand/10 blur-3xl"></div>
                <div class="relative flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                    <div class="max-w-3xl">
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand">Dedicated AI provider setup</p>
                        <h1 class="mt-2 text-3xl font-black tracking-tight text-[var(--vibely-text)] sm:text-4xl">Google Gemini</h1>
                        <p class="mt-3 text-sm leading-6 text-[var(--vibely-text-muted)]">
                            Configure the API key and model, then run a live generation test. Credentials stay encrypted and are never sent back to this page.
                        </p>
                    </div>
                    <span
                        class="inline-flex shrink-0 rounded-full px-3 py-1 text-xs font-black uppercase"
                        :class="credential.optional ? 'bg-sky-500/10 text-sky-700 dark:text-sky-300' : statusClass(connectionStatus)"
                    >
                        {{ credential.optional ? 'Optional' : statusLabel(connectionStatus) }}
                    </span>
                </div>
                <p v-if="credential.optional" class="relative mt-4 text-sm font-semibold text-sky-700 dark:text-sky-300">
                    Gemini is optional because OpenAI is connected and can power AI features.
                </p>
            </section>

            <section class="grid gap-6 lg:grid-cols-2">
                <article class="vibely-panel space-y-5 p-6">
                    <div>
                        <h2 class="text-lg font-black text-[var(--vibely-text)]">API key</h2>
                        <p class="mt-1 text-sm leading-5 text-[var(--vibely-text-muted)]">
                            Create a key in Google AI Studio and save it here. The original value cannot be displayed again.
                        </p>
                    </div>

                    <a
                        href="https://aistudio.google.com/app/apikey"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex text-sm font-bold text-brand hover:text-brand-hover"
                    >
                        Open Google AI Studio API keys ↗
                    </a>

                    <div
                        v-if="credential.hasSavedApiKey"
                        role="status"
                        class="flex items-center gap-2 rounded-xl border border-emerald-500/20 bg-emerald-500/5 px-3 py-2 text-xs font-bold text-emerald-700 dark:text-emerald-300"
                    >
                        <span class="h-2 w-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        API key saved securely · value hidden
                    </div>
                    <p v-else-if="credential.configured" class="rounded-xl bg-[var(--vibely-surface-alt)] p-3 text-xs text-[var(--vibely-text-muted)]">
                        Gemini is configured using a server environment variable. Saving here stores a database override.
                    </p>

                    <form class="space-y-3" @submit.prevent="saveCredential">
                        <label :for="`gemini-api-key-${credential.id}`" class="block text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">
                            Gemini API key
                        </label>
                        <PasswordInput
                            :id="`gemini-api-key-${credential.id}`"
                            v-model="credentialForm.api_key"
                            autocomplete="new-password"
                            :placeholder="credential.hasSavedApiKey ? 'Saved securely · leave blank to keep' : 'Paste your Google AI Studio API key'"
                            :aria-invalid="Boolean(credentialForm.errors.api_key)"
                            class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-sm text-[var(--vibely-text)]"
                        />
                        <p v-if="credentialForm.errors.api_key" role="alert" class="text-xs text-red-600">
                            {{ credentialForm.errors.api_key }}
                        </p>
                        <p class="text-xs text-[var(--vibely-text-muted)]">
                            {{ credential.hasSavedApiKey ? 'Enter a new key only to replace the saved key.' : 'The key is encrypted before it is stored.' }}
                        </p>
                        <button
                            type="submit"
                            :disabled="credentialForm.processing || !credentialForm.api_key.trim()"
                            class="vibely-primary-button disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ credentialForm.processing ? 'Saving…' : credential.hasSavedApiKey ? 'Replace API key' : 'Save API key' }}
                        </button>
                    </form>
                </article>

                <article class="vibely-panel space-y-5 p-6">
                    <div>
                        <h2 class="text-lg font-black text-[var(--vibely-text)]">Model configuration</h2>
                        <p class="mt-1 text-sm leading-5 text-[var(--vibely-text-muted)]">
                            The model must be available to your Google project and support content generation.
                        </p>
                    </div>

                    <form class="space-y-3" @submit.prevent="saveModel">
                        <label for="gemini-model" class="block text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">
                            Gemini model ID
                        </label>
                        <input
                            id="gemini-model"
                            v-model="modelForm.gemini_model"
                            type="text"
                            autocomplete="off"
                            placeholder="gemini-helium"
                            :aria-invalid="Boolean(modelForm.errors.gemini_model)"
                            class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-sm text-[var(--vibely-text)]"
                        />
                        <p v-if="modelForm.errors.gemini_model" role="alert" class="text-xs text-red-600">
                            {{ modelForm.errors.gemini_model }}
                        </p>
                        <p class="text-xs text-[var(--vibely-text-muted)]">
                            Recommended default: <code class="font-bold">gemini-helium</code>. Save a model change before testing.
                        </p>
                        <button
                            type="submit"
                            :disabled="modelForm.processing || !modelForm.gemini_model.trim()"
                            class="vibely-secondary-button disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ modelForm.processing ? 'Saving…' : 'Save model' }}
                        </button>
                    </form>

                    <div class="border-t border-[var(--vibely-border)] pt-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="font-bold text-[var(--vibely-text)]">Live connection and generation test</h3>
                                <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">
                                    Last tested: {{ formatDate(lastTestedAt) }}
                                </p>
                            </div>
                            <button
                                type="button"
                                :disabled="isTesting || !credential.configured"
                                class="vibely-primary-button disabled:cursor-not-allowed disabled:opacity-50"
                                @click="testConnection"
                            >
                                {{ isTesting ? 'Testing…' : 'Test Gemini' }}
                            </button>
                        </div>
                        <p
                            v-if="lastTestMessage"
                            role="status"
                            aria-live="polite"
                            class="mt-4 rounded-xl p-3 text-sm leading-5"
                            :class="connectionStatus === 'connected'
                                ? 'bg-emerald-500/5 text-emerald-700 dark:text-emerald-300'
                                : 'bg-red-500/5 text-red-700 dark:text-red-300'"
                        >
                            {{ lastTestMessage }}
                        </p>
                        <p v-else class="mt-4 text-xs leading-5 text-[var(--vibely-text-muted)]">
                            The test verifies the key, checks model availability, and makes a small generation request.
                        </p>
                        <p v-if="!credential.configured" class="mt-2 text-xs text-amber-700 dark:text-amber-300">
                            Save an API key before running the test.
                        </p>
                    </div>
                </article>
            </section>

            <div class="flex flex-wrap gap-4">
                <Link :href="route('admin.operations.index')" class="text-sm font-bold text-brand hover:text-brand-hover">
                    View system Operations →
                </Link>
                <Link :href="route('admin.api-keys.index')" class="text-sm font-bold text-brand hover:text-brand-hover">
                    All API connections →
                </Link>
            </div>
        </div>
    </AdminLayout>
</template>
