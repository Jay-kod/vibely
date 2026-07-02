<script setup>
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useCardStore } from '@/Stores/useCardStore';
import { ref, computed } from 'vue';
import axios from 'axios';

const props = defineProps({
    newReleases: {
        type: Array,
        default: () => []
    },
    upcomingSongs: {
        type: Array,
        default: () => []
    }
});

const store = useCardStore();
const isEnriching = ref(false);
const error = ref('');

const timeFilter = ref('7 days');
const sortBy = ref('newest');

const filteredNewReleases = computed(() => {
    const now = Date.now() / 1000;
    
    // Filter
    let filtered = props.newReleases.filter(song => {
        const diffDays = (now - song.ts) / 86400;
        if (timeFilter.value === '7 days') return diffDays <= 7;
        if (timeFilter.value === '14 days') return diffDays <= 14;
        return true; 
    });

    // Sort
    filtered.sort((a, b) => {
        if (sortBy.value === 'newest') {
            return b.ts - a.ts; // Newest first
        } else if (sortBy.value === 'oldest') {
            return a.ts - b.ts; // Oldest first
        } else if (sortBy.value === 'year-newest') {
            return b.release_year - a.release_year;
        } else if (sortBy.value === 'year-oldest') {
            return a.release_year - b.release_year;
        } else if (sortBy.value === 'a-z') {
            return a.title.localeCompare(b.title);
        } else if (sortBy.value === 'z-a') {
            return b.title.localeCompare(a.title);
        }
        return 0;
    });

    return filtered;
});

const selectSong = async (track) => {
    isEnriching.value = true;
    error.value = '';
    
    try {
        // Fetch full enriched data
        const response = await axios.get(route('user.search.show', track.spotify_id || track.itunes_id || track.lastfm_id || 'custom'), {
            params: {
                source: track.source,
                title: track.title,
                artist: track.artist,
                album: track.album,
                album_art: track.album_art,
                release_year: track.release_year,
                duration_ms: track.duration_ms,
                preview_url: track.preview_url,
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
            previewUrl: songData.preview_url,
        });
        
        // Log the search again to bring it to the top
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
    <Head title="Recent Songs" />

    <AuthenticatedLayout>
        <template #header>
            New Releases
        </template>

        <div class="max-w-7xl mx-auto pb-12">
            
            <div class="bg-white dark:bg-forest-card rounded-2xl shadow-sm border border-gray-100 dark:border-forest-border p-6 sm:p-8 mb-8">
                <h2 class="text-2xl font-black text-gray-900 dark:text-white tracking-tight mb-2">Upcoming Songs</h2>
                <p class="text-gray-500 dark:text-gray-400 mb-8">Get ready for these upcoming releases.</p>

                <div v-if="upcomingSongs.length === 0" class="text-center py-8 bg-gray-50 dark:bg-forest-dark/30 rounded-xl border border-dashed border-gray-200 dark:border-forest-border mb-8">
                    <p class="text-gray-500 dark:text-gray-400">No upcoming releases found right now.</p>
                </div>
                
                <div v-else class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4 sm:gap-6 mb-8">
                    <div 
                        v-for="song in upcomingSongs" 
                        :key="song.spotify_id"
                        @click="selectSong(song)"
                        class="group cursor-pointer flex flex-col"
                    >
                        <div class="relative w-full aspect-square rounded-xl overflow-hidden bg-gray-100 dark:bg-forest-border shadow-sm border border-gray-200 dark:border-forest-border mb-3 transition-transform duration-300 group-hover:-translate-y-1 group-hover:shadow-xl">
                            <div class="absolute inset-0 bg-black/0 group-hover:bg-black/40 transition-colors duration-300 z-10 flex items-center justify-center">
                                <div class="w-12 h-12 bg-brand text-white rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 scale-50 group-hover:scale-100 transition-all duration-300 ease-out shadow-lg shadow-brand/30">
                                    <svg class="w-6 h-6 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                                </div>
                            </div>
                            <img v-if="song.album_art" :src="song.album_art" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" :alt="song.title">
                            <div v-else class="w-full h-full flex items-center justify-center text-gray-400">
                                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"></path></svg>
                            </div>
                            <div class="absolute top-2 right-2 bg-yellow-500 text-white text-[10px] font-bold px-2 py-1 rounded-md shadow-md z-20 uppercase tracking-wider">
                                {{ song.release_date }}
                            </div>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900 dark:text-white truncate text-sm mb-0.5 group-hover:text-brand transition-colors">{{ song.title }}</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ song.artist }}</p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-8 gap-4 mt-8 border-t border-gray-200 dark:border-forest-border pt-8">
                    <div>
                        <h2 class="text-2xl font-black text-gray-900 dark:text-white tracking-tight mb-2">Latest Releases</h2>
                        <p class="text-gray-500 dark:text-gray-400">The newest tracks that just dropped.</p>
                    </div>
                    
                    <!-- Controls (Sort & Filter) -->
                    <div class="flex flex-col sm:flex-row items-end sm:items-center gap-4">
                        <!-- Sort Dropdown -->
                        <div class="relative">
                            <select 
                                v-model="sortBy"
                                class="appearance-none bg-gray-100 dark:bg-forest-border border-none text-sm font-bold text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white rounded-xl py-2 pl-4 pr-10 cursor-pointer focus:ring-0 transition-colors"
                            >
                                <option value="newest">Newest Date</option>
                                <option value="oldest">Oldest Date</option>
                                <option value="year-newest">Release Year (Newest)</option>
                                <option value="year-oldest">Release Year (Oldest)</option>
                                <option value="a-z">Title (A-Z)</option>
                                <option value="z-a">Title (Z-A)</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 dark:text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </div>
                        </div>

                        <!-- Filter Toggle -->
                        <div class="flex items-center bg-gray-100 dark:bg-forest-border p-1 rounded-xl w-fit">
                            <button 
                                @click="timeFilter = '7 days'"
                                class="px-4 py-2 text-sm font-bold rounded-lg transition-all duration-200"
                                :class="timeFilter === '7 days' ? 'bg-white dark:bg-forest-card text-brand shadow-sm' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white'"
                            >
                                7 Days
                            </button>
                            <button 
                                @click="timeFilter = '14 days'"
                                class="px-4 py-2 text-sm font-bold rounded-lg transition-all duration-200"
                                :class="timeFilter === '14 days' ? 'bg-white dark:bg-forest-card text-brand shadow-sm' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white'"
                            >
                                14 Days
                            </button>
                            <button 
                                @click="timeFilter = '1 month'"
                                class="px-4 py-2 text-sm font-bold rounded-lg transition-all duration-200"
                                :class="timeFilter === '1 month' ? 'bg-white dark:bg-forest-card text-brand shadow-sm' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white'"
                            >
                                1 Month
                            </button>
                        </div>
                    </div>
                </div>

                <div v-if="error" class="mb-6 bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 p-4 rounded-xl text-sm border border-red-100 dark:border-red-900/30 flex items-start gap-3">
                    <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>{{ error }}</span>
                </div>

                <div v-if="filteredNewReleases.length === 0" class="text-center py-16 bg-gray-50 dark:bg-forest-dark/30 rounded-xl border border-dashed border-gray-200 dark:border-forest-border">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 dark:bg-forest-border text-gray-400 mb-4">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4M8 16l-4-4 4-4"></path></svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">No New Releases</h3>
                    <p class="text-gray-500 dark:text-gray-400 mb-6">Could not fetch new releases at this time.</p>
                </div>

                <div v-else class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4 sm:gap-6">
                    <div 
                        v-for="song in filteredNewReleases" 
                        :key="song.spotify_id || song.itunes_id"
                        @click="selectSong(song)"
                        class="group cursor-pointer flex flex-col"
                    >
                        <!-- Album Art Container -->
                        <div class="relative w-full aspect-square rounded-xl overflow-hidden bg-gray-100 dark:bg-forest-border shadow-sm border border-gray-200 dark:border-forest-border mb-3 transition-transform duration-300 group-hover:-translate-y-1 group-hover:shadow-xl">
                            <!-- Overlay -->
                            <div class="absolute inset-0 bg-black/0 group-hover:bg-black/40 transition-colors duration-300 z-10 flex items-center justify-center">
                                <div class="w-12 h-12 bg-brand text-white rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 scale-50 group-hover:scale-100 transition-all duration-300 ease-out shadow-lg shadow-brand/30">
                                    <svg class="w-6 h-6 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                                </div>
                            </div>
                            
                            <!-- Image -->
                            <img v-if="song.album_art" :src="song.album_art" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" :alt="song.title">
                            <div v-else class="w-full h-full flex items-center justify-center text-gray-400">
                                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"></path></svg>
                            </div>
                            <!-- Badge -->
                            <div class="absolute top-2 right-2 bg-brand/90 backdrop-blur-sm text-white text-[10px] font-bold px-2 py-1 rounded-md shadow-md z-20 uppercase tracking-wider">
                                {{ song.release_date }}
                            </div>
                        </div>

                        <!-- Text Info -->
                        <div>
                            <h3 class="font-bold text-gray-900 dark:text-white truncate text-sm mb-0.5 group-hover:text-brand transition-colors">{{ song.title }}</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ song.artist }}</p>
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
