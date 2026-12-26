<script setup>
import { usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import ToastNotification from '@/Components/ToastNotification.vue';
import { CONFIRM_EVENT, NOTICE_EVENT } from '@/Composables/useActionAlerts';

const page = usePage();
const confirmation = ref(null);
const notification = ref({ show: false, message: '', type: 'success' });

const showNotice = (message, type) => {
    if (!message) return;
    notification.value = { show: true, message, type };
};

const resolveConfirmation = (confirmed) => {
    const request = confirmation.value;
    confirmation.value = null;
    request?.resolve?.(confirmed);
};

const handleConfirm = (event) => {
    if (confirmation.value) resolveConfirmation(false);
    confirmation.value = event.detail;
};

const handleNotice = (event) => {
    showNotice(event.detail?.message, event.detail?.type || 'success');
};

watch(
    () => page.props.flash?.success,
    (message) => showNotice(message, 'success'),
    { immediate: true },
);

watch(
    () => page.props.flash?.error,
    (message) => showNotice(message, 'error'),
    { immediate: true },
);

onMounted(() => {
    window.addEventListener(CONFIRM_EVENT, handleConfirm);
    window.addEventListener(NOTICE_EVENT, handleNotice);
});

onBeforeUnmount(() => {
    window.removeEventListener(CONFIRM_EVENT, handleConfirm);
    window.removeEventListener(NOTICE_EVENT, handleNotice);
    if (confirmation.value) resolveConfirmation(false);
});
</script>

<template>
    <ToastNotification
        :show="notification.show"
        :message="notification.message"
        :type="notification.type"
        @close="notification.show = false"
    />

    <Modal :show="Boolean(confirmation)" max-width="md" @close="resolveConfirmation(false)">
        <section
            v-if="confirmation"
            class="p-6"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="action-confirmation-title"
            aria-describedby="action-confirmation-message"
        >
            <div class="flex items-start gap-4">
                <div
                    class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                    :class="confirmation.tone === 'danger' ? 'bg-red-500/10 text-red-600 dark:text-red-400' : 'bg-brand/10 text-brand'"
                >
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 4h.01m-7.938 4h15.876c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L2.33 17c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <h2 id="action-confirmation-title" class="text-lg font-black text-[var(--vibely-text)]">
                        {{ confirmation.title }}
                    </h2>
                    <p id="action-confirmation-message" class="mt-2 text-sm leading-6 text-[var(--vibely-text-muted)]">
                        {{ confirmation.message }}
                    </p>
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    class="rounded-lg border border-[var(--vibely-border)] px-4 py-2.5 text-sm font-bold text-[var(--vibely-text)] hover:bg-[var(--vibely-surface-alt)]"
                    @click="resolveConfirmation(false)"
                >
                    {{ confirmation.cancelLabel }}
                </button>
                <button
                    type="button"
                    class="rounded-lg px-4 py-2.5 text-sm font-bold text-white"
                    :class="confirmation.tone === 'danger' ? 'bg-red-600 hover:bg-red-700' : 'bg-brand hover:bg-brand-hover'"
                    @click="resolveConfirmation(true)"
                >
                    {{ confirmation.confirmLabel }}
                </button>
            </div>
        </section>
    </Modal>
</template>
