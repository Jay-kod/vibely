<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import debounce from 'lodash/debounce';
import { confirmAction } from '@/Composables/useActionAlerts';

const props = defineProps({
    connections: Object,
    filters: Object,
    stats: Object,
});

const search = ref(props.filters.search || '');

watch(search, debounce((value) => {
    router.get(route('admin.spotify.accounts.index'), { search: value }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}, 300));

const formatDate = (value) => value ? new Date(value).toLocaleString() : '—';

const disconnectAccount = async (connection) => {
    const confirmed = await confirmAction({
        title: 'Disconnect Spotify account?',
        message: `The connection for ${connection.user?.name || 'this user'} will be revoked, stored tokens cleared, and workspace shares disabled. The connection record will remain.`,
        confirmLabel: 'Disconnect account',
    });

    if (confirmed) {
        router.post(route('admin.spotify.accounts.disconnect', connection.id), { confirmed: true }, {
            preserveScroll: true,
        });
    }
};

const deleteAccount = async (connection) => {
    const confirmed = await confirmAction({
        title: 'Delete Spotify connection?',
        message: `The connection for ${connection.user?.name || 'this user'} and its workspace shares will be permanently removed. The Vibely user account will not be deleted.`,
        confirmLabel: 'Delete connection',
    });

    if (confirmed) {
        router.delete(route('admin.spotify.accounts.destroy', connection.id), {
            data: { confirmed: true },
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Connected Spotify Accounts" />

    <AdminLayout>
        <template #header>Connected Spotify Accounts</template>

        <div class="space-y-6">
            <section class="grid gap-4 sm:grid-cols-3">
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">Total connections</p>
                    <p class="mt-2 text-3xl font-black text-[var(--vibely-text)]">{{ stats.total }}</p>
                    <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">Spotify profiles linked to Vibely accounts</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">Connected</p>
                    <p class="mt-2 text-3xl font-black text-green-600 dark:text-green-400">{{ stats.connected }}</p>
                    <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">Active credentials stored</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">Disconnected</p>
                    <p class="mt-2 text-3xl font-black text-[var(--vibely-text)]">{{ stats.disconnected }}</p>
                    <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">Revoked connection records</p>
                </article>
            </section>

            <section class="vibely-panel overflow-hidden">
                <div class="flex flex-col gap-4 border-b border-[var(--vibely-border)] p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-lg font-black text-[var(--vibely-text)]">Spotify accounts by Vibely user</h1>
                        <p class="mt-1 max-w-2xl text-sm text-[var(--vibely-text-muted)]">
                            Disconnect to revoke access while retaining the record, or delete to permanently remove the connection and workspace shares.
                        </p>
                    </div>
                    <label class="sr-only" for="spotify-account-search">Search connected accounts</label>
                    <input
                        id="spotify-account-search"
                        v-model="search"
                        type="search"
                        placeholder="Search Spotify or Vibely user..."
                        class="w-full rounded-xl border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-sm text-[var(--vibely-text)] placeholder:text-[var(--vibely-text-muted)] focus:border-[var(--vibely-primary)] focus:ring-[var(--vibely-primary)] sm:max-w-sm"
                    >
                </div>

                <div v-if="connections.data.length" class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="bg-[var(--vibely-surface-alt)] text-xs uppercase tracking-wide text-[var(--vibely-text-muted)]">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-bold">Spotify account</th>
                                <th scope="col" class="px-5 py-3 font-bold">Connected Vibely user</th>
                                <th scope="col" class="px-5 py-3 font-bold">Status</th>
                                <th scope="col" class="px-5 py-3 font-bold">Connected on</th>
                                <th scope="col" class="px-5 py-3 text-right font-bold">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="connection in connections.data" :key="connection.id" class="border-t border-[var(--vibely-border)]">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <img
                                            v-if="connection.image_url"
                                            :src="connection.image_url"
                                            alt=""
                                            class="h-10 w-10 rounded-full object-cover"
                                            referrerpolicy="no-referrer"
                                        >
                                        <div v-else class="flex h-10 w-10 items-center justify-center rounded-full bg-green-500/10 text-xs font-black text-green-600">SP</div>
                                        <div class="min-w-0">
                                            <p class="font-bold text-[var(--vibely-text)]">{{ connection.display_name || 'Spotify user' }}</p>
                                            <p class="mt-1 break-all font-mono text-xs text-[var(--vibely-text-muted)]">{{ connection.spotify_user_id || 'No Spotify ID' }}</p>
                                            <p v-if="connection.product || connection.country" class="mt-1 text-xs capitalize text-[var(--vibely-text-muted)]">
                                                {{ [connection.product, connection.country].filter(Boolean).join(' · ') }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div v-if="connection.user">
                                        <Link
                                            v-if="connection.user.role === 'user'"
                                            :href="route('admin.users.show', connection.user.id)"
                                            class="font-bold text-[var(--vibely-primary)] hover:underline"
                                        >
                                            {{ connection.user.name }}
                                        </Link>
                                        <p v-else class="font-bold text-[var(--vibely-text)]">{{ connection.user.name }}</p>
                                        <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">{{ connection.user.email }}</p>
                                        <p class="mt-1 text-[10px] uppercase tracking-wide text-[var(--vibely-text-muted)]">User ID {{ connection.user.id }}</p>
                                    </div>
                                    <p v-else class="text-sm text-[var(--vibely-text-muted)]">User unavailable</p>
                                </td>
                                <td class="px-5 py-4">
                                    <span
                                        class="rounded-full px-2.5 py-1 text-xs font-bold"
                                        :class="connection.revoked_at
                                            ? 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'
                                            : 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300'"
                                    >
                                        {{ connection.revoked_at ? 'Disconnected' : 'Connected' }}
                                    </span>
                                    <p v-if="connection.revoked_at" class="mt-1 text-xs text-[var(--vibely-text-muted)]">
                                        {{ formatDate(connection.revoked_at) }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-xs text-[var(--vibely-text-muted)]">
                                    {{ formatDate(connection.connected_at) }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-2">
                                        <button
                                            v-if="!connection.revoked_at"
                                            type="button"
                                            class="rounded-lg border border-amber-500/40 px-3 py-1.5 text-xs font-bold text-amber-700 hover:bg-amber-500/10 dark:text-amber-300"
                                            @click="disconnectAccount(connection)"
                                        >
                                            Disconnect
                                        </button>
                                        <button
                                            type="button"
                                            class="rounded-lg border border-red-500/40 px-3 py-1.5 text-xs font-bold text-red-600 hover:bg-red-500/10 dark:text-red-400"
                                            @click="deleteAccount(connection)"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="px-6 py-12 text-center">
                    <h2 class="font-bold text-[var(--vibely-text)]">
                        {{ search ? 'No matching Spotify accounts' : 'No Spotify accounts connected' }}
                    </h2>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                        {{ search ? 'Try another Spotify account name, ID, or Vibely user.' : 'User connections will appear here after they authorize Spotify.' }}
                    </p>
                </div>

                <nav v-if="connections.links?.length > 3" class="flex flex-wrap justify-end gap-2 border-t border-[var(--vibely-border)] p-4" aria-label="Pagination">
                    <Link
                        v-for="(link, index) in connections.links"
                        :key="index"
                        :href="link.url || '#'"
                        v-html="link.label"
                        :aria-disabled="!link.url"
                        class="rounded-lg border border-[var(--vibely-border)] px-3 py-1.5 text-xs font-bold"
                        :class="[
                            link.active ? 'bg-[var(--vibely-primary)] text-black' : 'text-[var(--vibely-text-muted)]',
                            !link.url ? 'pointer-events-none opacity-50' : 'hover:bg-[var(--vibely-surface-alt)]',
                        ]"
                    />
                </nav>
            </section>
        </div>
    </AdminLayout>
</template>
