<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PasswordInput from '@/Components/PasswordInput.vue';

const props = defineProps({
    apiKey: {
        type: Object,
        required: true,
    },
});

const serviceMeta = {
    spotify: {
        name: 'Spotify',
        mark: 'SP',
        description: 'Music search, metadata, audio features, and user account connections.',
        setupHeading: 'Create Spotify credentials',
        setupInstructions: 'Create an app in the Spotify Developer Dashboard, then enter its Client ID and Client Secret. Register the callback URI shown on the Spotify diagnostics page.',
        docsUrl: 'https://developer.spotify.com/dashboard',
        docsLabel: 'Spotify Developer Dashboard',
    },
    lastfm: {
        name: 'Last.fm',
        mark: 'FM',
        description: 'Optional alternate charts and listener statistics. Vibely uses Deezer for global charts when Last.fm is not configured.',
        setupHeading: 'Optional · Last.fm Pro required',
        setupInstructions: 'You can leave Last.fm unconfigured. Last.fm currently requires an active Pro account to create a key and access chart data. Deezer provides global charts without a key.',
        docsUrl: 'https://www.last.fm/api/account/create',
        docsLabel: 'Last.fm API Account',
    },
    itunes: {
        name: 'Apple iTunes',
        mark: 'iT',
        description: 'Public music catalog search and high-quality artwork.',
        setupHeading: 'No API key required',
        setupInstructions: 'iTunes Search is a public API. No credential setup is needed; test the backend connection below.',
        docsUrl: 'https://affiliate.itunes.apple.com/resources/documentation/itunes-store-web-service-search-api/',
        docsLabel: 'iTunes Search API Docs',
    },
    deezer: {
        name: 'Deezer',
        mark: 'DZ',
        description: 'Keyless global charts, catalog search, and track analysis including BPM.',
        setupHeading: 'No API key required',
        setupInstructions: 'The public Deezer endpoints used by Vibely do not require a key. Test the backend connection below.',
        docsUrl: 'https://developers.deezer.com/api',
        docsLabel: 'Deezer API Documentation',
    },
    musicbrainz: {
        name: 'MusicBrainz',
        mark: 'MB',
        description: 'Open music encyclopedia for detailed recordings and genres.',
        setupHeading: 'No API key required',
        setupInstructions: 'MusicBrainz provides public read-only API access. Test the backend connection below.',
        docsUrl: 'https://musicbrainz.org/doc/MusicBrainz_API',
        docsLabel: 'MusicBrainz API Guide',
    },
    lrclib: {
        name: 'LRCLIB',
        mark: 'LR',
        description: 'Search for synchronized and plain song lyrics.',
        setupHeading: 'No API key required',
        setupInstructions: 'LRCLIB is a public API. No credential setup is needed; test the backend connection below.',
        docsUrl: 'https://lrclib.net/docs',
        docsLabel: 'LRCLIB Documentation',
    },
    openai: {
        name: 'OpenAI',
        mark: 'OA',
        description: 'AI-powered BPM/key estimation and caption generation.',
        setupHeading: 'Create an OpenAI API key',
        setupInstructions: 'Create a secret key in your OpenAI Platform account, then enter it below. The key is stored securely and never shown again.',
        docsUrl: 'https://platform.openai.com/api-keys',
        docsLabel: 'OpenAI Platform API keys',
    },
};

const meta = computed(() => serviceMeta[props.apiKey.service]);
const noKeyServices = ['itunes', 'deezer', 'musicbrainz', 'lrclib'];
const requiresNoKey = computed(() => noKeyServices.includes(props.apiKey.service));
const credentialsMissing = computed(() => props.apiKey.service === 'spotify'
    ? !props.apiKey.has_client_id || !props.apiKey.has_client_secret
    : ['lastfm', 'openai'].includes(props.apiKey.service) && !props.apiKey.has_api_key);
const credentialForm = useForm({
    client_id: '',
    client_secret: '',
    api_key: '',
});
const hasCredentialInput = computed(() => Object.values(credentialForm.data()).some((value) => value.trim().length > 0));
const testing = ref(false);
const testResult = ref({
    status: props.apiKey.status === 'connected' || props.apiKey.status === 'error' ? props.apiKey.status : null,
    message: props.apiKey.last_test_message,
});
const status = computed(() => testResult.value.status || props.apiKey.status);

const saveCredentials = () => credentialForm
    .transform((data) => Object.fromEntries(
        Object.entries(data)
            .filter(([, value]) => value.trim().length > 0)
            .map(([field, value]) => [field, value.trim()])
    ))
    .put(route('admin.api-keys.update', props.apiKey.id), {
        preserveScroll: true,
        onSuccess: () => {
            credentialForm.reset();
            testResult.value = { status: null, message: null };
        },
    });

const testConnection = async () => {
    testing.value = true;
    testResult.value = { status: null, message: null };

    try {
        const response = await axios.post(route('admin.api-keys.test', props.apiKey.id));
        testResult.value = {
            status: response.data.status,
            message: response.data.message,
        };
    } catch (error) {
        testResult.value = {
            status: 'error',
            message: error.response?.data?.message || 'The connection test could not reach the application. Check the server and try again.',
        };
    } finally {
        testing.value = false;
    }
};
</script>

<template>
    <Head :title="`${meta.name} Connection`" />

    <AdminLayout>
        <template #header>
            <div class="flex flex-wrap items-center gap-3">
                <Link :href="route('admin.api-keys.index')" class="text-sm font-bold text-[var(--vibely-primary)] hover:underline">
                    API Connections
                </Link>
                <span class="text-[var(--vibely-text-muted)]" aria-hidden="true">/</span>
                <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">{{ meta.name }}</h2>
            </div>
        </template>

        <div class="mx-auto max-w-4xl space-y-6 pb-10">
            <section class="vibely-panel p-6 sm:p-8">
                <div class="flex flex-wrap items-start gap-4">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-brand/10 text-lg font-black text-brand">
                        {{ meta.mark }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-3">
                            <h1 class="text-2xl font-black tracking-tight text-[var(--vibely-text)]">{{ meta.name }} connection</h1>
                            <span
                                class="rounded-full border px-3 py-1 text-xs font-bold"
                                :class="apiKey.optional
                                    ? 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-800 dark:bg-sky-900/20 dark:text-sky-300'
                                    : status === 'connected'
                                    ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-900/20 dark:text-green-300'
                                    : status === 'error'
                                        ? 'border-red-200 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300'
                                        : 'border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] text-[var(--vibely-text-muted)]'"
                            >
                                <span v-if="requiresNoKey && status === 'connected'" class="mr-1 inline-block animate-pulse" aria-hidden="true">✓</span>
                                {{ apiKey.optional ? 'Optional' : status === 'connected' ? 'Connected' : status === 'error' ? 'Needs attention' : 'Not tested' }}
                            </span>
                        </div>
                        <p class="mt-2 text-sm leading-6 text-[var(--vibely-text-muted)]">{{ meta.description }}</p>
                        <p v-if="apiKey.optional" class="mt-2 text-sm font-semibold text-sky-700 dark:text-sky-300">
                            {{ ['gemini', 'openai'].includes(apiKey.service)
                                ? 'Optional AI backup: the other AI provider is connected and can power AI features.'
                                : 'This connection is optional; its outage does not reduce the overall health percentage.' }}
                        </p>
                    </div>
                </div>

                <div class="mt-6 rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-black text-[var(--vibely-text)]">{{ meta.setupHeading }}</h2>
                            <p class="mt-1 text-sm leading-6 text-[var(--vibely-text-muted)]">{{ meta.setupInstructions }}</p>
                        </div>
                        <a
                            :href="meta.docsUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="shrink-0 text-sm font-bold text-[var(--vibely-primary)] hover:underline"
                        >
                            {{ meta.docsLabel }} <span aria-hidden="true">↗</span>
                        </a>
                    </div>

                    <div v-if="apiKey.service === 'spotify'" class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label :for="`client-id-${apiKey.id}`" class="mb-1 block text-xs font-bold uppercase text-[var(--vibely-text-muted)]">
                                Client ID
                                <span v-if="apiKey.has_saved_client_id" class="ml-2 text-emerald-700 dark:text-emerald-300">Saved</span>
                            </label>
                            <input
                                :id="`client-id-${apiKey.id}`"
                                v-model="credentialForm.client_id"
                                type="text"
                                autocomplete="off"
                                :placeholder="apiKey.has_saved_client_id ? 'Saved securely · leave blank to keep' : apiKey.has_client_id ? 'Configured in environment · enter to override' : 'Enter Spotify client ID'"
                                :aria-invalid="Boolean(credentialForm.errors.client_id)"
                                class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-sm text-[var(--vibely-text)]"
                            />
                            <p v-if="credentialForm.errors.client_id" role="alert" class="mt-1 text-xs text-red-600">{{ credentialForm.errors.client_id }}</p>
                        </div>
                        <div>
                            <label :for="`client-secret-${apiKey.id}`" class="mb-1 block text-xs font-bold uppercase text-[var(--vibely-text-muted)]">
                                Client Secret
                                <span v-if="apiKey.has_saved_client_secret" class="ml-2 text-emerald-700 dark:text-emerald-300">Saved</span>
                            </label>
                            <PasswordInput
                                :id="`client-secret-${apiKey.id}`"
                                v-model="credentialForm.client_secret"
                                autocomplete="new-password"
                                :placeholder="apiKey.has_saved_client_secret ? 'Saved securely · leave blank to keep' : apiKey.has_client_secret ? 'Configured in environment · enter to override' : 'Enter Spotify client secret'"
                                :aria-invalid="Boolean(credentialForm.errors.client_secret)"
                                class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-sm text-[var(--vibely-text)]"
                            />
                            <p v-if="credentialForm.errors.client_secret" role="alert" class="mt-1 text-xs text-red-600">{{ credentialForm.errors.client_secret }}</p>
                        </div>
                        <p class="text-xs leading-5 text-[var(--vibely-text-muted)] sm:col-span-2">
                            {{ apiKey.has_saved_client_id || apiKey.has_saved_client_secret ? 'Enter a value only to replace a saved credential.' : apiKey.has_client_id || apiKey.has_client_secret ? 'Credentials are provided by the server environment. Enter values here only to store database overrides.' : 'Save both credentials to enable connection testing.' }}
                        </p>
                    </div>

                    <div v-else-if="!requiresNoKey" class="mt-5">
                        <label :for="`api-key-${apiKey.id}`" class="mb-1 block text-xs font-bold uppercase text-[var(--vibely-text-muted)]">
                            API Key
                            <span v-if="apiKey.has_saved_api_key" class="ml-2 text-emerald-700 dark:text-emerald-300">Saved</span>
                        </label>
                        <PasswordInput
                            :id="`api-key-${apiKey.id}`"
                            v-model="credentialForm.api_key"
                            autocomplete="new-password"
                            :placeholder="apiKey.has_saved_api_key ? 'Saved securely · leave blank to keep' : apiKey.has_api_key ? 'Configured in environment · enter to override' : `Paste your ${meta.name} API key`"
                            :aria-invalid="Boolean(credentialForm.errors.api_key)"
                            class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-sm text-[var(--vibely-text)]"
                        />
                        <p v-if="credentialForm.errors.api_key" role="alert" class="mt-1 text-xs text-red-600">{{ credentialForm.errors.api_key }}</p>
                        <p class="mt-2 text-xs text-[var(--vibely-text-muted)]">
                            {{ apiKey.has_saved_api_key ? 'A key is saved securely. Enter a new value only to replace it.' : apiKey.has_api_key ? 'A key is configured in the server environment. Enter a value here to store a database override.' : 'Paste your key, save it, then test the connection.' }}
                        </p>
                    </div>

                    <div v-else class="mt-5 rounded-lg border border-[var(--vibely-border)] bg-[var(--vibely-surface)] p-4 text-sm text-[var(--vibely-text-muted)]">
                        This service does not require credentials. Its connection test checks the live backend endpoint.
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-end gap-3 border-t border-[var(--vibely-border)] pt-4">
                        <button
                            v-if="!requiresNoKey"
                            type="button"
                            @click="saveCredentials"
                            :disabled="credentialForm.processing || !hasCredentialInput"
                            class="vibely-secondary-button disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ credentialForm.processing ? 'Saving…' : 'Save securely' }}
                        </button>
                        <button
                            type="button"
                            @click="testConnection"
                            :disabled="testing || credentialsMissing"
                            class="vibely-primary-button inline-flex items-center gap-2 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span v-if="testing" class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" aria-hidden="true"></span>
                            <span>{{ testing ? 'Testing…' : 'Test connection' }}</span>
                        </button>
                    </div>

                    <p v-if="credentialsMissing" class="mt-3 text-right text-xs text-[var(--vibely-text-muted)]">
                        Add and save the required credentials to enable this test.
                    </p>
                </div>

                <div
                    v-if="testResult.message"
                    role="status"
                    aria-live="polite"
                    class="mt-5 rounded-xl p-4 text-sm font-medium"
                    :class="testResult.status === 'connected'
                        ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300'
                        : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300'"
                >
                    {{ testResult.message }}
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 text-xs text-[var(--vibely-text-muted)]">
                    <span>{{ apiKey.last_tested_at ? `Last tested ${new Date(apiKey.last_tested_at).toLocaleString()}` : 'No connection test recorded yet' }}</span>
                    <Link
                        v-if="apiKey.service === 'spotify'"
                        :href="route('admin.spotify.index')"
                        class="font-bold text-[var(--vibely-primary)] hover:underline"
                    >
                        Open Spotify OAuth diagnostics →
                    </Link>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
