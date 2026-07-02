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

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                
                <!-- Stats Row -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl p-6 border border-gray-100">
                        <div class="text-sm font-medium text-gray-500 mb-1">Total Cards Created</div>
                        <div class="text-3xl font-black text-gray-900">{{ stats.total_cards }}</div>
                    </div>
                    
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl p-6 border border-gray-100">
                        <div class="text-sm font-medium text-gray-500 mb-1">Cards Remaining Today</div>
                        <div class="text-3xl font-black text-gray-900 flex items-baseline gap-2">
                            {{ stats.cards_remaining_today }}
                            <span v-if="stats.plan === 'Free'" class="text-xs text-brand font-bold bg-brand/10 px-2 py-0.5 rounded-full uppercase tracking-wider">Free Plan</span>
                            <span v-else class="text-xs text-amber-600 font-bold bg-amber-50 px-2 py-0.5 rounded-full uppercase tracking-wider">Premium</span>
                        </div>
                    </div>

                    <div class="bg-brand overflow-hidden shadow-sm sm:rounded-2xl p-6 text-white flex flex-col justify-center items-start">
                        <h3 class="font-bold text-lg mb-1">Ready to create?</h3>
                        <p class="text-green-200 text-sm mb-3">Search for a track and build your next card.</p>
                        <Link :href="route('user.search')" class="bg-white text-brand-hover px-4 py-2 rounded-lg text-sm font-bold shadow-sm hover:shadow transition-all">
                            Search Song →
                        </Link>
                    </div>
                </div>

                <!-- Recent Cards -->
                <div class="bg-white shadow-sm sm:rounded-2xl border border-gray-100 p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-lg font-bold text-gray-900">Recent Cards</h3>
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

                    <div v-else class="text-center py-12 text-gray-500">
                        <div class="text-4xl mb-3">🎨</div>
                        <p>You haven't created any cards yet.</p>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

