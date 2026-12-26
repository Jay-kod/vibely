<script setup>
import { onUnmounted, watch } from 'vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    message: { type: String, required: true },
    type: { type: String, default: 'error' }, // 'success', 'error', 'info'
});

const emit = defineEmits(['close']);

let timeoutId = null;

watch(() => [props.show, props.message], ([newVal]) => {
    if (timeoutId) clearTimeout(timeoutId);
    timeoutId = null;

    if (newVal) {
        timeoutId = setTimeout(() => emit('close'), 5000);
    }
});

onUnmounted(() => {
    if (timeoutId) clearTimeout(timeoutId);
});
</script>

<template>
    <Transition
        enter-active-class="transition ease-out duration-300 transform"
        enter-from-class="opacity-0 translate-y-10 scale-95"
        enter-to-class="opacity-100 translate-y-0 scale-100"
        leave-active-class="transition ease-in duration-200"
        leave-from-class="opacity-100 translate-y-0 scale-100"
        leave-to-class="opacity-0 translate-y-10 scale-95"
    >
        <div v-if="show" class="fixed bottom-10 left-1/2 transform -translate-x-1/2 z-[100] w-full max-w-md px-4">
            <div
                class="rounded-2xl shadow-[0_20px_50px_rgba(0,0,0,0.5)] p-4 flex items-center gap-3 border backdrop-blur-2xl"
                :role="type === 'error' ? 'alert' : 'status'"
                :aria-live="type === 'error' ? 'assertive' : 'polite'"
                :class="{
                    'bg-red-950/80 border-red-500/50 text-red-50': type === 'error',
                    'bg-green-950/80 border-green-500/50 text-green-50': type === 'success',
                    'bg-gray-900/90 border-white/10 text-white': type === 'info'
                }"
            >
                <div v-if="type === 'error'" class="shrink-0 bg-red-500/20 p-2 rounded-full border border-red-500/30">
                    <svg class="w-5 h-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
                <div v-else-if="type === 'success'" class="shrink-0 bg-green-500/20 p-2 rounded-full border border-green-500/30">
                    <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <div v-else class="shrink-0 bg-white/10 p-2 rounded-full border border-white/20">
                    <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                
                <div class="flex-1 font-semibold text-sm tracking-wide">
                    {{ message }}
                </div>
                
                <button @click="emit('close')" aria-label="Dismiss notification" class="shrink-0 opacity-50 hover:opacity-100 transition-opacity p-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        </div>
    </Transition>
</template>
