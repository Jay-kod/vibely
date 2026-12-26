<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePasswordRoute = route().current('admin.profile.*')
    ? 'admin.password.update'
    : 'user.password.update';

const updatePassword = () => {
    form.put(route(updatePasswordRoute), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-bold text-[var(--vibely-text)]">
                Update Password
            </h2>

            <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                Ensure your account is using a long, random password to stay
                secure.
            </p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-6 grid gap-5 sm:grid-cols-2">
            <div>
                <InputLabel for="current_password" value="Current Password" class="dark:text-gray-300" />

                <PasswordInput
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    class="mt-1.5 block w-full rounded-xl border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"
                    autocomplete="current-password"
                />

                <InputError
                    :message="form.errors.current_password"
                    class="mt-2"
                />
            </div>

            <div>
                <InputLabel for="password" value="New Password" class="dark:text-gray-300" />

                <PasswordInput
                    id="password"
                    ref="passwordInput"
                    v-model="form.password"
                    class="mt-1.5 block w-full rounded-xl border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"
                    autocomplete="new-password"
                />

                <InputError :message="form.errors.password" class="mt-2" />
            </div>

            <div class="sm:col-span-2">
                <InputLabel
                    for="password_confirmation"
                    value="Confirm Password"
                    class="dark:text-gray-300"
                />

                <PasswordInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    class="mt-1.5 block w-full rounded-xl border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]"
                    autocomplete="new-password"
                />

                <InputError
                    :message="form.errors.password_confirmation"
                    class="mt-2"
                />
            </div>

            <div class="flex flex-wrap items-center gap-4 pt-2 sm:col-span-2">
                <PrimaryButton 
                    :disabled="form.processing"
                    class="rounded-xl font-bold shadow-lg shadow-brand/20 active:scale-95 transition-all"
                    :class="{ 'opacity-50 cursor-not-allowed': form.processing }"
                >Save Password</PrimaryButton>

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
                        ✓ Password updated.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>

