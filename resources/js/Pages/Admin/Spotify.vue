<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    integration: Object,
    account_count: Number,
    workspace_share_count: Number,
    workspace_count: Number,
    recent_operations: Array,
});
</script>

<template>
    <Head title="Spotify Administration" />
    <AdminLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Spotify Administration</h2>
        </template>

        <div class="mx-auto max-w-7xl space-y-6 pb-8">
            <section class="vibely-panel flex flex-col gap-6 p-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-3xl">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[var(--vibely-primary)]">Spotify control center</p>
                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        <h1 class="text-2xl font-black tracking-tight text-[var(--vibely-text)] sm:text-3xl">Spotify integration</h1>
                        <span
                            class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-bold"
                            :class="integration.configured
                                ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-900/20 dark:text-green-300'
                                : 'border-red-200 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300'"
                        >
                            <span class="h-1.5 w-1.5 rounded-full" :class="integration.configured ? 'bg-green-500' : 'bg-red-500'"></span>
                            {{ integration.configured ? 'Credentials configured' : 'Setup required' }}
                        </span>
                    </div>
                    <p class="mt-2 text-sm leading-6 text-[var(--vibely-text-muted)]">
                        Review Spotify OAuth readiness, callback settings, connected accounts, and recent activity.
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-3">
                    <Link :href="route('admin.api-keys.show', 'spotify')" class="vibely-primary-button">
                        Manage Spotify credentials
                    </Link>
                    <Link :href="route('admin.spotify.accounts.index')" class="vibely-secondary-button">
                        Manage connected accounts
                    </Link>
                    <a
                        href="https://developer.spotify.com/dashboard"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="vibely-secondary-button"
                    >
                        Spotify Developer Dashboard
                        <svg class="ml-1 inline h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                    </a>
                </div>
            </section>

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Spotify overview">
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">Integration status</p>
                    <p class="mt-2 text-2xl font-black" :class="integration.configured ? 'text-[var(--vibely-primary)]' : 'text-red-500'">
                        {{ integration.configured ? 'Configured' : 'Not configured' }}
                    </p>
                    <p class="mt-1 text-xs capitalize text-[var(--vibely-text-muted)]">Source: {{ integration.source }}</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">Connected accounts</p>
                    <p class="mt-2 text-3xl font-black text-[var(--vibely-text)]">{{ account_count }}</p>
                    <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">Active user connections</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">Workspace shares</p>
                    <p class="mt-2 text-3xl font-black text-[var(--vibely-text)]">{{ workspace_share_count }}</p>
                    <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">Active shared connections</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">Workspaces</p>
                    <p class="mt-2 text-3xl font-black text-[var(--vibely-text)]">{{ workspace_count }}</p>
                    <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">Available in Vibely</p>
                </article>
            </section>

            <section class="grid gap-6 xl:grid-cols-2">
                <article class="vibely-panel p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[var(--vibely-primary)]">Setup guide</p>
                            <h2 class="mt-1 text-lg font-black text-[var(--vibely-text)]">Get OAuth ready</h2>
                            <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">Complete these steps before users connect their Spotify accounts.</p>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-3 py-1 text-xs font-bold"
                            :class="integration.oauth_ready ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300'"
                        >
                            {{ integration.oauth_ready ? 'Ready' : 'Action needed' }}
                        </span>
                    </div>

                    <ol class="mt-5 space-y-4">
                        <li class="flex gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand/10 text-xs font-black text-brand">1</span>
                            <div>
                                <p class="text-sm font-bold text-[var(--vibely-text)]">Add your Spotify app credentials</p>
                                <p class="mt-1 text-xs leading-5 text-[var(--vibely-text-muted)]">Save the Client ID and Client Secret on the Spotify connection page.</p>
                            </div>
                        </li>
                        <li class="flex gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand/10 text-xs font-black text-brand">2</span>
                            <div>
                                <p class="text-sm font-bold text-[var(--vibely-text)]">Register the exact redirect URI</p>
                                <p class="mt-1 text-xs leading-5 text-[var(--vibely-text-muted)]">Copy the URI below into your Spotify app settings. It must match exactly.</p>
                            </div>
                        </li>
                        <li class="flex gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand/10 text-xs font-black text-brand">3</span>
                            <div>
                                <p class="text-sm font-bold text-[var(--vibely-text)]">Authorize a Spotify account</p>
                                <p class="mt-1 text-xs leading-5 text-[var(--vibely-text-muted)]">Start the connection from Spotify Studio to complete OAuth.</p>
                            </div>
                        </li>
                    </ol>

                    <div class="mt-5 rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">Registered redirect URI</p>
                        <p class="mt-2 break-all font-mono text-xs leading-5 text-[var(--vibely-text)]">{{ integration.redirect_uri }}</p>
                    </div>
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[var(--vibely-border)] pt-4">
                        <p class="text-xs text-[var(--vibely-text-muted)]">
                            {{ integration.last_tested_at ? 'Last tested ' + new Date(integration.last_tested_at).toLocaleString() : 'No connection test recorded' }}
                        </p>
                        <Link :href="route('admin.api-keys.show', 'spotify')" class="text-sm font-bold text-[var(--vibely-primary)] hover:underline">
                            Configure credentials <span aria-hidden="true">→</span>
                        </Link>
                    </div>
                </article>

                <article class="vibely-panel p-6">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[var(--vibely-primary)]">OAuth diagnostics</p>
                    <h2 class="mt-1 text-lg font-black text-[var(--vibely-text)]">Callback & permissions</h2>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">These are the callback endpoint and permissions used by the Spotify authorization flow.</p>

                    <div class="mt-5 space-y-4">
                        <div class="rounded-xl border border-[var(--vibely-border)] p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">Callback route</p>
                            <p class="mt-2 break-all font-mono text-xs leading-5 text-[var(--vibely-text)]">{{ integration.callback_route }}</p>
                        </div>
                        <div class="rounded-xl border border-[var(--vibely-border)] p-4">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">Requested scopes</p>
                                <span class="text-xs text-[var(--vibely-text-muted)]">{{ integration.scopes.length }} permissions</span>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <span
                                    v-for="scope in integration.scopes"
                                    :key="scope"
                                    class="rounded-full border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] px-3 py-1 text-xs font-medium text-[var(--vibely-text-muted)]"
                                >
                                    {{ scope }}
                                </span>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-4">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand/10 text-xs font-black text-brand" aria-hidden="true">i</span>
                            <p class="text-xs leading-5 text-[var(--vibely-text-muted)]">
                                The callback URL and redirect URI must use the same host and scheme configured for this environment.
                            </p>
                        </div>
                    </div>
                </article>
            </section>

            <section class="vibely-panel overflow-hidden">
                <div class="flex flex-col gap-1 border-b border-[var(--vibely-border)] px-6 py-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-[var(--vibely-primary)]">Activity</p>
                        <h2 class="mt-1 text-lg font-black text-[var(--vibely-text)]">Recent Spotify operations</h2>
                    </div>
                    <p class="text-xs text-[var(--vibely-text-muted)]">Latest {{ recent_operations.length }} recorded operations</p>
                </div>

                <div v-if="recent_operations.length" class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="bg-[var(--vibely-surface-alt)] text-xs uppercase tracking-wide text-[var(--vibely-text-muted)]">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-bold">Operation</th>
                                <th scope="col" class="px-6 py-3 font-bold">Resource</th>
                                <th scope="col" class="px-6 py-3 font-bold">Status</th>
                                <th scope="col" class="px-6 py-3 font-bold">Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(operation, index) in recent_operations" :key="index" class="border-t border-[var(--vibely-border)]">
                                <td class="px-6 py-4 font-semibold text-[var(--vibely-text)]">{{ operation.operation }}</td>
                                <td class="px-6 py-4 text-[var(--vibely-text-muted)]">{{ operation.resource || '—' }}</td>
                                <td class="px-6 py-4">
                                    <span
                                        class="rounded-full px-2.5 py-1 text-xs font-bold capitalize"
                                        :class="operation.status === 'success'
                                            ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300'
                                            : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300'"
                                    >
                                        {{ operation.status }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-[var(--vibely-text-muted)]">
                                    <time :datetime="operation.created_at">{{ new Date(operation.created_at).toLocaleString() }}</time>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="px-6 py-12 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-brand/10 text-brand" aria-hidden="true">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h8m-8 4h8m-8 4h5m5 5H6a2 2 0 01-2-2V6a2 2 0 012-2h8l5 5v9a2 2 0 01-2 2z"/></svg>
                    </div>
                    <h3 class="mt-3 text-sm font-bold text-[var(--vibely-text)]">No Spotify activity yet</h3>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">Operations will appear here after users connect and use Spotify features.</p>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
