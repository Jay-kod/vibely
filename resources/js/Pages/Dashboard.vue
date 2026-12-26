<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    recentCards: Array,
    stats: Object,
});
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dashboard</h2>
        </template>

        <div class="pb-8">
            <div class="max-w-7xl mx-auto">
                
                <!-- Stats Row -->
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-6 gap-6 mb-8">
                    <div class="vibely-panel p-6">
                        <div class="text-sm font-medium text-[var(--vibely-text-muted)] mb-1">Total Cards Created</div>
                        <div class="text-3xl font-black text-[var(--vibely-text)]">{{ stats.total_cards }}</div>
                    </div>
                    
                    <div class="vibely-panel p-6">
                        <div class="text-sm font-medium text-[var(--vibely-text-muted)] mb-1">Cards Remaining Today</div>
                        <div class="text-3xl font-black text-[var(--vibely-text)] flex flex-wrap items-baseline gap-2">
                            {{ stats.cards_remaining_today }}
                            <span v-if="stats.daily_card_limit" class="text-sm font-bold text-[var(--vibely-text-muted)]">/ {{ stats.daily_card_limit }}</span>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                            <span v-if="stats.plan === 'Free'" class="text-[10px] text-brand font-bold bg-brand/10 px-2 py-0.5 rounded-full uppercase tracking-wider">Free Plan</span>
                            <span v-else class="text-[10px] text-amber-700 font-bold bg-amber-100 px-2 py-0.5 rounded-full uppercase tracking-wider">
                                Premium{{ stats.entitlement_source === 'manual' ? ' · Manual' : (stats.entitlement_source === 'subscription' || stats.entitlement_source === 'both' ? ' · Paid' : '') }}
                            </span>
                            <span v-if="stats.in_grace_period" class="text-[10px] text-red-700 font-bold bg-red-100 px-2 py-0.5 rounded-full uppercase tracking-wider">Grace Period</span>
                        </div>
                    </div>

                    <div class="vibely-panel p-6 flex flex-col justify-center items-start border-[var(--vibely-primary)]">
                        <h3 class="font-bold text-lg mb-1">Ready to create?</h3>
                        <p class="text-[var(--vibely-text-muted)] text-sm mb-3">Search for a track and build your next card.</p>
                        <Link :href="route('user.search')" class="vibely-primary-button px-4 py-2 text-sm">
                            Search Song →
                        </Link>
                    </div>

                    <div class="vibely-panel p-6">
                        <div class="text-sm font-medium text-gray-500 dark:text-[var(--vibely-text-muted)] mb-1">Saved Music</div>
                        <div class="text-3xl font-black text-gray-900 dark:text-[var(--vibely-text)]">{{ stats.saved_music }}</div>
                        <Link :href="route('user.saved-songs.index')" class="mt-3 inline-block text-sm font-bold text-brand">Open library →</Link>
                    </div>

                    <div class="vibely-panel p-6">
                        <div class="text-sm font-medium text-[var(--vibely-text-muted)] mb-1">Workspaces</div>
                        <div class="text-3xl font-black text-[var(--vibely-text)]">{{ stats.workspaces }}</div>
                        <Link :href="route('user.workspaces.index')" class="mt-3 inline-block text-sm font-bold text-brand">Manage →</Link>
                    </div>

                    <div class="vibely-panel p-6">
                        <div class="text-sm font-medium text-[var(--vibely-text-muted)] mb-1">Spotify</div>
                        <div class="text-sm font-black" :class="stats.spotify_connected ? 'text-[var(--vibely-primary)]' : 'text-[var(--vibely-text-muted)]'">
                            {{ stats.spotify_connected ? 'Connected' : 'Not connected' }}
                        </div>
                        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-2">
                            <Link :href="route('user.spotify.index')" class="text-sm font-bold text-brand">Open Studio →</Link>
                            <Link :href="route('user.connected-accounts.index')" class="text-sm font-bold text-brand">Manage connection →</Link>
                        </div>
                    </div>
                </div>

                <!-- Recent Cards -->
                <div class="vibely-panel p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-lg font-bold text-[var(--vibely-text)]">Recent Cards</h3>
                        <Link v-if="recentCards.length > 0" :href="route('user.cards.index')" class="text-sm font-medium text-brand hover:text-brand-hover">
                            View All History →
                        </Link>
                    </div>

                    <div v-if="recentCards.length > 0" class="grid grid-cols-2 md:grid-cols-6 gap-4">
                        <div v-for="card in recentCards" :key="card.id" class="group relative rounded-xl overflow-hidden border border-gray-200 aspect-[9/16] bg-gray-50 shadow-sm hover:shadow-md transition-shadow">
                            <img v-if="card.album_art_url" :src="card.album_art_url" class="absolute inset-0 w-full h-full object-cover opacity-80 blur-sm mix-blend-overlay" />
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent flex flex-col justify-end p-3">
                                <h4 class="text-white font-bold text-sm leading-tight line-clamp-2 mb-1">{{ card.song_title }}</h4>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-300 text-[10px] uppercase tracking-wider">{{ card.platform }}</span>
                                    <span class="w-2 h-2 rounded-full bg-green-400"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="text-center py-12 text-[var(--vibely-text-muted)]">
                        <div class="text-4xl mb-3">🎨</div>
                        <p>You haven't created any cards yet.</p>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

