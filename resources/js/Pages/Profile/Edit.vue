<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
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
const emailVerified = Boolean(user.email_verified_at);
const phoneVerified = Boolean(user.phone_verified_at);
const emailUnverified = !emailVerified;
const phoneUnverified = !phoneVerified;
const needsVerification = emailUnverified && phoneUnverified;
const userInitial = user.name?.trim()?.charAt(0)?.toUpperCase() || 'U';
</script>

<template>
    <Head title="Profile Settings" />

    <AuthenticatedLayout>
        <template #header>
            Profile Settings
        </template>

        <div class="mx-auto max-w-7xl space-y-6 pb-12">
            <section class="vibely-panel relative overflow-hidden p-6 sm:p-8">
                <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-brand/10 blur-3xl"></div>
                <div class="relative flex flex-wrap items-center justify-between gap-5">
                    <div class="flex min-w-0 items-center gap-4 sm:gap-5">
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-brand/15 text-2xl font-black text-brand sm:h-20 sm:w-20">
                            {{ userInitial }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-brand">Account settings</p>
                            <h1 class="mt-1 truncate text-2xl font-black tracking-tight text-[var(--vibely-text)] sm:text-3xl">
                                Profile &amp; security
                            </h1>
                            <p class="mt-1 truncate text-sm text-[var(--vibely-text-muted)]">{{ user.email }}</p>
                        </div>
                    </div>
                    <Link :href="route('user.dashboard')" class="vibely-secondary-button shrink-0">
                        Back to dashboard
                    </Link>
                </div>
            </section>

            <div class="grid items-start gap-6 xl:grid-cols-[250px_minmax(0,1fr)]">
                <aside class="space-y-4 xl:sticky xl:top-6">
                    <nav aria-label="Profile settings sections" class="vibely-panel p-4">
                        <p class="px-3 pb-2 text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">
                            Settings menu
                        </p>
                        <a href="#profile-information" class="flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-bold text-[var(--vibely-text)] transition hover:bg-[var(--vibely-surface-alt)]">
                            <span class="text-brand" aria-hidden="true">01</span>
                            Profile information
                        </a>
                        <a href="#password-security" class="flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-bold text-[var(--vibely-text)] transition hover:bg-[var(--vibely-surface-alt)]">
                            <span class="text-brand" aria-hidden="true">02</span>
                            Password &amp; security
                        </a>
                        <a href="#delete-account" class="flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-bold text-red-600 transition hover:bg-red-500/5 dark:text-red-300">
                            <span aria-hidden="true">03</span>
                            Deactivate account
                        </a>
                    </nav>

                    <article class="vibely-panel p-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">Account status</p>
                        <p class="mt-2 text-sm font-bold" :class="needsVerification ? 'text-amber-700 dark:text-amber-300' : 'text-emerald-700 dark:text-emerald-300'">
                            {{ needsVerification ? 'Verification needed' : 'Account active' }}
                        </p>
                        <p class="mt-1 text-xs leading-5 text-[var(--vibely-text-muted)]">
                            {{ needsVerification ? 'Verify at least one contact method to activate your account.' : 'At least one contact method is verified.' }}
                        </p>
                    </article>
                </aside>

                <div class="min-w-0 space-y-6">
                    <section
                        v-if="needsVerification"
                        aria-labelledby="verification-heading"
                        class="rounded-2xl border border-amber-500/25 bg-amber-500/5 p-5 sm:p-6"
                    >
                        <div class="flex items-start gap-4">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-300" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h2 id="verification-heading" class="font-black text-[var(--vibely-text)]">Verify a contact method</h2>
                                <p class="mt-1 text-sm leading-6 text-[var(--vibely-text-muted)]">
                                    Your account needs either a verified email or verified phone number. Your email verification option is available in Profile Information below.
                                </p>
                                <div class="mt-3 flex flex-wrap gap-2 text-xs font-bold">
                                    <span class="rounded-full bg-amber-500/10 px-3 py-1.5 text-amber-700 dark:text-amber-300">Email not verified</span>
                                    <span class="rounded-full bg-slate-500/10 px-3 py-1.5 text-slate-600 dark:text-slate-300">
                                        {{ user.phone ? 'Phone not verified' : 'Phone not added' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </section>
                    <section
                        v-else
                        aria-label="Verification status"
                        class="rounded-2xl border border-emerald-500/20 bg-emerald-500/5 p-5 sm:p-6"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <h2 class="font-black text-emerald-700 dark:text-emerald-300">Your account is active</h2>
                                <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">At least one contact method is verified.</p>
                            </div>
                            <div class="flex flex-wrap gap-2 text-xs font-bold">
                                <span class="rounded-full px-3 py-1.5" :class="emailVerified ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'bg-slate-500/10 text-slate-600 dark:text-slate-300'">
                                    Email {{ emailVerified ? 'verified' : 'not verified' }}
                                </span>
                                <span class="rounded-full px-3 py-1.5" :class="phoneVerified ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'bg-slate-500/10 text-slate-600 dark:text-slate-300'">
                                    Phone {{ phoneVerified ? 'verified' : user.phone ? 'not verified' : 'not added' }}
                                </span>
                            </div>
                        </div>
                    </section>

                    <section id="profile-information" class="scroll-mt-6 vibely-panel p-5 sm:p-8">
                        <UpdateProfileInformationForm
                            :must-verify-email="mustVerifyEmail"
                            :status="status"
                            :verification-retry-after="verificationRetryAfter"
                        />
                    </section>

                    <section id="password-security" class="scroll-mt-6 vibely-panel p-5 sm:p-8">
                        <UpdatePasswordForm />
                    </section>

                    <section id="delete-account" class="scroll-mt-6 vibely-panel border border-red-500/25 p-5 sm:p-8">
                        <p class="mb-4 text-xs font-black uppercase tracking-[0.16em] text-red-600 dark:text-red-300">Danger zone</p>
                        <DeleteUserForm />
                    </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
