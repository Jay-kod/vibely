<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { confirmAction } from '@/Composables/useActionAlerts';

const props = defineProps({
    connection: Object,
});

const formatDate = (value) => value ? new Date(value).toLocaleString() : '—';

const disconnectSpotify = async () => {
    if (!props.connection || props.connection.revoked_at) return;

    const confirmed = await confirmAction({
        title: 'Disconnect Spotify?',
        message: 'Spotify access will be removed, stored tokens will be cleared, and any workspace shares will be revoked.',
        confirmLabel: 'Disconnect Spotify',
    });

    if (confirmed) {
        router.post(route('user.spotify.disconnect'), { confirmed: true }, {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Connected Accounts" />

    <AuthenticatedLayout>
        <template #header>Connected Accounts</template>

        <div class="mx-auto max-w-5xl space-y-6 pb-8">
            <section class="vibely-panel p-6 sm:p-8">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[var(--vibely-primary)]">Account settings</p>
                <h1 class="mt-2 text-2xl font-black text-[var(--vibely-text)]">Connected accounts</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-[var(--vibely-text-muted)]">
                    Manage the Spotify account Vibely uses for your playlists and saved songs. Reconnect any time to retry authorization or renew access.
                </p>
            </section>

            <section class="vibely-panel p-6 sm:p-8">
                <div class="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex min-w-0 items-start gap-4">
                        <img
                            v-if="connection?.image_url"
                            :src="connection.image_url"
                            alt=""
                            class="h-14 w-14 shrink-0 rounded-full object-cover"
                            referrerpolicy="no-referrer"
                        >
                        <div v-else class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-green-500/10 text-lg font-black text-green-600" aria-hidden="true">
                            S
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-black text-[var(--vibely-text)]">
                                    {{ connection?.display_name || 'Spotify' }}
                                </h2>
                                <span
                                    v-if="connection"
                                    class="rounded-full px-2.5 py-1 text-[11px] font-bold"
                                    :class="connection.revoked_at
                                        ? 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'
                                        : 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300'"
                                >
                                    {{ connection.revoked_at ? 'Disconnected' : 'Connected' }}
                                </span>
                            </div>
                            <p v-if="connection" class="mt-1 break-all text-sm text-[var(--vibely-text-muted)]">
                                Spotify ID: {{ connection.spotify_user_id || 'Unavailable' }}
                            </p>
                            <p v-else class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                                No Spotify account is currently linked to your Vibely account.
                            </p>
                            <p v-if="connection?.product || connection?.country" class="mt-2 text-xs capitalize text-[var(--vibely-text-muted)]">
                                {{ [connection.product, connection.country].filter(Boolean).join(' · ') }}
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <a
                            :href="route('user.spotify.connect')"
                            class="vibely-primary-button min-h-10"
                        >
                            {{ connection ? 'Retry connection' : 'Connect Spotify' }}
                        </a>
                        <button
                            v-if="connection && !connection.revoked_at"
                            type="button"
                            class="rounded-xl border border-red-500/40 px-4 py-2 text-sm font-bold text-red-600 transition-colors hover:bg-red-500/10 dark:text-red-400"
                            @click="disconnectSpotify"
                        >
                            Disconnect
                        </button>
                    </div>
                </div>

                <dl v-if="connection" class="mt-6 grid gap-4 border-t border-[var(--vibely-border)] pt-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">Connected on</dt>
                        <dd class="mt-1 text-sm font-semibold text-[var(--vibely-text)]">{{ formatDate(connection.connected_at) }}</dd>
                    </div>
                    <div v-if="connection.revoked_at">
                        <dt class="text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">Disconnected on</dt>
                        <dd class="mt-1 text-sm font-semibold text-[var(--vibely-text)]">{{ formatDate(connection.revoked_at) }}</dd>
                    </div>
                    <div v-if="connection.scopes.length" class="sm:col-span-2">
                        <dt class="text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">Granted permissions</dt>
                        <dd class="mt-2 flex flex-wrap gap-2">
                            <span
                                v-for="scope in connection.scopes"
                                :key="scope"
                                class="rounded-full border border-[var(--vibely-border)] px-2.5 py-1 text-xs text-[var(--vibely-text-muted)]"
                            >
                                {{ scope }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="flex flex-col gap-3 rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-bold text-[var(--vibely-text)]">Need to manage your playlists?</h2>
                    <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">Open Spotify Studio to browse playlists and your Liked Songs.</p>
                </div>
                <Link :href="route('user.spotify.index')" class="vibely-secondary-button shrink-0">
                    Open Spotify Studio
                </Link>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
