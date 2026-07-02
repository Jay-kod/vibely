<script setup>
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useCardStore } from '@/Stores/useCardStore';
import { ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    categories: Array,
});

const store = useCardStore();
const isEnriching = ref(false);
const error = ref('');

const selectSong = async (track) => {
    isEnriching.value = true;
    error.value = '';
    
    try {
        const response = await axios.get(route('user.search.show', track.spotify_id || track.itunes_id || track.lastfm_id || 'custom'), {
            params: {
                source: track.source,
                title: track.title,
                artist: track.artist,
                album: track.album,
                album_art: track.album_art,
                release_year: track.release_year,
                duration_ms: track.duration_ms,
            }
        });

        const songData = response.data.song;

        // Save to Pinia Store
        store.resetCard();
        store.setSong({
            title: songData.title,
            artist: songData.artist,
            album: songData.album,
            albumArt: songData.album_art,
            releaseYear: songData.release_year,
            duration: songData.duration_ms,
            genre: songData.genre,
            bpm: songData.bpm,
            bpmEstimated: songData.bpm_estimated,
            musicalKey: songData.musical_key,
            keyEstimated: songData.key_estimated,
            streamCount: songData.stream_count,
            listenerCount: songData.listener_count,
        });
        
        // Log the search
        axios.post(route('user.search.log'), {
            query: track.title + ' ' + track.artist,
            song: songData.title,
            artist: songData.artist,
            source: track.source,
            external_id: track.spotify_id || track.itunes_id || track.lastfm_id || null,
            album: songData.album,
            album_art: songData.album_art,
            duration_ms: songData.duration_ms,
            release_year: songData.release_year,
            results_count: 1,
        }).catch(e => console.error('Failed to log search', e));

        // Redirect to Card Editor
        router.visit(route('user.card.create'));

    } catch (err) {
        console.error(err);
        error.value = 'Failed to load song details. Please try another track.';
        isEnriching.value = false;
    }
};
</script>

<template>
    <Head title="Trending Songs" />

    <AuthenticatedLayout>
        <template #header>
            Trending Songs
        </template>

        <div class="max-w-7xl mx-auto pb-12">
            
            <div class="bg-white dark:bg-forest-card rounded-2xl shadow-sm border border-gray-100 dark:border-forest-border p-6 sm:p-8">
                
                <h2 class="text-2xl font-black text-gray-900 dark:text-white tracking-tight mb-2">Discover What's Hot</h2>
                <p class="text-gray-500 dark:text-gray-400 mb-8">Browse the top charts and turn today's biggest hits into custom cards.</p>

                <div v-if="error" class="mb-6 bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 p-4 rounded-xl text-sm border border-red-100 dark:border-red-900/30 flex items-start gap-3">
                    <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>{{ error }}</span>
                </div>

                <div v-for="category in categories" :key="category.id" class="mb-12 last:mb-0">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <span class="w-1.5 h-6 bg-brand rounded-full"></span>
                            {{ category.title }}
                        </h3>
                    </div>

                    <div class="flex overflow-x-auto pb-6 -mx-2 px-2 snap-x snap-mandatory hide-scrollbar">
                        <div 
                            v-for="song in category.tracks" 
                            :key="song.itunes_id || song.lastfm_id || song.title"
                            @click="selectSong(song)"
                            class="group cursor-pointer flex-shrink-0 w-36 sm:w-44 mx-2 snap-start flex flex-col"
                        >
                            <!-- Album Art Container -->
                            <div class="relative w-full aspect-square rounded-xl overflow-hidden bg-gray-100 dark:bg-forest-border shadow-sm border border-gray-200 dark:border-forest-border mb-3 transition-transform duration-300 group-hover:-translate-y-1 group-hover:shadow-xl">
                                <!-- Overlay -->
                                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/40 transition-colors duration-300 z-10 flex items-center justify-center">
                                    <div class="w-10 h-10 bg-brand text-white rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 scale-50 group-hover:scale-100 transition-all duration-300 ease-out shadow-lg shadow-brand/30">
                                        <svg class="w-5 h-5 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                                    </div>
                                </div>
                                
                                <!-- Image -->
                                <img v-if="song.album_art" :src="song.album_art" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" :alt="song.title">
                                <div v-else class="w-full h-full flex items-center justify-center text-gray-400 bg-gray-100 dark:bg-forest-border">
                                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"></path></svg>
                                </div>
                            </div>

                            <!-- Text Info -->
                            <div>
                                <h4 class="font-bold text-gray-900 dark:text-white truncate text-sm mb-0.5 group-hover:text-brand transition-colors">{{ song.title }}</h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ song.artist }}</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Full Page Loading Overlay for Enrichment -->
        <div v-if="isEnriching" class="fixed inset-0 bg-white/80 dark:bg-[#0e1410]/90 backdrop-blur-sm z-50 flex flex-col items-center justify-center">
            <div class="relative w-24 h-24 mb-8">
                <div class="absolute inset-0 border-4 border-gray-200 dark:border-forest-border rounded-full"></div>
                <div class="absolute inset-0 border-4 border-brand rounded-full border-t-transparent animate-spin"></div>
                <div class="absolute inset-0 flex items-center justify-center">
                    <svg class="w-8 h-8 text-brand animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"></path></svg>
                </div>
            </div>
            <h3 class="text-2xl font-black text-gray-900 dark:text-white tracking-tight mb-2">Analyzing Track</h3>
            <p class="text-gray-500 dark:text-gray-400 font-medium animate-pulse">Extracting metadata & preparing AI insights...</p>
        </div>

    </AuthenticatedLayout>
</template>

<style scoped>
.hide-scrollbar::-webkit-scrollbar {
    display: none;
}
.hide-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
