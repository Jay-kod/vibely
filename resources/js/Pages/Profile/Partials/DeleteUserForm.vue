<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});
const isAdminProfile = route().current('admin.profile.*');
const actionLabel = isAdminProfile ? 'Delete Account' : 'Deactivate Account';

const confirmAccountAction = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => passwordInput.value.focus());
};

const performAccountAction = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value.focus(),
        onFinish: () => form.reset(),
    };

    if (isAdminProfile) {
        form.delete(route('admin.profile.destroy'), options);
        return;
    }

    form.put(route('user.profile.deactivate'), options);
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="space-y-6">
        <header>
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                {{ actionLabel }}
            </h2>

            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                <template v-if="isAdminProfile">
                    Permanently delete your administrator account and its data.
                    Download any information you wish to retain before continuing.
                </template>
                <template v-else>
                    Deactivating suspends your account and logs you out. Your
                    account details and content remain stored while it is
                    suspended. Contact support if you want to request deletion.
                </template>
            </p>
        </header>

        <DangerButton @click="confirmAccountAction">{{ actionLabel }}</DangerButton>

        <Modal :show="confirmingUserDeletion" @close="closeModal">
            <div class="p-6">
                <h2
                    class="text-lg font-bold text-gray-900 dark:text-white"
                >
                    {{ isAdminProfile ? 'Are you sure you want to delete your account?' : 'Are you sure you want to deactivate your account?' }}
                </h2>

                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    <template v-if="isAdminProfile">
                        This permanently deletes your account and data. Enter
                        your password to confirm.
                    </template>
                    <template v-else>
                        Your access will be suspended, but your account details
                        and content will be retained. Enter your password to
                        confirm deactivation.
                    </template>
                </p>

                <div class="mt-6">
                    <InputLabel
                        for="password"
                        value="Password"
                        class="sr-only"
                    />

                    <PasswordInput
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        class="mt-1.5 block w-3/4 dark:bg-forest-dark dark:border-forest-border dark:text-white rounded-xl"
                        placeholder="Password"
                        @keyup.enter="performAccountAction"
                    />

                    <InputError :message="form.errors.password" class="mt-2" />
                </div>

                <div class="mt-6 flex justify-end">
                    <SecondaryButton @click="closeModal">
                        Cancel
                    </SecondaryButton>

                    <DangerButton
                        class="ms-3"
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                        @click="performAccountAction"
                    >
                        {{ actionLabel }}
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </section>
</template>

