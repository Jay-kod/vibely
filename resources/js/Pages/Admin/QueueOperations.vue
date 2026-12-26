<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    operations: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({}),
    },
});

const activeFilter = ref('all');
const searchQuery = ref('');
const isRefreshing = ref(false);
const retryingOperation = ref(null);

const filters = computed(() => {
    const operations = props.operations;
    return [
        { key: 'all', label: 'All', count: operations.length },
        { key: 'failed', label: 'Failed', count: operations.filter((operation) => operation.status === 'failed').length },
        { key: 'active', label: 'Active', count: operations.filter((operation) => ['queued', 'processing'].includes(operation.status)).length },
        { key: 'completed', label: 'Completed', count: operations.filter((operation) => operation.status === 'completed').length },
    ];
});

const filteredOperations = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.operations.filter((operation) => {
        const matchesFilter = activeFilter.value === 'all'
            || (activeFilter.value === 'active' && ['queued', 'processing'].includes(operation.status))
            || operation.status === activeFilter.value;
        const searchableValues = [
            operation.type,
            operation.operation,
            operation.status,
            operation.user,
            operation.error,
        ];
        const matchesQuery = !query
            || searchableValues.some((value) => String(value ?? '').toLowerCase().includes(query));

        return matchesFilter && matchesQuery;
    });
});

const failedTotal = computed(() => Number(props.stats.ai_failed || 0) + Number(props.stats.spotify_failed || 0));
const activeTotal = computed(() => Number(props.stats.ai_processing || 0) + Number(props.stats.spotify_processing || 0));

const statusClass = (status) => ({
    completed: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    failed: 'bg-red-500/10 text-red-600 dark:text-red-300',
    processing: 'bg-blue-500/10 text-blue-700 dark:text-blue-300',
    queued: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
}[status] ?? 'bg-slate-500/10 text-slate-600 dark:text-slate-300');

const statusLabel = (status) => ({
    completed: 'Completed',
    failed: 'Failed',
    processing: 'Processing',
    queued: 'Queued',
}[status] ?? status);

const formatDate = (value) => {
    if (!value) return 'Time unavailable';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Time unavailable' : date.toLocaleString();
};

const refreshOperations = () => {
    isRefreshing.value = true;
    router.reload({
        only: ['operations', 'stats'],
        preserveScroll: true,
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
};

const retryOperation = (operation) => {
    const key = `${operation.type}-${operation.id}`;
    retryingOperation.value = key;
    router.post(route('admin.queue.retry', [operation.type.toLowerCase(), operation.id]), {}, {
        preserveScroll: true,
        onFinish: () => {
            retryingOperation.value = null;
        },
    });
};
</script>

<template>
    <Head title="Queue Operations" />
    <AdminLayout>
        <template #header>Queue Operations</template>

        <div class="mx-auto max-w-7xl space-y-6 pb-10">
            <section class="vibely-panel flex flex-wrap items-end justify-between gap-5 p-6 sm:p-8">
                <div class="max-w-3xl">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-brand">Background processing</p>
                    <h1 class="mt-2 text-3xl font-black tracking-tight text-[var(--vibely-text)]">Queue Operations</h1>
                    <p class="mt-2 text-sm leading-6 text-[var(--vibely-text-muted)]">
                        Track AI and Spotify jobs, investigate failures, and retry failed operations.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link :href="route('admin.operations.index')" class="vibely-secondary-button">
                        System health
                    </Link>
                    <button
                        type="button"
                        :disabled="isRefreshing"
                        class="vibely-primary-button disabled:cursor-wait disabled:opacity-60"
                        @click="refreshOperations"
                    >
                        {{ isRefreshing ? 'Refreshing…' : 'Refresh queue' }}
                    </button>
                </div>
            </section>

            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Queue summary">
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">AI failed</p>
                    <p class="mt-2 text-3xl font-black text-red-500">{{ Number(stats.ai_failed || 0) }}</p>
                    <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">AI requests needing a retry</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">AI active</p>
                    <p class="mt-2 text-3xl font-black text-[var(--vibely-text)]">{{ Number(stats.ai_processing || 0) }}</p>
                    <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">Queued or processing</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">Spotify failed</p>
                    <p class="mt-2 text-3xl font-black text-red-500">{{ Number(stats.spotify_failed || 0) }}</p>
                    <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">Spotify requests needing a retry</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">Spotify active</p>
                    <p class="mt-2 text-3xl font-black text-[var(--vibely-text)]">{{ Number(stats.spotify_processing || 0) }}</p>
                    <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">Queued or processing</p>
                </article>
            </section>

            <section v-if="failedTotal || activeTotal" class="grid gap-3 sm:grid-cols-2" aria-label="Queue status overview">
                <article v-if="failedTotal" class="rounded-xl border border-red-500/20 bg-red-500/5 p-4">
                    <p class="font-bold text-red-700 dark:text-red-300">{{ failedTotal }} failed {{ failedTotal === 1 ? 'operation' : 'operations' }}</p>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">Review the error details below and retry when the underlying issue is resolved.</p>
                </article>
                <article v-if="activeTotal" class="rounded-xl border border-blue-500/20 bg-blue-500/5 p-4">
                    <p class="font-bold text-blue-700 dark:text-blue-300">{{ activeTotal }} active {{ activeTotal === 1 ? 'operation' : 'operations' }}</p>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">Active includes both queued and currently processing requests.</p>
                </article>
            </section>

            <section class="vibely-panel p-5 sm:p-6">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <h2 class="text-lg font-black text-[var(--vibely-text)]">Recent operations</h2>
                        <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                            Showing the latest AI and Spotify records. Search by user, operation, status, or error.
                        </p>
                    </div>
                    <label class="block w-full lg:max-w-sm">
                        <span class="sr-only">Search operations</span>
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Search recent operations…"
                            class="w-full rounded-xl border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-sm text-[var(--vibely-text)]"
                        />
                    </label>
                </div>

                <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="Filter operations by status">
                    <button
                        v-for="filter in filters"
                        :key="filter.key"
                        type="button"
                        :aria-pressed="activeFilter === filter.key"
                        class="inline-flex min-h-10 items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-bold transition"
                        :class="activeFilter === filter.key
                            ? 'border-brand bg-brand/10 text-brand'
                            : 'border-[var(--vibely-border)] text-[var(--vibely-text-muted)] hover:bg-[var(--vibely-surface-alt)]'"
                        @click="activeFilter = filter.key"
                    >
                        {{ filter.label }}
                        <span class="rounded-full bg-[var(--vibely-surface-alt)] px-1.5 py-0.5 text-[10px]">{{ filter.count }}</span>
                    </button>
                </div>

                <p v-if="operations.length" class="mt-4 text-xs text-[var(--vibely-text-muted)]" aria-live="polite">
                    Showing {{ filteredOperations.length }} of {{ operations.length }} recent records
                </p>

                <div v-if="filteredOperations.length" class="mt-2 divide-y divide-[var(--vibely-border)]">
                    <article
                        v-for="operation in filteredOperations"
                        :key="`${operation.type}-${operation.id}`"
                        class="flex flex-col gap-4 py-4 lg:flex-row lg:items-start lg:justify-between"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full border border-[var(--vibely-border)] px-2.5 py-1 text-[10px] font-bold uppercase text-[var(--vibely-text-muted)]">
                                    {{ operation.type }}
                                </span>
                                <h3 class="break-words text-sm font-bold text-[var(--vibely-text)]">{{ operation.operation }}</h3>
                            </div>
                            <p class="mt-2 text-xs text-[var(--vibely-text-muted)]">
                                {{ operation.user || 'Unknown user' }} · {{ formatDate(operation.created_at) }}
                            </p>
                            <details v-if="operation.error" class="mt-2 max-w-4xl rounded-lg border border-red-500/15 bg-red-500/5 p-3">
                                <summary class="cursor-pointer text-xs font-bold text-red-600 dark:text-red-300">View error details</summary>
                                <pre class="mt-2 max-h-48 overflow-auto whitespace-pre-wrap break-words text-xs text-[var(--vibely-text-muted)]">{{ operation.error }}</pre>
                            </details>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <span class="rounded-full px-3 py-1.5 text-xs font-bold" :class="statusClass(operation.status)">
                                {{ statusLabel(operation.status) }}
                            </span>
                            <button
                                v-if="operation.status === 'failed'"
                                type="button"
                                :disabled="retryingOperation === `${operation.type}-${operation.id}`"
                                class="vibely-secondary-button px-3 py-2 text-xs disabled:cursor-wait disabled:opacity-60"
                                @click="retryOperation(operation)"
                            >
                                {{ retryingOperation === `${operation.type}-${operation.id}` ? 'Retrying…' : 'Retry' }}
                            </button>
                        </div>
                    </article>
                </div>

                <div v-else-if="operations.length" class="mt-5 rounded-xl border border-dashed border-[var(--vibely-border)] p-8 text-center">
                    <h3 class="font-bold text-[var(--vibely-text)]">No matching operations</h3>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">Try another status filter or search term.</p>
                    <button
                        type="button"
                        class="mt-3 text-sm font-bold text-brand hover:text-brand-hover"
                        @click="activeFilter = 'all'; searchQuery = ''"
                    >
                        Clear filters
                    </button>
                </div>

                <div v-else class="mt-5 rounded-2xl border border-dashed border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] px-6 py-10 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-brand/10 text-brand" aria-hidden="true">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7h8m-8 4h8m-8 4h5m5 5H6a2 2 0 01-2-2V6a2 2 0 012-2h8l5 5v9a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <h3 class="mt-3 font-bold text-[var(--vibely-text)]">No queued operations yet</h3>
                    <p class="mx-auto mt-1 max-w-lg text-sm leading-6 text-[var(--vibely-text-muted)]">
                        AI and Spotify requests will appear here after users start tasks. Check system health if requests are not being processed.
                    </p>
                    <div class="mt-4 flex flex-wrap justify-center gap-3">
                        <Link :href="route('admin.operations.index')" class="vibely-secondary-button">Open system health</Link>
                        <Link :href="route('admin.api-keys.index')" class="vibely-secondary-button">Review connections</Link>
                    </div>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
