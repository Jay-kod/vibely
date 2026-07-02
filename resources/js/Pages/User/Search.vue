<script setup>
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useCardStore } from '@/Stores/useCardStore';
import { ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    recentSearches: {
        type: Array,
        default: () => []
    }
});

const store = useCardStore();
const searchQuery = ref('');
const results = ref([]);
const isSearching = ref(false);
const isEnriching = ref(false);
const error = ref('');

const searchDebounced = () => {
    if (searchQuery.value.length < 2) {
        results.value = [];
        return;
    }

    if (window.searchTimeout) clearTimeout(window.searchTimeout);
    
    window.searchTimeout = setTimeout(async () => {
        isSearching.value = true;
        error.value = '';
        try {
            const response = await axios.get(route('user.search.query'), {
                params: { q: searchQuery.value }
            });
            results.value = response.data.results;
        } catch (err) {
            console.error(err);
            error.value = 'Failed to fetch search results.';
        } finally {
            isSearching.value = false;
        }
    }, 500); // 500ms debounce
};

const selectSong = async (track) => {
    isEnriching.value = true;
    error.value = '';
    
    try {
        // Fetch full enriched data
        const response = await axios.get(route('user.search.show', track.spotify_id || track.itunes_id || 'custom'), {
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
            plainLyrics: songData.plain_lyrics,
            syncedLyrics: songData.synced_lyrics,
        });
        
        // Log the search (await it so it completes before redirect)
        try {
            await axios.post(route('user.search.log'), {
                query: searchQuery.value,
                song: songData.title,
                artist: songData.artist,
                source: track.source,
                external_id: track.spotify_id || track.itunes_id || null,
                album: songData.album,
                album_art: track.album_art, // Use original URL, not base64!
                duration_ms: songData.duration_ms,
                release_year: songData.release_year,
                results_count: results.value.length,
            });
        } catch (e) {
            console.error('Failed to log search', e);
        }

        // Redirect to Card Editor
        router.visit(route('user.card.create'));

    } catch (err) {
        console.error(err);
        error.value = 'Failed to load song details. Please try another track.';
        isEnriching.value = false; // only stop spinner if failed, otherwise page transition happens
    }
};

const selectRecentSearch = (log) => {
    selectSong({
        source: log.source,
        spotify_id: log.source === 'spotify' ? log.external_id : null,
        itunes_id: log.source === 'itunes' ? log.external_id : null,
        title: log.selected_song,
        artist: log.selected_artist,
        album: log.album,
        album_art: log.album_art,
        release_year: log.release_year,
        duration_ms: log.duration_ms,
        preview_url: '', // Not stored in history, so we pass empty
    });
};
</script>

<template>
    <Head title="Search Song" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Find a Song</h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                
                <div class="flex flex-col lg:flex-row gap-8">
                    
                    <!-- Left: Search Box and Results -->
                    <div class="w-full lg:w-2/3">
                        <div class="bg-white/80 dark:bg-forest-card/80 backdrop-blur-xl p-6 sm:p-10 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.12)] border border-gray-200 dark:border-forest-border relative overflow-hidden">
                            
                            <!-- Subtle background glow -->
                            <div class="absolute -top-24 -right-24 w-48 h-48 bg-brand/10 rounded-full blur-3xl pointer-events-none"></div>

                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                    <span v-if="isSearching" class="animate-spin text-brand">⏳</span>
                                    <span v-else class="text-brand text-xl opacity-80">🔍</span>
                                </div>
                                <input 
                                    type="text" 
                                    v-model="searchQuery" 
                                    @input="searchDebounced"
                                    class="block w-full pl-12 pr-4 py-4 text-lg bg-white/50 dark:bg-forest-dark/40 backdrop-blur-md border border-gray-200 dark:border-forest-border/50 text-gray-900 dark:text-white rounded-2xl shadow-inner focus:border-brand focus:ring-4 focus:ring-brand/20 transition-all duration-300 placeholder-gray-400 dark:placeholder-gray-500" 
                                    placeholder="Type a song, artist, or album..."
                                    autocomplete="off"
                                >
                            </div>

                            <div v-if="error" class="mt-4 text-red-500 text-sm">
                                {{ error }}
                            </div>

                            <!-- Enrichment Loading State -->
                            <div v-if="isEnriching" class="mt-8 relative overflow-hidden rounded-2xl bg-gradient-to-br from-brand/10 to-purple-500/10 border border-brand/20 p-12 text-center shadow-lg">
                                <!-- Animated background shine -->
                                <div class="absolute inset-0 -translate-x-full animate-[shimmer_2s_infinite] bg-gradient-to-r from-transparent via-white/10 to-transparent"></div>
                                <div class="relative z-10">
                                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-brand/20 text-brand text-3xl animate-pulse mb-6">🎵</div>
                                    <h3 class="text-xl font-black bg-gradient-to-r from-brand to-purple-500 bg-clip-text text-transparent mb-2">Analyzing Track Data...</h3>
                                    <p class="text-gray-600 dark:text-gray-300 font-medium">Fetching BPM, Key, and Listener stats</p>
                                    <div class="mt-6 flex justify-center gap-2">
                                        <div class="w-2 h-2 rounded-full bg-brand animate-bounce" style="animation-delay: 0ms"></div>
                                        <div class="w-2 h-2 rounded-full bg-purple-500 animate-bounce" style="animation-delay: 150ms"></div>
                                        <div class="w-2 h-2 rounded-full bg-brand animate-bounce" style="animation-delay: 300ms"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Search Results -->
                            <div v-else-if="results.length > 0" class="mt-8 space-y-4">
                                <div 
                                    v-for="(track, index) in results" 
                                    :key="index"
                                    @click="selectSong(track)"
                                    class="flex items-center gap-5 p-4 rounded-2xl bg-white/40 dark:bg-forest-dark/20 backdrop-blur-md border border-gray-100 dark:border-forest-border/40 hover:bg-white dark:hover:bg-forest-card hover:-translate-y-1 hover:shadow-xl hover:shadow-brand/5 hover:border-brand/30 cursor-pointer transition-all duration-300 group"
                                >
                                    <div class="relative">
                                        <div class="absolute inset-0 bg-brand/20 blur-md rounded-lg group-hover:bg-brand/40 transition-colors"></div>
                                        <img :src="track.album_art || '/placeholder-art.png'" class="relative w-16 h-16 rounded-xl object-cover shadow-sm bg-gray-100 dark:bg-forest-dark z-10" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-lg font-bold text-gray-900 dark:text-white truncate group-hover:text-brand transition-colors duration-300">
                                            {{ track.title }}
                                        </h4>
                                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400 truncate">
                                            {{ track.artist }}
                                        </p>
                                        <div class="text-xs text-gray-400 dark:text-gray-500 mt-1.5 flex items-center gap-2 font-medium">
                                            <span v-if="track.release_year" class="px-2 py-0.5 rounded-full bg-gray-100 dark:bg-forest-border">{{ track.release_year }}</span>
                                            <span v-if="track.album" class="truncate opacity-80">{{ track.album }}</span>
                                        </div>
                                    </div>
                                    <div class="px-4 opacity-0 group-hover:opacity-100 group-hover:translate-x-2 text-brand transition-all duration-300">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                          <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            <!-- Empty State -->
                            <div v-else-if="searchQuery.length >= 2 && !isSearching && !isEnriching" class="mt-8 text-center text-gray-500 dark:text-gray-400 py-8">
                                No songs found matching "{{ searchQuery }}". Try a different spelling or artist.
                            </div>
                        </div>
                    </div>

                    <!-- Right: Search History -->
                    <div class="w-full lg:w-1/3">
                        <div class="sticky top-8 bg-white/70 dark:bg-forest-card/70 backdrop-blur-xl rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.12)] border border-gray-200 dark:border-forest-border overflow-hidden">
                            <div class="px-6 py-5 border-b border-gray-100 dark:border-forest-border bg-gray-50/50 dark:bg-forest-dark/30">
                                <h3 class="font-black text-gray-900 dark:text-white tracking-wide">Recent Searches</h3>
                            </div>
                            
                            <div class="p-4">
                                <div v-if="recentSearches.length > 0" class="space-y-1">
                                    <div 
                                        v-for="(log, index) in recentSearches" 
                                        :key="index"
                                        @click="selectRecentSearch(log)"
                                        class="flex items-center gap-4 p-3 rounded-2xl hover:bg-white dark:hover:bg-forest-dark hover:shadow-md cursor-pointer transition-all duration-300 group"
                                    >
                                        <img :src="log.album_art || '/placeholder-art.png'" class="w-12 h-12 rounded-xl object-cover shadow-sm bg-gray-100 dark:bg-forest-dark border border-gray-100 dark:border-forest-border" />
                                        <div class="flex-1 min-w-0">
                                            <h4 class="text-sm font-bold text-gray-900 dark:text-white truncate group-hover:text-brand transition-colors">
                                                {{ log.selected_song }}
                                            </h4>
                                            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">
                                                {{ log.selected_artist }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div v-else class="text-center py-10 flex flex-col items-center">
                                    <span class="text-4xl mb-3 opacity-20">🕒</span>
                                    <span class="text-gray-500 dark:text-gray-400 text-sm font-medium">No recent searches yet.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

