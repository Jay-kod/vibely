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
});

const user = usePage().props.auth.user;
const emailUnverified = !user.email_verified_at;
const phoneUnverified = !user.phone_verified_at;
const needsVerification = emailUnverified || phoneUnverified;
</script>

<template>
    <Head title="Profile Settings" />

    <AuthenticatedLayout>
        <template #header>
            Profile Settings
        </template>

        <div class="max-w-4xl mx-auto pb-12">

            <!-- Verification Alert Banner -->
            <div v-if="needsVerification" class="mb-6 bg-red-500/10 border border-red-500/30 rounded-2xl p-5 relative overflow-hidden">
                <!-- Blinking red dot -->
                <div class="absolute top-5 right-5">
                    <span class="flex h-3.5 w-3.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-3.5 w-3.5 bg-red-500"></span>
                    </span>
                </div>

                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-xl bg-red-500/20 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-red-400 mb-1">Account Verification Required</h3>
                        <p class="text-sm text-red-300/80 mb-3">
                            Please verify at least one of the following to fully activate your account:
                        </p>
                        <div class="flex flex-wrap gap-3">
                            <div v-if="emailUnverified" class="flex items-center gap-2 text-sm">
                                <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                                <span class="text-red-300">Email not verified</span>
                            </div>
                            <div v-else class="flex items-center gap-2 text-sm">
                                <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <span class="text-green-400">Email verified</span>
                            </div>
                            <div v-if="phoneUnverified" class="flex items-center gap-2 text-sm">
                                <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                                <span class="text-red-300">Phone not verified</span>
                            </div>
                            <div v-else class="flex items-center gap-2 text-sm">
                                <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <span class="text-green-400">Phone verified</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <!-- Profile Information Card -->
                <div class="bg-white dark:bg-forest-card rounded-2xl shadow-sm border border-gray-100 dark:border-forest-border p-6 sm:p-8">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                    />
                </div>

                <!-- Update Password Card -->
                <div class="bg-white dark:bg-forest-card rounded-2xl shadow-sm border border-gray-100 dark:border-forest-border p-6 sm:p-8">
                    <UpdatePasswordForm />
                </div>

                <!-- Delete Account Card -->
                <div class="bg-white dark:bg-forest-card rounded-2xl shadow-sm border border-gray-100 dark:border-forest-border p-6 sm:p-8">
                    <DeleteUserForm />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
