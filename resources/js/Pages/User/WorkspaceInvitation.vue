<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { confirmAction } from '@/Composables/useActionAlerts';

const props = defineProps({
    invitation: Object,
    error: String,
});

const accept = () => {
    router.post(route('user.workspaces.invitations.accept', props.invitation.token));
};

const reject = async () => {
    const confirmed = await confirmAction({
        title: 'Decline this invitation?',
        message: `You will not join ${props.invitation.workspace.name}.`,
        confirmLabel: 'Decline invitation',
    });
    if (confirmed) router.post(route('user.workspaces.invitations.reject', props.invitation.token));
};
</script>

<template>
    <Head title="Workspace Invitation" />
    <AuthenticatedLayout>
        <template #header>Workspace Invitation</template>

        <section class="vibely-panel mx-auto max-w-xl p-6">
            <div v-if="error" class="text-center">
                <p class="text-3xl">✉️</p>
                <h1 class="mt-3 text-xl font-black text-[var(--vibely-text)]">Invitation unavailable</h1>
                <p class="mt-2 text-sm text-[var(--vibely-text-muted)]">{{ error }}</p>
            </div>

            <div v-else-if="invitation">
                <p class="text-xs font-bold uppercase tracking-widest text-[var(--vibely-primary)]">Workspace invitation</p>
                <h1 class="mt-2 text-2xl font-black text-[var(--vibely-text)]">{{ invitation.workspace.name }}</h1>
                <p v-if="invitation.workspace.description" class="mt-2 text-sm text-[var(--vibely-text-muted)]">{{ invitation.workspace.description }}</p>
                <div class="mt-5 rounded-xl border border-[var(--vibely-border)] p-4">
                    <p class="text-sm text-[var(--vibely-text-muted)]">Invited account</p>
                    <p class="mt-1 font-bold text-[var(--vibely-text)]">{{ invitation.email }}</p>
                    <p class="mt-3 text-sm text-[var(--vibely-text-muted)]">Role: <span class="font-bold capitalize text-[var(--vibely-text)]">{{ invitation.role }}</span></p>
                </div>
                <div class="mt-5 flex flex-col sm:flex-row gap-3">
                    <button @click="accept" class="vibely-primary-button flex-1 px-5 py-3">Accept invitation</button>
                    <button @click="reject" class="flex-1 rounded-lg border border-red-400/60 px-5 py-3 text-sm font-bold text-red-500">Decline</button>
                </div>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
