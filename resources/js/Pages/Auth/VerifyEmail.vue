<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: String,
    },
    area: {
        type: String,
        default: 'user',
    },
    otpExpiresIn: {
        type: Number,
        default: 10,
    },
    verificationRetryAfter: {
        type: Number,
        default: 0,
    },
});

const codeForm = useForm({ code: '' });
const resendForm = useForm({});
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

const submitCode = () => {
    codeForm.post(route(`${props.area}.verification.verify-code`), {
        preserveScroll: true,
        onSuccess: () => codeForm.reset(),
    });
};

const resendCode = () => resendForm.post(route(`${props.area}.verification.send`), {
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

const verificationCodeSent = computed(() => props.status === 'verification-code-sent');
const verificationCodeFailed = computed(() => props.status === 'verification-code-failed');
const verificationCodeCooldown = computed(() => props.status === 'verification-code-cooldown');
</script>

<template>
    <GuestLayout>
        <Head title="Email Verification" />

        <div class="mb-6 text-sm leading-6 text-[var(--vibely-text-muted)]">
            Enter the six-digit verification code sent to your email address. The code expires after {{ props.otpExpiresIn }} minutes.
        </div>

        <div
            class="mb-6 rounded-xl border border-green-500/30 bg-green-500/10 p-4 text-sm font-medium text-green-400"
            v-if="verificationCodeSent"
        >
            Your email provider accepted a new code. Check your inbox and spam folder.
        </div>

        <div
            v-if="verificationCodeFailed"
            class="mb-6 rounded-xl border border-red-500/30 bg-red-500/10 p-4 text-sm font-medium text-red-500"
            role="alert"
        >
            We could not send the verification code. Please try again shortly. If the problem continues, contact support.
        </div>
        <div
            v-if="verificationCodeCooldown"
            class="mb-6 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm font-medium text-amber-600"
            role="status"
        >
            Please wait for the countdown before requesting another code.
        </div>

        <form @submit.prevent="submitCode">
            <label for="verification-code" class="block text-sm font-semibold text-[var(--vibely-text)]">
                Verification code
                <input
                    id="verification-code"
                    v-model="codeForm.code"
                    type="text"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    required
                    autofocus
                    placeholder="000000"
                    class="mt-2 block w-full rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-4 py-3 text-center font-mono text-2xl tracking-[0.5em] text-[var(--vibely-text)]"
                    aria-describedby="verification-code-help"
                />
            </label>
            <p id="verification-code-help" class="mt-2 text-xs text-[var(--vibely-text-muted)]">
                Enter all six digits, including any leading zero.
            </p>
            <p v-if="codeForm.errors.code" class="mt-2 text-sm font-medium text-red-500" role="alert">
                {{ codeForm.errors.code }}
            </p>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
                <PrimaryButton
                    :class="{ 'opacity-25': codeForm.processing }"
                    :disabled="codeForm.processing || codeForm.code.length !== 6"
                >
                    {{ codeForm.processing ? 'Verifying…' : 'Verify email' }}
                </PrimaryButton>

                <Link
                    :href="route(`${props.area}.logout`)"
                    method="post"
                    as="button"
                    class="rounded-md text-sm text-gray-400 underline hover:text-white focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2"
                    >Log Out</Link
                >
            </div>
        </form>

        <div class="mt-5 text-sm text-[var(--vibely-text-muted)]">
            Didn’t receive a code?
            <button
                type="button"
                @click="resendCode"
                :disabled="resendForm.processing || resendCountdown > 0"
                class="font-bold text-brand underline underline-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
            >
                {{ resendForm.processing ? 'Sending…' : resendCountdown > 0 ? `Resend code in ${resendCountdownLabel}` : 'Send a new code' }}
            </button>
        </div>

        <div v-if="props.area === 'user'" class="mt-6 border-t border-[var(--vibely-border)] pt-5 text-center">
            <p class="mb-3 text-sm text-[var(--vibely-text-muted)]">
                You can verify your email later from the reminder in your account.
            </p>
            <Link
                :href="route('user.dashboard')"
                class="vibely-secondary-button w-full"
            >
                Skip for now
            </Link>
        </div>
    </GuestLayout>
</template>

