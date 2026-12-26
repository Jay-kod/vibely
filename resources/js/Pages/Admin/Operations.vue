<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    systemHealth: {
        type: Object,
        required: true,
    },
    integrations: {
        type: Array,
        default: () => [],
    },
    readiness: {
        type: Array,
        default: () => [],
    },
});

const isRefreshing = ref(false);
const testingServices = ref({});
const testMessages = ref({});
const integrations = ref(props.integrations.map((integration) => ({ ...integration })));
const healthChecks = computed(() => Object.entries(props.systemHealth?.checks ?? {})
    .map(([key, check]) => ({ key, ...check })));
const attentionChecks = computed(() => healthChecks.value
    .filter((check) => !check.optional && check.status !== 'healthy'));
const healthPercentage = computed(() => Number(props.systemHealth?.summary?.percentage ?? 0));
const healthPercentageTextClass = computed(() => healthPercentage.value >= 80
    ? 'text-emerald-600 dark:text-emerald-300'
    : (healthPercentage.value >= 50
        ? 'text-amber-600 dark:text-amber-300'
        : 'text-red-600 dark:text-red-300'));
const healthPercentageBarClass = computed(() => healthPercentage.value >= 80
    ? 'bg-emerald-500'
    : (healthPercentage.value >= 50 ? 'bg-amber-500' : 'bg-red-500'));
const statusClasses = (status) => ({
    healthy: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    connected: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    degraded: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
    untested: 'bg-slate-500/10 text-slate-600 dark:text-slate-300',
    not_configured: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
    error: 'bg-red-500/10 text-red-700 dark:text-red-300',
    invalid: 'bg-red-500/10 text-red-700 dark:text-red-300',
    unavailable: 'bg-red-500/10 text-red-700 dark:text-red-300',
    rate_limited: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
    optional: 'bg-sky-500/10 text-sky-700 dark:text-sky-300',
}[status] ?? 'bg-slate-500/10 text-slate-600 dark:text-slate-300');
const statusLabel = (status) => ({
    healthy: 'Healthy',
    connected: 'Connected',
    degraded: 'Needs attention',
    untested: 'Not tested',
    not_configured: 'Not configured',
    error: 'Connection failed',
    invalid: 'Invalid credentials',
    unavailable: 'Unavailable',
    rate_limited: 'Rate limited',
    optional: 'Optional',
}[status] ?? status);

watch(() => props.integrations, (items) => {
    integrations.value = items.map((integration) => ({ ...integration }));
}, { deep: true });

const refreshChecks = () => {
    isRefreshing.value = true;
    router.reload({
        only: ['systemHealth', 'integrations', 'readiness'],
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
};

const testConnection = async (integration) => {
    testingServices.value = { ...testingServices.value, [integration.service]: true };
    testMessages.value = { ...testMessages.value, [integration.service]: null };

    try {
        const response = await axios.post(integration.testUrl);
        testMessages.value = {
            ...testMessages.value,
            [integration.service]: {
                status: response.data.status,
                message: response.data.message,
            },
        };
        integrations.value = integrations.value.map((item) => item.service === integration.service
            ? {
                ...item,
                status: response.data.status,
                lastTestedAt: new Date().toISOString(),
                lastTestMessage: response.data.message,
            }
            : item);
        if (['gemini', 'openai'].includes(integration.service)) {
            router.reload({
                only: ['integrations', 'readiness'],
                preserveScroll: true,
            });
        }
    } catch (error) {
        const message = error.response?.data?.message
            || error.response?.data?.error
            || error.message
            || 'The connection test could not be completed.';
        testMessages.value = {
            ...testMessages.value,
            [integration.service]: { status: 'error', message },
        };
    } finally {
        testingServices.value = { ...testingServices.value, [integration.service]: false };
    }
};

const formatDate = (value) => {
    if (!value) return 'Never tested';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Unknown test time' : date.toLocaleString();
};
</script>

<template>
    <Head title="System Operations" />

    <AdminLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-[var(--vibely-text)] leading-tight">Operations</h2>
        </template>

        <div class="mx-auto max-w-7xl space-y-8">
            <section class="vibely-panel relative overflow-hidden p-6 sm:p-8">
                <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-brand/10 blur-3xl"></div>
                <div class="relative flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                    <div class="max-w-3xl">
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand">System control center</p>
                        <h1 class="mt-2 text-3xl font-black tracking-tight text-[var(--vibely-text)] sm:text-4xl">
                            Operations &amp; readiness
                        </h1>
                        <p class="mt-3 text-sm leading-6 text-[var(--vibely-text-muted)]">
                            Check infrastructure, background workers, and provider connections. See what each dependency powers and where to fix failures.
                        </p>
                    </div>
                    <button
                        type="button"
                        :disabled="isRefreshing"
                        class="vibely-primary-button shrink-0 disabled:cursor-wait disabled:opacity-60"
                        @click="refreshChecks"
                    >
                        {{ isRefreshing ? 'Refreshing…' : 'Refresh health checks' }}
                    </button>
                </div>
            </section>

            <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">System health</p>
                    <div class="mt-2 flex items-baseline gap-1">
                        <p class="text-3xl font-black" :class="healthPercentageTextClass">
                            {{ healthPercentage }}%
                        </p>
                        <span class="text-xs text-[var(--vibely-text-muted)]">healthy</span>
                    </div>
                    <div
                        class="mt-3 h-2.5 overflow-hidden rounded-full bg-[var(--vibely-surface-alt)]"
                        role="progressbar"
                        :aria-label="`System health: ${healthPercentage}%`"
                        :aria-valuenow="healthPercentage"
                        aria-valuemin="0"
                        aria-valuemax="100"
                    >
                        <div
                            class="h-full rounded-full transition-all duration-500"
                            :class="healthPercentageBarClass"
                            :style="{ width: `${healthPercentage}%` }"
                        ></div>
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-2">
                        <p class="text-xs text-[var(--vibely-text-muted)]">
                            {{ systemHealth.summary.healthy }} of {{ systemHealth.summary.total }} required checks healthy
                        </p>
                        <span class="rounded-full px-2 py-1 text-[10px] font-black uppercase" :class="statusClasses(systemHealth.status)">
                            {{ statusLabel(systemHealth.status) }}
                        </span>
                    </div>
                    <p class="mt-2 text-xs text-[var(--vibely-text-muted)]">Checked {{ formatDate(systemHealth.checkedAt) }}</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">Healthy components</p>
                    <p class="mt-2 text-3xl font-black text-emerald-600 dark:text-emerald-300">{{ systemHealth.summary.healthy }}</p>
                    <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">of {{ systemHealth.summary.total }} required system and backend checks</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">Needs attention</p>
                    <p class="mt-2 text-3xl font-black text-amber-600 dark:text-amber-300">{{ systemHealth.summary.degraded }}</p>
                    <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">degraded components</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">Unavailable</p>
                    <p class="mt-2 text-3xl font-black text-red-600 dark:text-red-300">{{ systemHealth.summary.unavailable }}</p>
                    <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">failed system or provider checks</p>
                </article>
            </section>

            <section
                v-if="attentionChecks.length"
                aria-labelledby="operations-action-needed"
                class="vibely-panel border-l-4 border-amber-500 p-5 sm:p-6"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="operations-action-needed" class="text-lg font-black text-[var(--vibely-text)]">Action needed</h2>
                        <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                            {{ attentionChecks.length }} required {{ attentionChecks.length === 1 ? 'check needs' : 'checks need' }} attention. Optional connections are listed below and do not lower the health score.
                        </p>
                    </div>
                    <a href="#health-checks" class="text-sm font-bold text-brand hover:text-brand-hover">
                        View all diagnostics ↓
                    </a>
                </div>
                <ul class="mt-4 grid gap-3 lg:grid-cols-2">
                    <li
                        v-for="check in attentionChecks"
                        :key="check.key"
                        class="flex flex-col justify-between gap-3 rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-4 sm:flex-row sm:items-start"
                    >
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-bold text-[var(--vibely-text)]">{{ check.label }}</h3>
                                <span class="rounded-full px-2 py-1 text-[10px] font-black uppercase" :class="statusClasses(check.status)">
                                    {{ statusLabel(check.status) }}
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">{{ check.message }}</p>
                            <p v-if="check.fix" class="mt-2 text-xs leading-5 text-[var(--vibely-text-muted)]">{{ check.fix }}</p>
                        </div>
                        <Link
                            v-if="check.actionUrl"
                            :href="check.actionUrl"
                            class="shrink-0 text-sm font-bold text-brand hover:text-brand-hover"
                        >
                            {{ check.actionLabel || 'Open check' }} →
                        </Link>
                    </li>
                </ul>
            </section>

            <section>
                <div class="mb-4">
                    <h2 class="text-xl font-black text-[var(--vibely-text)]">Feature readiness</h2>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                        These dependency groups show which product capabilities are affected by each connection.
                    </p>
                </div>
                <div class="grid gap-4 lg:grid-cols-2">
                    <article v-for="feature in readiness" :key="feature.name" class="vibely-panel p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <h3 class="font-bold text-[var(--vibely-text)]">{{ feature.name }}</h3>
                            <span class="rounded-full px-2.5 py-1 text-[10px] font-black uppercase" :class="statusClasses(feature.status)">
                                {{ statusLabel(feature.status) }}
                            </span>
                        </div>
                        <p class="mt-3 text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">Depends on</p>
                        <p class="mt-1 text-sm text-[var(--vibely-text)]">{{ feature.dependencies }}</p>
                        <p class="mt-3 text-sm leading-5 text-[var(--vibely-text-muted)]">{{ feature.impact }}</p>
                        <p class="mt-2 text-sm font-medium" :class="feature.status === 'healthy' ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300'">
                            {{ feature.message }}
                        </p>
                        <Link v-if="feature.actionUrl" :href="feature.actionUrl" class="mt-4 inline-flex text-sm font-bold text-brand hover:text-brand-hover">
                            Review dependencies →
                        </Link>
                    </article>
                </div>
            </section>

            <section id="health-checks">
                <div class="mb-4">
                    <h2 class="text-xl font-black text-[var(--vibely-text)]">Infrastructure, workers &amp; public APIs</h2>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                        Optional provider checks remain visible here but do not affect the system health percentage. Probe errors show a safe diagnostic identifier; use the suggested fix before retrying.
                    </p>
                </div>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <article v-for="check in healthChecks" :key="check.key" class="vibely-panel p-5">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="font-bold text-[var(--vibely-text)]">{{ check.label }}</h3>
                            <span class="flex flex-wrap justify-end gap-1.5">
                                <span v-if="check.optional" class="rounded-full bg-sky-500/10 px-2.5 py-1 text-[10px] font-black uppercase text-sky-700 dark:text-sky-300">
                                    Optional
                                </span>
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-black uppercase" :class="statusClasses(check.status)">
                                    {{ statusLabel(check.status) }}
                                </span>
                            </span>
                        </div>
                        <p class="mt-3 text-sm text-[var(--vibely-text)]">{{ check.message }}</p>
                        <p class="mt-2 text-xs leading-5 text-[var(--vibely-text-muted)]">
                            <span class="font-bold">Impact:</span> {{ check.impact }}
                        </p>
                        <div v-if="check.metrics" class="mt-3 flex flex-wrap gap-2 text-[11px]">
                            <span v-if="check.metrics.driver" class="rounded-lg bg-[var(--vibely-surface-alt)] px-2 py-1">Driver: {{ check.metrics.driver }}</span>
                            <span v-if="check.metrics.pendingDefault !== undefined" class="rounded-lg bg-[var(--vibely-surface-alt)] px-2 py-1">Default queued: {{ check.metrics.pendingDefault }}</span>
                            <span v-if="check.metrics.pendingStems !== undefined" class="rounded-lg bg-[var(--vibely-surface-alt)] px-2 py-1">Stems queued: {{ check.metrics.pendingStems }}</span>
                            <span v-if="check.metrics.failedJobs !== undefined" class="rounded-lg bg-[var(--vibely-surface-alt)] px-2 py-1">Failed: {{ check.metrics.failedJobs }}</span>
                        </div>
                        <p v-if="check.lastSeen" class="mt-3 text-xs text-[var(--vibely-text-muted)]">
                            Last heartbeat: {{ formatDate(check.lastSeen) }}
                        </p>
                        <div v-if="check.fix || check.diagnostic" class="mt-4 rounded-xl border border-amber-500/20 bg-amber-500/5 p-3">
                            <p v-if="check.diagnostic" class="text-xs font-bold text-red-700 dark:text-red-300">
                                Diagnostic: {{ check.diagnostic }}
                            </p>
                            <p v-if="check.fix" class="mt-1 text-xs leading-5 text-[var(--vibely-text-muted)]">
                                <span class="font-bold text-[var(--vibely-text)]">How to fix:</span> {{ check.fix }}
                            </p>
                        </div>
                        <Link v-if="check.actionUrl" :href="check.actionUrl" class="mt-4 inline-flex text-sm font-bold text-brand hover:text-brand-hover">
                            {{ check.actionLabel || 'Open related operations' }} →
                        </Link>
                    </article>
                </div>
            </section>

            <section>
                <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="text-xl font-black text-[var(--vibely-text)]">External connections</h2>
                        <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                            Public APIs that need no key are checked automatically by the backend. Other providers show their latest connection test.
                        </p>
                    </div>
                    <Link :href="route('admin.api-keys.index')" class="text-sm font-bold text-brand hover:text-brand-hover">
                        Manage API connections →
                    </Link>
                </div>

                <div class="grid gap-4 lg:grid-cols-2">
                    <article v-for="integration in integrations" :key="integration.service" class="vibely-panel p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="font-bold text-[var(--vibely-text)]">{{ integration.label }}</h3>
                                <p class="mt-1 text-xs leading-5 text-[var(--vibely-text-muted)]">{{ integration.purpose }}</p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-black uppercase" :class="statusClasses(integration.optional ? 'optional' : integration.status)">
                                <svg
                                    v-if="integration.backendChecked && integration.status === 'connected'"
                                    class="h-3.5 w-3.5 animate-pulse"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="m5 12 4 4L19 6"></path>
                                </svg>
                                {{ statusLabel(integration.optional ? 'optional' : integration.status) }}
                            </span>
                        </div>
                        <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-[var(--vibely-text-muted)]">
                            <span>
                                {{ integration.optional
                                    ? ['gemini', 'openai'].includes(integration.service)
                                        ? 'Optional; the other AI provider is connected'
                                        : 'Optional; this connection does not affect health score'
                                    : integration.configured
                                        ? 'Credentials / public endpoint available'
                                        : 'Required credentials missing' }}
                            </span>
                            <span>Last tested: {{ formatDate(integration.lastTestedAt) }}</span>
                        </div>
                        <p v-if="testMessages[integration.service]" class="mt-3 rounded-lg p-3 text-sm"
                            :class="testMessages[integration.service].status === 'connected'
                                ? 'bg-emerald-500/5 text-emerald-700 dark:text-emerald-300'
                                : 'bg-red-500/5 text-red-700 dark:text-red-300'"
                            role="status"
                        >
                            {{ testMessages[integration.service].message }}
                        </p>
                        <p v-else-if="integration.lastTestMessage" class="mt-3 rounded-lg bg-[var(--vibely-surface-alt)] p-3 text-sm text-[var(--vibely-text-muted)]">
                            {{ integration.lastTestMessage }}
                        </p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <button
                                type="button"
                                :disabled="testingServices[integration.service]"
                                class="vibely-secondary-button px-3 py-2 text-xs disabled:cursor-wait disabled:opacity-60"
                                @click="testConnection(integration)"
                            >
                                {{ testingServices[integration.service] ? 'Testing…' : 'Test connection' }}
                            </button>
                            <Link :href="integration.settingsUrl" class="vibely-secondary-button px-3 py-2 text-xs">
                                Configure
                            </Link>
                            <a
                                :href="integration.docsUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-11 items-center px-3 text-xs font-bold text-brand hover:text-brand-hover"
                            >
                                Setup guide ↗
                            </a>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
