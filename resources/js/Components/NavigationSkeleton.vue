<script setup>
defineProps({
    visible: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <Transition name="page-skeleton">
        <div
            v-if="visible"
            class="fixed inset-0 z-[9999] overflow-y-auto bg-[var(--vibely-bg)] text-[var(--vibely-text)]"
            role="status"
            aria-live="polite"
            aria-busy="true"
            aria-label="Loading page"
        >
            <span class="sr-only">Loading page</span>
            <div class="mx-auto max-w-7xl space-y-6 px-4 py-5 sm:px-6 lg:px-8">
                <div class="flex h-14 items-center justify-between border-b border-[var(--vibely-border)]">
                    <div class="h-8 w-32 animate-pulse rounded-lg bg-[var(--vibely-surface-alt)] motion-reduce:animate-none"></div>
                    <div class="flex items-center gap-3">
                        <div class="h-9 w-9 animate-pulse rounded-full bg-[var(--vibely-surface-alt)] motion-reduce:animate-none"></div>
                        <div class="h-8 w-28 animate-pulse rounded-lg bg-[var(--vibely-surface-alt)] motion-reduce:animate-none"></div>
                    </div>
                </div>

                <div class="space-y-6" aria-hidden="true">
                    <div class="space-y-3">
                        <div class="h-7 w-2/5 max-w-sm animate-pulse rounded-lg bg-[var(--vibely-surface-alt)] motion-reduce:animate-none"></div>
                        <div class="h-4 w-3/5 max-w-xl animate-pulse rounded-lg bg-[var(--vibely-surface-alt)] motion-reduce:animate-none"></div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div v-for="card in 3" :key="card" class="vibely-panel space-y-4 p-5">
                            <div class="h-4 w-1/3 animate-pulse rounded bg-[var(--vibely-surface-alt)] motion-reduce:animate-none"></div>
                            <div class="h-8 w-2/3 animate-pulse rounded bg-[var(--vibely-surface-alt)] motion-reduce:animate-none"></div>
                            <div class="h-3 w-full animate-pulse rounded bg-[var(--vibely-surface-alt)] motion-reduce:animate-none"></div>
                            <div class="h-3 w-4/5 animate-pulse rounded bg-[var(--vibely-surface-alt)] motion-reduce:animate-none"></div>
                        </div>
                    </div>

                    <div class="vibely-panel space-y-4 p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="h-5 w-40 animate-pulse rounded bg-[var(--vibely-surface-alt)] motion-reduce:animate-none"></div>
                            <div class="h-9 w-28 animate-pulse rounded-lg bg-[var(--vibely-surface-alt)] motion-reduce:animate-none"></div>
                        </div>
                        <div v-for="row in 4" :key="row" class="flex items-center gap-4 border-t border-[var(--vibely-border)] pt-4">
                            <div class="h-11 w-11 shrink-0 animate-pulse rounded-lg bg-[var(--vibely-surface-alt)] motion-reduce:animate-none"></div>
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="h-4 w-2/5 animate-pulse rounded bg-[var(--vibely-surface-alt)] motion-reduce:animate-none"></div>
                                <div class="h-3 w-3/5 animate-pulse rounded bg-[var(--vibely-surface-alt)] motion-reduce:animate-none"></div>
                            </div>
                            <div class="hidden h-8 w-20 animate-pulse rounded-lg bg-[var(--vibely-surface-alt)] motion-reduce:animate-none sm:block"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.page-skeleton-enter-active,
.page-skeleton-leave-active {
    transition: opacity 160ms ease;
}

.page-skeleton-enter-from,
.page-skeleton-leave-to {
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .page-skeleton-enter-active,
    .page-skeleton-leave-active {
        transition: none;
    }
}
</style>
