<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    workspaces: Object,
    stats: Object,
    recent_activity: Array,
});
</script>

<template>
    <Head title="Workspace Administration" />
    <AdminLayout>
        <template #header>Workspace Administration</template>

        <div class="space-y-6">
            <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">Workspaces</p>
                    <p class="mt-2 text-2xl font-black text-[var(--vibely-text)]">{{ stats.workspace_count }}</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">Memberships</p>
                    <p class="mt-2 text-2xl font-black text-[var(--vibely-text)]">{{ stats.membership_count }}</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">Pending invitations</p>
                    <p class="mt-2 text-2xl font-black text-[var(--vibely-text)]">{{ stats.pending_invitation_count }}</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">Activity events</p>
                    <p class="mt-2 text-2xl font-black text-[var(--vibely-text)]">{{ stats.activity_count }}</p>
                </article>
            </div>

            <section class="vibely-panel p-6">
                <h2 class="text-lg font-black text-[var(--vibely-text)]">Workspaces</h2>
                <div v-if="workspaces.data.length" class="mt-4 divide-y divide-[var(--vibely-border)]">
                    <Link v-for="workspace in workspaces.data" :key="workspace.id" :href="route('admin.workspaces.show', workspace.id)" class="flex items-center justify-between gap-4 py-4">
                        <div class="min-w-0">
                            <p class="font-bold text-[var(--vibely-text)]">{{ workspace.name }}</p>
                            <p class="mt-1 truncate text-xs text-[var(--vibely-text-muted)]">{{ workspace.description || 'No description' }} · Owner: {{ workspace.owner?.name || 'Unknown' }}</p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="text-sm font-bold text-[var(--vibely-primary)]">{{ workspace.member_count }} members</p>
                            <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">{{ workspace.invitation_count }} invitations</p>
                        </div>
                    </Link>
                </div>
                <p v-else class="mt-4 text-sm text-[var(--vibely-text-muted)]">No workspaces exist yet.</p>

                <nav v-if="workspaces.links?.length" class="mt-5 flex flex-wrap gap-2">
                    <button v-for="link in workspaces.links" :key="link.label" :disabled="!link.url" @click="link.url && router.visit(link.url)" class="rounded-lg border border-[var(--vibely-border)] px-3 py-1.5 text-xs" :class="link.active ? 'bg-[var(--vibely-primary)] text-black' : 'text-[var(--vibely-text-muted)]'" v-html="link.label"></button>
                </nav>
            </section>

            <section class="vibely-panel p-6">
                <h2 class="text-lg font-black text-[var(--vibely-text)]">Recent workspace activity</h2>
                <div v-if="recent_activity.length" class="mt-4 divide-y divide-[var(--vibely-border)]">
                    <article v-for="activity in recent_activity" :key="activity.id" class="flex items-center justify-between gap-3 py-3">
                        <div>
                            <p class="text-sm font-bold text-[var(--vibely-text)]">{{ activity.action }}</p>
                            <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">{{ activity.user || 'System' }} · Workspace {{ activity.workspace_id }}</p>
                        </div>
                        <time class="shrink-0 text-xs text-[var(--vibely-text-muted)]">{{ new Date(activity.created_at).toLocaleString() }}</time>
                    </article>
                </div>
                <p v-else class="mt-4 text-sm text-[var(--vibely-text-muted)]">No workspace activity recorded.</p>
            </section>
        </div>
    </AdminLayout>
</template>
