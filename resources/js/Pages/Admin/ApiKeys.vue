<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    apiKeys: {
        type: Array,
        default: () => [],
    },
});

const serviceMeta = {
    spotify: {
        name: 'Spotify',
        mark: 'SP',
        description: 'Music search, metadata, audio features, and user account connections.',
        type: 'Music platform',
    },
    lastfm: {
        name: 'Last.fm',
        mark: 'FM',
        description: 'Optional alternate charts and listener statistics. Global charts work with Deezer without a key.',
        type: 'Music data',
    },
    itunes: {
        name: 'Apple iTunes',
        mark: 'iT',
        description: 'Public music catalog search and high-quality artwork.',
        type: 'Public API · no key required',
    },
    deezer: {
        name: 'Deezer',
        mark: 'DZ',
        description: 'Music metadata and track analysis, including BPM.',
        type: 'Public API · no key required',
    },
    musicbrainz: {
        name: 'MusicBrainz',
        mark: 'MB',
        description: 'Open music encyclopedia for detailed recordings and genres.',
        type: 'Public API · no key required',
    },
    lrclib: {
        name: 'LRCLIB',
        mark: 'LR',
        description: 'Search for synchronized and plain song lyrics.',
        type: 'Public API · no key required',
    },
    gemini: {
        name: 'Google Gemini',
        mark: 'G',
        description: 'Primary AI provider for music assistance and SongCard generation.',
        type: 'AI provider',
    },
    openai: {
        name: 'OpenAI',
        mark: 'OA',
        description: 'AI-powered BPM/key estimation and caption generation.',
        type: 'AI provider',
    },
};

const connectedCount = computed(() => props.apiKeys.filter((key) => key.status === 'connected').length);
const dailyCallCount = computed(() => props.apiKeys.reduce((total, key) => total + Number(key.daily_calls || 0), 0));
const connectionHref = (key) => key.service === 'gemini'
    ? route('admin.gemini.index')
    : route('admin.api-keys.show', key.service);
</script>

<template>
    <Head title="API Connections" />

    <AdminLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">API Connections</h2>
        </template>

        <div class="mx-auto max-w-7xl space-y-6 pb-10">
            <section class="vibely-panel flex flex-wrap items-end justify-between gap-5 p-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[var(--vibely-primary)]">Connection center</p>
                    <h1 class="mt-2 text-2xl font-black tracking-tight text-[var(--vibely-text)] sm:text-3xl">Choose a service to configure</h1>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-[var(--vibely-text-muted)]">
                        Each connection has its own page for credentials, setup instructions, and connection testing. Secret values are never displayed after saving.
                    </p>
                </div>
                <Link :href="route('admin.settings.index')" class="vibely-secondary-button shrink-0">
                    AI & system settings
                </Link>
            </section>

            <section class="grid gap-4 sm:grid-cols-3" aria-label="Connection summary">
                <article class="vibely-panel p-5">
                    <p class="text-sm font-semibold text-[var(--vibely-text-muted)]">Available connections</p>
                    <p class="mt-2 text-3xl font-black text-[var(--vibely-text)]">{{ apiKeys.length }}</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-sm font-semibold text-[var(--vibely-text-muted)]">Successfully tested</p>
                    <p class="mt-2 text-3xl font-black text-[var(--vibely-primary)]">{{ connectedCount }}</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-sm font-semibold text-[var(--vibely-text-muted)]">Calls today</p>
                    <p class="mt-2 text-3xl font-black text-[var(--vibely-text)]">{{ dailyCallCount }}</p>
                </article>
            </section>

            <section aria-labelledby="connections-heading">
                <div class="mb-4">
                    <h2 id="connections-heading" class="text-lg font-black text-[var(--vibely-text)]">All connections</h2>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">Select a service to view its setup and test its backend connection.</p>
                </div>

                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <Link
                        v-for="key in apiKeys"
                        :key="key.id"
                        :href="connectionHref(key)"
                        class="vibely-panel group flex min-h-44 flex-col p-5 transition hover:-translate-y-0.5 hover:border-[var(--vibely-primary)]"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand/10 text-xs font-black text-brand">
                                    {{ serviceMeta[key.service]?.mark || 'API' }}
                                </span>
                                <div class="min-w-0">
                                    <h3 class="truncate font-black text-[var(--vibely-text)]">{{ serviceMeta[key.service]?.name || key.service }}</h3>
                                    <p class="text-xs text-[var(--vibely-text-muted)]">{{ serviceMeta[key.service]?.type || 'Integration' }}</p>
                                </div>
                            </div>
                            <span
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-bold"
                                :class="key.optional
                                    ? 'animate-pulse border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-800 dark:bg-sky-900/20 dark:text-sky-300'
                                    : key.status === 'connected'
                                    ? 'animate-pulse border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-900/20 dark:text-green-300'
                                    : key.status === 'error'
                                        ? 'border-red-200 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300'
                                        : 'border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] text-[var(--vibely-text-muted)]'"
                            >
                                <span
                                    class="h-1.5 w-1.5 rounded-full"
                                    :class="key.optional
                                        ? 'bg-sky-500'
                                        : key.status === 'connected'
                                            ? 'bg-green-500'
                                            : key.status === 'error'
                                                ? 'bg-red-500'
                                                : 'bg-slate-400'"
                                    aria-hidden="true"
                                ></span>
                                {{ key.optional ? 'Optional' : key.status === 'connected' ? 'Connected' : key.status === 'error' ? 'Needs attention' : 'Not tested' }}
                            </span>
                        </div>

                        <p class="mt-4 flex-1 text-sm leading-5 text-[var(--vibely-text-muted)]">
                            {{ key.optional && ['gemini', 'openai'].includes(key.service) ? 'Optional AI backup; the other AI provider is connected.' : serviceMeta[key.service]?.description }}
                        </p>

                        <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-[var(--vibely-primary)]">
                            Configure & test
                            <span aria-hidden="true" class="transition-transform group-hover:translate-x-1">→</span>
                        </span>
                    </Link>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
