<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ workspace: Object });
</script>

<template>
    <Head :title="workspace.name" />
    <AdminLayout>
        <template #header>{{ workspace.name }}</template>

        <div class="space-y-6">
            <section class="vibely-panel p-6">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-widest text-[var(--vibely-primary)]">Workspace detail</p>
                        <h1 class="mt-1 text-2xl font-black text-[var(--vibely-text)]">{{ workspace.name }}</h1>
                        <p class="mt-2 text-sm text-[var(--vibely-text-muted)]">{{ workspace.description || 'No description' }}</p>
                    </div>
                    <Link :href="route('admin.workspaces.index')" class="rounded-lg border border-[var(--vibely-border)] px-4 py-2 text-sm font-bold">Back to workspaces</Link>
                </div>
                <div class="mt-5 flex flex-wrap gap-2">
                    <span class="rounded-full border border-[var(--vibely-border)] px-3 py-1 text-xs text-[var(--vibely-text-muted)]">Owner: {{ workspace.owner?.name || 'Unknown' }}</span>
                    <span class="rounded-full border border-[var(--vibely-border)] px-3 py-1 text-xs" :class="workspace.spotify_shared ? 'text-[var(--vibely-primary)]' : 'text-[var(--vibely-text-muted)]'">
                        Spotify: {{ workspace.spotify_shared ? 'Explicitly shared' : 'Not shared' }}
                    </span>
                </div>
            </section>

            <div class="grid lg:grid-cols-2 gap-6">
                <section class="vibely-panel p-6">
                    <h2 class="text-lg font-black text-[var(--vibely-text)]">Members</h2>
                    <div v-if="workspace.memberships.length" class="mt-4 divide-y divide-[var(--vibely-border)]">
                        <article v-for="membership in workspace.memberships" :key="membership.id" class="flex items-center justify-between gap-3 py-3">
                            <div>
                                <p class="text-sm font-bold text-[var(--vibely-text)]">{{ membership.user?.name || 'Unknown member' }}</p>
                                <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">{{ membership.user?.email }}</p>
                            </div>
                            <span class="capitalize text-xs font-bold text-[var(--vibely-primary)]">{{ membership.role }}</span>
                        </article>
                    </div>
                    <p v-else class="mt-4 text-sm text-[var(--vibely-text-muted)]">No members.</p>
                </section>

                <section class="vibely-panel p-6">
                    <h2 class="text-lg font-black text-[var(--vibely-text)]">Invitations</h2>
                    <div v-if="workspace.invitations.length" class="mt-4 divide-y divide-[var(--vibely-border)]">
                        <article v-for="invitation in workspace.invitations" :key="invitation.id" class="flex items-center justify-between gap-3 py-3">
                            <div>
                                <p class="text-sm font-bold text-[var(--vibely-text)]">{{ invitation.email }}</p>
                                <p class="mt-1 text-xs capitalize text-[var(--vibely-text-muted)]">{{ invitation.role }}</p>
                            </div>
                            <span class="text-xs font-bold" :class="invitation.accepted_at ? 'text-[var(--vibely-primary)]' : invitation.rejected_at ? 'text-red-500' : 'text-[var(--vibely-text-muted)]'">
                                {{ invitation.accepted_at ? 'Accepted' : invitation.rejected_at ? 'Declined' : 'Pending' }}
                            </span>
                        </article>
                    </div>
                    <p v-else class="mt-4 text-sm text-[var(--vibely-text-muted)]">No invitations.</p>
                </section>
            </div>

            <section class="vibely-panel p-6">
                <h2 class="text-lg font-black text-[var(--vibely-text)]">Recent activity</h2>
                <div v-if="workspace.activity_logs.length" class="mt-4 divide-y divide-[var(--vibely-border)]">
                    <article v-for="activity in workspace.activity_logs" :key="activity.id" class="flex items-center justify-between gap-3 py-3">
                        <div>
                            <p class="text-sm font-bold text-[var(--vibely-text)]">{{ activity.action }}</p>
                            <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">{{ activity.user || 'System' }}</p>
                        </div>
                        <time class="shrink-0 text-xs text-[var(--vibely-text-muted)]">{{ new Date(activity.created_at).toLocaleString() }}</time>
                    </article>
                </div>
                <p v-else class="mt-4 text-sm text-[var(--vibely-text-muted)]">No activity recorded.</p>
            </section>
        </div>
    </AdminLayout>
</template>
