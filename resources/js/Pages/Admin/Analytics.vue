<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    searchesPerDay: Array,
    cardsPerDay: Array,
    topSongs: Array,
    platformUsage: Array,
    signupsPerDay: Array,
    totals: Object,
    aiPerDay: Array,
    aiByProvider: Array,
    aiByFeature: Array,
    recentAiActivity: Array,
});
</script>

<template>
    <Head title="Analytics" />
    <AdminLayout>
        <template #header>Analytics</template>

        <div class="space-y-6">
            <div class="grid sm:grid-cols-2 xl:grid-cols-6 gap-4">
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">Total searches</p>
                    <p class="mt-2 text-2xl font-black text-[var(--vibely-text)]">{{ totals.totalSearches }}</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">Total cards</p>
                    <p class="mt-2 text-2xl font-black text-[var(--vibely-text)]">{{ totals.totalCards }}</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">Total users</p>
                    <p class="mt-2 text-2xl font-black text-[var(--vibely-text)]">{{ totals.totalUsers }}</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">AI requests</p>
                    <p class="mt-2 text-2xl font-black text-[var(--vibely-text)]">{{ totals.totalAiRequests }}</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">AI fallbacks</p>
                    <p class="mt-2 text-2xl font-black text-[var(--vibely-text)]">{{ totals.aiFallbacks }}</p>
                </article>
                <article class="vibely-panel p-5">
                    <p class="text-xs font-bold uppercase text-[var(--vibely-text-muted)]">AI failures</p>
                    <p class="mt-2 text-2xl font-black text-[var(--vibely-text)]">{{ totals.aiFailures }}</p>
                </article>
            </div>

            <div class="grid lg:grid-cols-2 gap-6">
                <section class="vibely-panel p-6">
                    <h2 class="text-lg font-black text-[var(--vibely-text)]">AI provider usage</h2>
                    <div v-if="aiByProvider.length" class="mt-4 space-y-3">
                        <div v-for="provider in aiByProvider" :key="provider.provider" class="flex items-center justify-between rounded-lg border border-[var(--vibely-border)] px-4 py-3">
                            <span class="capitalize font-bold text-[var(--vibely-text)]">{{ provider.provider }}</span>
                            <span class="text-sm text-[var(--vibely-text-muted)]">{{ provider.count }} requests</span>
                        </div>
                    </div>
                    <p v-else class="mt-4 text-sm text-[var(--vibely-text-muted)]">No AI activity recorded.</p>
                </section>

                <section class="vibely-panel p-6">
                    <h2 class="text-lg font-black text-[var(--vibely-text)]">AI feature usage</h2>
                    <div v-if="aiByFeature.length" class="mt-4 space-y-3">
                        <div v-for="feature in aiByFeature" :key="feature.feature" class="flex items-center justify-between rounded-lg border border-[var(--vibely-border)] px-4 py-3">
                            <span class="font-bold text-[var(--vibely-text)]">{{ feature.feature }}</span>
                            <span class="text-sm text-[var(--vibely-text-muted)]">{{ feature.count }} requests</span>
                        </div>
                    </div>
                    <p v-else class="mt-4 text-sm text-[var(--vibely-text-muted)]">No AI features used.</p>
                </section>
            </div>

            <section class="vibely-panel p-6">
                <h2 class="text-lg font-black text-[var(--vibely-text)]">Recent AI activity</h2>
                <div v-if="recentAiActivity.length" class="mt-4 divide-y divide-[var(--vibely-border)]">
                    <article v-for="activity in recentAiActivity" :key="activity.id" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 py-3">
                        <div>
                            <p class="text-sm font-bold text-[var(--vibely-text)]">{{ activity.feature }} · {{ activity.provider }}</p>
                            <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">{{ activity.user || 'Unknown user' }} · {{ activity.model || 'No model' }}</p>
                        </div>
                        <span class="text-xs font-bold" :class="activity.status === 'success' ? 'text-[var(--vibely-primary)]' : activity.status === 'fallback' ? 'text-amber-500' : 'text-red-500'">
                            {{ activity.status }}
                        </span>
                    </article>
                </div>
                <p v-else class="mt-4 text-sm text-[var(--vibely-text-muted)]">No AI activity has been recorded.</p>
            </section>

            <div class="grid lg:grid-cols-2 gap-6">
                <section class="vibely-panel p-6">
                    <h2 class="text-lg font-black text-[var(--vibely-text)]">Platform usage</h2>
                    <div v-if="platformUsage.length" class="mt-4 space-y-2">
                        <div v-for="platform in platformUsage" :key="platform.platform" class="flex justify-between text-sm">
                            <span class="text-[var(--vibely-text)]">{{ platform.platform }}</span>
                            <span class="text-[var(--vibely-text-muted)]">{{ platform.count }}</span>
                        </div>
                    </div>
                    <p v-else class="mt-4 text-sm text-[var(--vibely-text-muted)]">No platform usage recorded.</p>
                </section>

                <section class="vibely-panel p-6">
                    <h2 class="text-lg font-black text-[var(--vibely-text)]">Top searched songs</h2>
                    <div v-if="topSongs.length" class="mt-4 space-y-2">
                        <div v-for="song in topSongs" :key="`${song.selected_song}-${song.selected_artist}`" class="flex justify-between gap-3 text-sm">
                            <span class="truncate text-[var(--vibely-text)]">{{ song.selected_song }} · {{ song.selected_artist }}</span>
                            <span class="shrink-0 text-[var(--vibely-text-muted)]">{{ song.count }}</span>
                        </div>
                    </div>
                    <p v-else class="mt-4 text-sm text-[var(--vibely-text-muted)]">No song searches recorded.</p>
                </section>
            </div>
        </div>
    </AdminLayout>
</template>
