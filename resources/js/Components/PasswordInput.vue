<script setup>
import { onMounted, ref } from 'vue';

defineOptions({ inheritAttrs: false });

const model = defineModel({
    type: String,
    required: true,
});

const input = ref(null);
const isVisible = ref(false);

onMounted(() => {
    if (input.value?.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <div class="relative">
        <input
            v-bind="$attrs"
            ref="input"
            v-model="model"
            :type="isVisible ? 'text' : 'password'"
            class="pr-11 rounded-md border-gray-300 dark:border-forest-border dark:bg-forest-card dark:text-white shadow-sm focus:border-brand focus:ring-brand"
        />
        <button
            type="button"
            class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 hover:text-gray-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-brand dark:text-gray-400 dark:hover:text-white"
            :aria-label="isVisible ? 'Hide password' : 'Show password'"
            :aria-pressed="isVisible"
            @click="isVisible = !isVisible"
        >
            <svg v-if="!isVisible" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                <circle cx="12" cy="12" r="3" stroke-width="2" />
            </svg>
            <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3l18 18M10.585 10.587a2 2 0 002.828 2.828M9.88 5.09A10.94 10.94 0 0112 4.9c4.5 0 8.3 2.8 9.5 7.1a10.9 10.9 0 01-3 4.5M6.2 6.2A10.9 10.9 0 002.5 12c.5 1.8 1.5 3.4 2.8 4.7A9.9 9.9 0 0012 19.1c.7 0 1.4-.1 2.1-.2" />
            </svg>
        </button>
    </div>
</template>
