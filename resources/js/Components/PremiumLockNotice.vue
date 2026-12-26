<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    title: {
        type: String,
        default: 'Premium feature',
    },
    description: {
        type: String,
        default: 'Upgrade to Premium to unlock this feature.',
    },
    compact: {
        type: Boolean,
        default: false,
    },
    showAction: {
        type: Boolean,
        default: true,
    },
    actionLabel: {
        type: String,
        default: 'Upgrade to Premium',
    },
});
</script>

<template>
    <div
        v-if="compact"
        class="inline-flex flex-wrap items-center gap-2 rounded-lg border border-amber-500/35 bg-amber-500/10 px-2.5 py-1.5 text-xs text-amber-800 dark:text-amber-200"
    >
        <span class="font-bold">🔒 {{ title }}</span>
        <span v-if="description" class="text-[11px] opacity-90">{{ description }}</span>
        <Link
            v-if="showAction"
            :href="route('user.upgrade')"
            class="font-bold underline hover:opacity-80"
        >
            {{ actionLabel }}
        </Link>
    </div>

    <div
        v-else
        class="flex flex-col gap-3 rounded-xl border border-amber-500/35 bg-amber-500/10 p-4 sm:flex-row sm:items-center sm:justify-between"
    >
        <div>
            <p class="text-sm font-black text-amber-900 dark:text-amber-200">🔒 {{ title }}</p>
            <p class="mt-1 text-xs leading-5 text-amber-800/90 dark:text-amber-100/80">{{ description }}</p>
        </div>
        <Link
            v-if="showAction"
            :href="route('user.upgrade')"
            class="vibely-primary-button shrink-0 px-4 py-2 text-center text-xs"
        >
            {{ actionLabel }}
        </Link>
    </div>
</template>
