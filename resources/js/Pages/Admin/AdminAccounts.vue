<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { confirmAction } from '@/Composables/useActionAlerts';

defineProps({ admins: Array });

const form = useForm({
    name: '',
    email: '',
    password: '',
    role: 'admin',
});

const createAdmin = () => form.post(route('admin.accounts.store'), {
    preserveScroll: true,
    onSuccess: () => form.reset(),
});

const deleteAdmin = async (admin) => {
    if (admin.role === 'super_admin') return;
    const confirmed = await confirmAction({
        title: 'Delete admin account?',
        message: `The account for ${admin.name} will be permanently deleted.`,
        confirmLabel: 'Delete account',
    });
    if (!confirmed) return;

    router.delete(route('admin.accounts.destroy', admin.id), { preserveScroll: true });
};
</script>

<template>
    <Head title="Admin Accounts" />
    <AdminLayout>
        <template #header>Admin Accounts</template>

        <div class="grid lg:grid-cols-3 gap-6">
            <section class="lg:col-span-2 vibely-panel p-6">
                <h2 class="text-lg font-black text-[var(--vibely-text)]">Administrative accounts</h2>
                <div v-if="admins.length" class="mt-4 divide-y divide-[var(--vibely-border)]">
                    <article v-for="admin in admins" :key="admin.id" class="flex items-center justify-between gap-4 py-4">
                        <div class="min-w-0">
                            <p class="font-bold text-[var(--vibely-text)]">{{ admin.name }}</p>
                            <p class="mt-1 truncate text-xs text-[var(--vibely-text-muted)]">{{ admin.email }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <span class="rounded-full border border-[var(--vibely-border)] px-3 py-1 text-xs font-bold capitalize text-[var(--vibely-text-muted)]">{{ admin.role.replace('_', ' ') }}</span>
                            <button v-if="admin.role !== 'super_admin'" type="button" @click="deleteAdmin(admin)" class="rounded-lg border border-red-400/50 px-3 py-1.5 text-xs font-bold text-red-500">Delete</button>
                        </div>
                    </article>
                </div>
                <p v-else class="mt-4 text-sm text-[var(--vibely-text-muted)]">No administrative accounts found.</p>
            </section>

            <section class="vibely-panel p-6">
                <h2 class="text-lg font-black text-[var(--vibely-text)]">Create admin</h2>
                <form class="mt-4 space-y-3" @submit.prevent="createAdmin">
                    <input v-model="form.name" required maxlength="255" placeholder="Full name" class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    <input v-model="form.email" type="email" required maxlength="255" placeholder="Email" class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    <PasswordInput v-model="form.password" required minlength="8" placeholder="Temporary password" class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    <button :disabled="form.processing" class="vibely-primary-button w-full py-3">Create admin</button>
                </form>
            </section>
        </div>
    </AdminLayout>
</template>
