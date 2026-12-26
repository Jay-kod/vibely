<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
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
const updateRoute = route().current('admin.profile.*')
    ? 'admin.profile.update'
    : 'user.profile.update';
const verificationArea = route().current('admin.profile.*') ? 'admin' : 'user';

const form = useForm({
    name: user.name,
    email: user.email,
    phone: user.phone || '',
});
const codeForm = useForm({ code: '' });
const verificationRequest = useForm({});
const resendCountdown = ref(0);
let resendCountdownTimer;

const startResendCountdown = (seconds) => {
    if (resendCountdownTimer) clearInterval(resendCountdownTimer);
    resendCountdown.value = Math.max(0, Number(seconds) || 0);

    if (resendCountdown.value > 0) {
        resendCountdownTimer = setInterval(() => {
            if (resendCountdown.value <= 1) {
                resendCountdown.value = 0;
                clearInterval(resendCountdownTimer);
                return;
            }

            resendCountdown.value -= 1;
        }, 1000);
    }
};

const resendCountdownLabel = computed(() => {
    const minutes = Math.floor(resendCountdown.value / 60);
    const seconds = resendCountdown.value % 60;

    return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
});

watch(() => props.verificationRetryAfter, startResendCountdown, { immediate: true });

onBeforeUnmount(() => {
    if (resendCountdownTimer) clearInterval(resendCountdownTimer);
});

const verifyEmail = () => {
    codeForm.post(route(`${verificationArea}.verification.verify-code`), {
        preserveScroll: true,
        onSuccess: () => codeForm.reset(),
    });
};

const sendVerificationCode = () => {
    verificationRequest.post(route(`${verificationArea}.verification.send`), {
        preserveScroll: true,
        onSuccess: () => {
            codeForm.reset();
            if (props.status === 'verification-code-failed') {
                startResendCountdown(0);
            } else {
                startResendCountdown(props.verificationRetryAfter || 30);
            }
        },
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-bold text-[var(--vibely-text)]">
                Profile Information
            </h2>
            <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                Update your account's profile information, email address, and phone number.
            </p>
        </header>

        <form
            @submit.prevent="form.patch(route(updateRoute))"
            class="mt-6 grid gap-5 sm:grid-cols-2"
        >
            <div>
                <InputLabel for="name" value="Name" class="dark:text-gray-300" />
                <TextInput
                    id="name"
                    type="text"
                    class="mt-1.5 block w-full rounded-xl border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"
                    v-model="form.name"
                    required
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
                    class="mt-1.5 block w-full rounded-xl border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="rounded-xl border border-amber-500/20 bg-amber-500/10 p-4 sm:col-span-2">
                <p class="text-sm text-amber-300">Your email address is unverified. Enter the six-digit code from your email to verify it.</p>
                <div
                    v-if="status === 'verification-code-sent'"
                    class="mt-3 text-sm font-medium text-green-400"
                >
                    ✓ A new verification code has been sent to your email address.
                </div>
                <div
                    v-if="status === 'verification-code-failed'"
                    class="mt-3 text-sm font-medium text-red-400"
                    role="alert"
                >
                    We could not send a verification code. Please try again.
                </div>
                <form @submit.prevent="verifyEmail" class="mt-4 flex flex-wrap items-end gap-3">
                    <label for="profile-verification-code" class="min-w-[220px] flex-1 text-sm font-semibold text-[var(--vibely-text)]">
                        Verification code
                        <TextInput
                            id="profile-verification-code"
                            v-model="codeForm.code"
                            type="text"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            required
                            placeholder="000000"
                            class="mt-1.5 block w-full rounded-xl border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-center font-mono tracking-[0.35em] text-[var(--vibely-text)]"
                        />
                    </label>
                    <PrimaryButton
                        type="submit"
                        :disabled="codeForm.processing || codeForm.code.length !== 6"
                        class="rounded-xl font-bold disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ codeForm.processing ? 'Verifying…' : 'Verify email' }}
                    </PrimaryButton>
                    <InputError class="w-full" :message="codeForm.errors.code" />
                </form>
                <button
                    type="button"
                    @click="sendVerificationCode"
                    :disabled="verificationRequest.processing || resendCountdown > 0"
                    class="mt-3 text-sm font-bold text-brand underline underline-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ verificationRequest.processing ? 'Sending…' : resendCountdown > 0 ? `Resend code in ${resendCountdownLabel}` : 'Send a new verification code' }}
                </button>
            </div>

            <div class="sm:col-span-2">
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
                    class="mt-1.5 block w-full rounded-xl border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"
                    v-model="form.phone"
                    autocomplete="tel"
                    placeholder="+1 (555) 123-4567"
                />
                <InputError class="mt-2" :message="form.errors.phone" />
                <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">Optional. Used for account recovery and notifications.</p>
            </div>

            <div class="flex flex-wrap items-center gap-4 pt-2 sm:col-span-2">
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
