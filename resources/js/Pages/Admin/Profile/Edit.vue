<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import DeleteUserForm from '@/Pages/Profile/Partials/DeleteUserForm.vue';
import UpdatePasswordForm from '@/Pages/Profile/Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from '@/Pages/Profile/Partials/UpdateProfileInformationForm.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    verificationRetryAfter: {
        type: Number,
        default: 0,
    },
});

const user = usePage().props.auth.user;
const isVerified = Boolean(user.email_verified_at || user.phone_verified_at);
const userInitial = user.name?.trim()?.charAt(0)?.toUpperCase() || 'A';
</script>

<template>
    <Head title="Admin Profile Settings" />

    <AdminLayout>
        <template #header>My Admin Profile</template>

        <div class="mx-auto max-w-6xl space-y-6 pb-12">
            <section class="vibely-panel relative overflow-hidden p-6 sm:p-8">
                <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-brand/10 blur-3xl"></div>
                <div class="relative flex flex-wrap items-center justify-between gap-5">
                    <div class="flex min-w-0 items-center gap-4">
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-brand/15 text-2xl font-black text-brand">
                            {{ userInitial }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-brand">Administrator account</p>
                            <h1 class="mt-1 truncate text-2xl font-black tracking-tight text-[var(--vibely-text)] sm:text-3xl">
                                My Profile Settings
                            </h1>
                            <p class="mt-1 truncate text-sm text-[var(--vibely-text-muted)]">{{ user.email }}</p>
                        </div>
                    </div>
                    <Link :href="route('admin.dashboard')" class="vibely-secondary-button shrink-0">
                        Back to admin dashboard
                    </Link>
                </div>
            </section>

            <section
                class="rounded-2xl border p-5 sm:p-6"
                :class="isVerified ? 'border-emerald-500/20 bg-emerald-500/5' : 'border-amber-500/25 bg-amber-500/5'"
                aria-live="polite"
            >
                <h2 class="font-black" :class="isVerified ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300'">
                    {{ isVerified ? 'Account verification complete' : 'Verify a contact method' }}
                </h2>
                <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                    {{ isVerified ? 'At least one contact method is verified.' : 'Verify your email or phone number to complete account setup.' }}
                </p>
            </section>

            <div class="grid gap-6 xl:grid-cols-[220px_minmax(0,1fr)]">
                <nav aria-label="Admin profile sections" class="vibely-panel h-fit p-4 xl:sticky xl:top-6">
                    <p class="px-3 pb-2 text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">Profile sections</p>
                    <a href="#admin-profile-information" class="flex min-h-11 items-center rounded-xl px-3 text-sm font-bold text-[var(--vibely-text)] hover:bg-[var(--vibely-surface-alt)]">
                        Profile information
                    </a>
                    <a href="#admin-password-security" class="flex min-h-11 items-center rounded-xl px-3 text-sm font-bold text-[var(--vibely-text)] hover:bg-[var(--vibely-surface-alt)]">
                        Password &amp; security
                    </a>
                    <a href="#admin-delete-account" class="flex min-h-11 items-center rounded-xl px-3 text-sm font-bold text-red-600 hover:bg-red-500/5 dark:text-red-300">
                        Delete account
                    </a>
                </nav>

                <div class="min-w-0 space-y-6">
                    <section id="admin-profile-information" class="scroll-mt-6 vibely-panel p-5 sm:p-8">
                        <UpdateProfileInformationForm
                            :must-verify-email="mustVerifyEmail"
                            :status="status"
                            :verification-retry-after="verificationRetryAfter"
                        />
                    </section>

                    <section id="admin-password-security" class="scroll-mt-6 vibely-panel p-5 sm:p-8">
                        <UpdatePasswordForm />
                    </section>

                    <section id="admin-delete-account" class="scroll-mt-6 vibely-panel border border-red-500/25 p-5 sm:p-8">
                        <p class="mb-4 text-xs font-black uppercase tracking-[0.16em] text-red-600 dark:text-red-300">Danger zone</p>
                        <DeleteUserForm />
                    </section>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
