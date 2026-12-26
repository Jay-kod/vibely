<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({
    type: String,
    required: true,
});

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        class="w-full rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3.5 py-2.5 text-sm text-[var(--vibely-text)] shadow-sm placeholder:text-[var(--vibely-text-muted)] focus:border-[var(--vibely-primary)] focus:ring-2 focus:ring-[var(--vibely-primary)]/20"
        v-model="model"
        ref="input"
    />
</template>
