<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PremiumLockNotice from '@/Components/PremiumLockNotice.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { confirmAction } from '@/Composables/useActionAlerts';

const props = defineProps({
    workspaces: Array,
    active_workspace_id: [Number, String, null],
});

const form = useForm({
    name: '',
    description: '',
});

const inviteForm = useForm({
    email: '',
    role: 'member',
});

const createWorkspace = () => form.post(route('user.workspaces.store'), {
    preserveScroll: true,
    onSuccess: () => form.reset(),
});

const inviteMember = (workspaceId) => inviteForm.post(route('user.workspaces.invitations.store', workspaceId), {
    preserveScroll: true,
    onSuccess: () => inviteForm.reset(),
});

const settingsForms = ref({});

const settingsFor = (workspace) => {
    if (!settingsForms.value[workspace.id]) {
        settingsForms.value[workspace.id] = {
            name: workspace.name,
            description: workspace.description || '',
            spotify_sharing: Boolean(workspace.settings?.spotify_sharing),
        };
    }
    return settingsForms.value[workspace.id];
};

const updateWorkspace = (workspace) => {
    const form = settingsFor(workspace);
    router.put(route('user.workspaces.update', workspace.id), form, { preserveScroll: true });
};

const updateMemberRole = (workspace, membership, role) => {
    router.put(route('user.workspaces.memberships.update', [workspace.id, membership.id]), {
        role,
    }, { preserveScroll: true });
};

const removeMember = async (workspace, membership) => {
    const memberName = membership.user?.name || 'this member';
    const confirmed = await confirmAction({
        title: 'Remove workspace member?',
        message: `${memberName} will lose access to ${workspace.name}.`,
        confirmLabel: 'Remove member',
    });
    if (!confirmed) return;

    router.delete(route('user.workspaces.memberships.destroy', [workspace.id, membership.id]), {
        preserveScroll: true,
    });
};

const shareSpotify = async (workspace) => {
    const confirmed = await confirmAction({
        title: 'Authorise Spotify sharing?',
        message: `This allows members of ${workspace.name} to use your Spotify connection for workspace actions.`,
        confirmLabel: 'Authorise sharing',
        tone: 'primary',
    });
    if (confirmed) router.post(route('user.workspaces.spotify.share', workspace.id));
};

const revokeSpotify = async (workspace) => {
    const confirmed = await confirmAction({
        title: 'Revoke Spotify sharing?',
        message: `Members of ${workspace.name} will no longer be able to use your Spotify connection.`,
        confirmLabel: 'Revoke sharing',
    });
    if (confirmed) router.delete(route('user.workspaces.spotify.revoke', workspace.id));
};

const switchWorkspace = (workspace) => {
    router.post(route('user.workspaces.switch', workspace.id), {}, { preserveScroll: true });
};
</script>

<template>
    <Head title="Workspaces" />
    <AuthenticatedLayout>
        <template #header>Workspaces</template>

        <div class="grid lg:grid-cols-3 gap-6">
            <section class="lg:col-span-2 vibely-panel p-6">
                <h2 class="text-xl font-black text-[var(--vibely-text)]">Your workspaces</h2>
                <div v-if="workspaces.length" class="mt-4 space-y-3">
                    <article v-for="workspace in workspaces" :key="workspace.id" class="rounded-xl border border-[var(--vibely-border)] p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-bold text-[var(--vibely-text)]">{{ workspace.name }}</h3>
                                <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">{{ workspace.description || 'No description' }}</p>
                            </div>
                            <span class="rounded-full bg-[var(--vibely-surface-alt)] px-3 py-1 text-xs font-bold">
                                {{ workspace.owner_id === $page.props.auth.user.id ? 'Owner' : 'Member' }}
                            </span>
                        </div>
                        <div class="mt-3 flex items-center gap-2">
                            <button @click="switchWorkspace(workspace)" class="rounded-lg border px-3 py-1.5 text-xs font-bold" :class="Number(active_workspace_id) === workspace.id ? 'border-[var(--vibely-primary)] text-[var(--vibely-primary)]' : 'border-[var(--vibely-border)] text-[var(--vibely-text-muted)]'">
                                {{ Number(active_workspace_id) === workspace.id ? 'Active' : 'Switch workspace' }}
                            </button>
                        </div>
                        <div v-if="workspace.owner_id === $page.props.auth.user.id" class="mt-4 space-y-2">
                            <PremiumLockNotice
                                v-if="workspace.collaboration_locked"
                                compact
                                title="Workspace collaboration locked"
                                description="Sharing Spotify and inviting members require the workspace owner to have Premium."
                            />
                            <div class="flex gap-2">
                                <button
                                    :disabled="workspace.collaboration_locked"
                                    @click="shareSpotify(workspace)"
                                    class="rounded-lg border border-[var(--vibely-border)] px-3 py-2 text-sm font-bold disabled:opacity-50"
                                >
                                    {{ workspace.collaboration_locked ? '🔒 Authorise Spotify' : 'Authorise Spotify' }}
                                </button>
                                <button @click="revokeSpotify(workspace)" class="rounded-lg border border-red-400/60 px-3 py-2 text-sm font-bold text-red-500">
                                    Revoke Spotify
                                </button>
                            </div>
                        </div>
                        <div v-if="workspace.owner_id === $page.props.auth.user.id" class="mt-4 grid md:grid-cols-2 gap-4 border-t border-[var(--vibely-border)] pt-4">
                            <form class="space-y-3" @submit.prevent="updateWorkspace(workspace)">
                                <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">Workspace settings</p>
                                <input v-model="settingsFor(workspace).name" required maxlength="80" placeholder="Workspace name" class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                                <textarea v-model="settingsFor(workspace).description" maxlength="500" placeholder="Purpose" class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"></textarea>
                                <label class="flex items-center gap-2 text-sm text-[var(--vibely-text-muted)]">
                                    <input v-model="settingsFor(workspace).spotify_sharing" type="checkbox" /> Allow workspace Spotify sharing
                                </label>
                                <button type="submit" class="vibely-primary-button px-4 py-2 text-sm">Save settings</button>
                            </form>

                            <div>
                                <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">Members</p>
                                <div class="mt-2 space-y-2">
                                    <article v-for="membership in workspace.memberships" :key="membership.id" class="flex items-center justify-between gap-2 rounded-lg border border-[var(--vibely-border)] p-2">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-[var(--vibely-text)]">{{ membership.user?.name || 'Unknown member' }}</p>
                                            <p class="truncate text-xs text-[var(--vibely-text-muted)]">{{ membership.user?.email }}</p>
                                        </div>
                                        <div v-if="membership.role !== 'owner'" class="flex items-center gap-1">
                                            <select :value="membership.role" @change="updateMemberRole(workspace, membership, $event.target.value)" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-xs text-[var(--vibely-text)]">
                                                <option value="administrator">Administrator</option>
                                                <option value="manager">Manager</option>
                                                <option value="member">Member</option>
                                            </select>
                                            <button type="button" @click="removeMember(workspace, membership)" class="rounded-lg border border-red-400/50 px-2 py-1 text-xs font-bold text-red-500">Remove</button>
                                        </div>
                                        <span v-else class="text-xs font-bold text-[var(--vibely-primary)]">Owner</span>
                                    </article>
                                </div>
                            </div>
                        </div>
                        <div v-if="(workspace.activity_logs || workspace.activityLogs)?.length" class="mt-4 border-t border-[var(--vibely-border)] pt-4">
                            <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">Recent activity</p>
                            <div class="mt-2 space-y-1">
                                <p v-for="activity in (workspace.activity_logs || workspace.activityLogs).slice(0, 8)" :key="activity.id" class="text-xs text-[var(--vibely-text-muted)]">
                                    {{ activity.user?.name || 'System' }} · {{ activity.action }} · {{ new Date(activity.created_at).toLocaleString() }}
                                </p>
                            </div>
                        </div>
                        <div v-if="workspace.owner_id === $page.props.auth.user.id" class="mt-4 border-t border-[var(--vibely-border)] pt-4">
                            <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">Invite member</p>
                            <form class="mt-2 flex flex-col sm:flex-row gap-2" @submit.prevent="inviteMember(workspace.id)">
                                <input v-model="inviteForm.email" :disabled="workspace.collaboration_locked" type="email" required placeholder="member@example.com" class="flex-1 rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)] disabled:opacity-50" />
                                <select v-model="inviteForm.role" :disabled="workspace.collaboration_locked" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)] disabled:opacity-50">
                                    <option value="member">Member</option>
                                    <option value="manager">Manager</option>
                                    <option value="administrator">Administrator</option>
                                </select>
                                <button :disabled="inviteForm.processing || workspace.collaboration_locked" class="vibely-primary-button px-4 py-2 disabled:opacity-50">
                                    {{ workspace.collaboration_locked ? '🔒 Invite' : 'Invite' }}
                                </button>
                            </form>
                            <div v-if="workspace.invitations?.length" class="mt-3 flex flex-wrap gap-2">
                                <span v-for="invitation in workspace.invitations" :key="invitation.id" class="rounded-full border border-[var(--vibely-border)] px-3 py-1 text-xs text-[var(--vibely-text-muted)]">
                                    {{ invitation.email }} · {{ invitation.role }} ·
                                    {{ invitation.accepted_at ? 'Accepted' : invitation.rejected_at ? 'Declined' : 'Pending' }}
                                </span>
                            </div>
                        </div>
                    </article>
                </div>
                <p v-else class="mt-4 text-sm text-[var(--vibely-text-muted)]">Create a workspace to organise team music operations.</p>
            </section>

            <section class="vibely-panel p-6">
                <h2 class="text-lg font-black text-[var(--vibely-text)]">Create workspace</h2>
                <form class="mt-4 space-y-3" @submit.prevent="createWorkspace">
                    <input v-model="form.name" required maxlength="80" placeholder="Workspace name" class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    <textarea v-model="form.description" maxlength="500" placeholder="Purpose" class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"></textarea>
                    <button :disabled="form.processing" class="vibely-primary-button w-full py-3">Create workspace</button>
                </form>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
