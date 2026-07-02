<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
    phone: user.phone || '',
});
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                Profile Information
            </h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Update your account's profile information, email address, and phone number.
            </p>
        </header>

        <form
            @submit.prevent="form.patch(route('user.profile.update'))"
            class="mt-6 space-y-5"
        >
            <div>
                <InputLabel for="name" value="Name" class="dark:text-gray-300" />
                <TextInput
                    id="name"
                    type="text"
                    class="mt-1.5 block w-full dark:bg-forest-dark dark:border-forest-border dark:text-white rounded-xl"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <div class="flex items-center gap-2">
                    <InputLabel for="email" value="Email" class="dark:text-gray-300" />
                    <span v-if="user.email_verified_at" class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-bold bg-green-500/10 text-green-400 rounded-full border border-green-500/20">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        Verified
                    </span>
                    <span v-else class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-bold bg-red-500/10 text-red-400 rounded-full border border-red-500/20 animate-pulse">
                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                        Unverified
                    </span>
                </div>
                <TextInput
                    id="email"
                    type="email"
                    class="mt-1.5 block w-full dark:bg-forest-dark dark:border-forest-border dark:text-white rounded-xl"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="bg-amber-500/10 border border-amber-500/20 rounded-xl p-4">
                <p class="text-sm text-amber-300">
                    Your email address is unverified.
                    <Link
                        :href="route('user.verification.send')"
                        method="post"
                        as="button"
                        class="ml-1 font-bold text-brand hover:text-brand-dark underline underline-offset-2 transition-colors"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>
                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-3 text-sm font-medium text-green-400"
                >
                    ✓ A new verification link has been sent to your email address.
                </div>
            </div>

            <div>
                <div class="flex items-center gap-2">
                    <InputLabel for="phone" value="Phone Number" class="dark:text-gray-300" />
                    <span v-if="user.phone_verified_at" class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-bold bg-green-500/10 text-green-400 rounded-full border border-green-500/20">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        Verified
                    </span>
                    <span v-else-if="user.phone" class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-bold bg-red-500/10 text-red-400 rounded-full border border-red-500/20 animate-pulse">
                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                        Unverified
                    </span>
                </div>
                <TextInput
                    id="phone"
                    type="tel"
                    class="mt-1.5 block w-full dark:bg-forest-dark dark:border-forest-border dark:text-white rounded-xl"
                    v-model="form.phone"
                    autocomplete="tel"
                    placeholder="+1 (555) 123-4567"
                />
                <InputError class="mt-2" :message="form.errors.phone" />
                <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">Optional. Used for account recovery and notifications.</p>
            </div>

            <div class="flex items-center gap-4 pt-2">
                <PrimaryButton 
                    :disabled="form.processing"
                    class="rounded-xl font-bold shadow-lg shadow-brand/20 active:scale-95 transition-all"
                    :class="{ 'opacity-50 cursor-not-allowed': form.processing }"
                >
                    Save Changes
                </PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm font-medium text-green-400"
                    >
                        ✓ Saved successfully.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
