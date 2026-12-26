<script setup>
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useCardStore } from '@/Stores/useCardStore';
import { ref, watch } from 'vue';
import axios from 'axios';

const props = defineProps({
    scope: {
        type: String,
        default: 'global',
    },
    selectedCountry: {
        type: String,
        default: null,
    },
    countries: {
        type: Array,
        default: () => [],
    },
    chart: {
        type: Object,
        default: () => ({
            available: false,
            tracks: [],
        }),
    },
});

const store = useCardStore();
const selectedChart = ref(props.scope === 'global' ? 'global' : props.selectedCountry);
const isLoadingChart = ref(false);
const isEnriching = ref(false);
const error = ref('');

watch(() => [props.scope, props.selectedCountry], ([scope, country]) => {
    selectedChart.value = scope === 'global' ? 'global' : country;
});

const changeChart = () => {
    const query = selectedChart.value === 'global'
        ? { scope: 'global' }
        : { scope: 'country', country: selectedChart.value };

    router.get(route('user.trending'), query, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        onStart: () => {
            isLoadingChart.value = true;
        },
        onFinish: () => {
            isLoadingChart.value = false;
        },
    });
};

const selectSong = async (track) => {
    isEnriching.value = true;
    error.value = '';

    try {
        const trackId = track.spotify_id || track.itunes_id || track.deezer_id || track.lastfm_id || 'custom';
        const response = await axios.get(route('user.search.show', trackId), {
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

        axios.post(route('user.search.log'), {
            query: track.title + ' ' + track.artist,
            song: songData.title,
            artist: songData.artist,
            source: track.source,
            external_id: track.spotify_id || track.itunes_id || track.deezer_id || track.lastfm_id || null,
            album: songData.album,
            album_art: songData.album_art,
            duration_ms: songData.duration_ms,
            release_year: songData.release_year,
            results_count: 1,
        }).catch(e => console.error('Failed to log search', e));

        router.visit(route('user.card.create'));
    } catch (err) {
        console.error(err);
        error.value = 'Failed to load song details. Please try another track.';
        isEnriching.value = false;
    }
};

const formatUpdatedAt = (value) => {
    if (!value) return null;

    const date = new Date(value);
    return Number.isNaN(date.getTime())
        ? value
        : new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
};
</script>

<template>
    <Head title="Trending Songs" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-[var(--vibely-text)] leading-tight">Music Charts</h2>
        </template>

        <div class="mx-auto max-w-7xl pb-12">
            <section class="vibely-panel relative mb-8 overflow-hidden p-6 sm:p-8">
                <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-brand/10 blur-3xl"></div>
                <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                    <div class="max-w-2xl">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-brand">Real-time chart sources</p>
                        <h1 class="mt-2 text-3xl font-black tracking-tight text-[var(--vibely-text)] sm:text-4xl">
                            What’s moving right now
                        </h1>
                        <p class="mt-3 text-sm leading-6 text-[var(--vibely-text-muted)]">
                            Explore global charts from Deezer without a key, with Last.fm as an optional source, or Apple Music charts by country.
                        </p>
                    </div>

                    <label class="block w-full max-w-sm">
                        <span class="mb-2 block text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">
                            Chart location
                        </span>
                        <select
                            v-model="selectedChart"
                            :disabled="isLoadingChart"
                            class="w-full rounded-xl border-gray-200 bg-[var(--vibely-surface)] px-4 py-3 text-sm font-semibold text-[var(--vibely-text)] shadow-sm focus:border-brand focus:ring-brand disabled:opacity-60"
                            @change="changeChart"
                        >
                            <option value="global">🌐 Global — Deezer (Last.fm optional)</option>
                            <option v-for="country in countries" :key="country.code" :value="country.code">
                                {{ country.name }} — Apple Music
                            </option>
                        </select>
                    </label>
                </div>
            </section>

            <div
                v-if="error"
                class="mb-6 flex items-start gap-3 rounded-xl border border-red-500/20 bg-red-500/5 p-4 text-sm text-red-700 dark:text-red-300"
                role="alert"
            >
                <span aria-hidden="true">!</span>
                <span>{{ error }}</span>
            </div>

            <section class="vibely-panel overflow-hidden">
                <div class="flex flex-col gap-4 border-b border-[var(--vibely-border)] p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-3">
                            <h2 class="text-xl font-black text-[var(--vibely-text)]">
                                {{ scope === 'global' ? 'Global Top Tracks' : `${countries.find(country => country.code === selectedCountry)?.name || 'Country'} Top Songs` }}
                            </h2>
                            <span class="rounded-full bg-brand/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-brand">
                                {{ chart.source || (scope === 'global' ? 'Last.fm' : 'Apple Music') }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                            Ranked chart data, not editorial recommendations.
                            <span v-if="chart.updated_at"> Source updated {{ formatUpdatedAt(chart.updated_at) }}.</span>
                            <span v-else-if="chart.checked_at"> Retrieved {{ formatUpdatedAt(chart.checked_at) }}.</span>
                        </p>
                    </div>
                    <a
                        v-if="chart.available && chart.source_url"
                        :href="chart.source_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 text-sm font-bold text-brand hover:text-brand-hover"
                    >
                        Verify chart source <span aria-hidden="true">↗</span>
                    </a>
                </div>

                <div v-if="isLoadingChart" class="grid min-h-64 place-items-center p-8" role="status">
                    <div class="text-center">
                        <div class="mx-auto h-10 w-10 animate-spin rounded-full border-4 border-brand/20 border-t-brand"></div>
                        <p class="mt-4 text-sm font-medium text-[var(--vibely-text-muted)]">Loading verified chart data…</p>
                    </div>
                </div>

                <div
                    v-else-if="!chart.available"
                    class="m-5 rounded-2xl border border-amber-500/20 bg-amber-500/5 p-6 sm:m-6 sm:p-8"
                    role="status"
                >
                    <div class="flex items-start gap-4">
                        <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-amber-500/10 text-xl text-amber-600">!</span>
                        <div>
                            <h3 class="font-bold text-[var(--vibely-text)]">Chart data is temporarily unavailable</h3>
                            <p class="mt-1 text-sm leading-6 text-[var(--vibely-text-muted)]">
                                {{ chart.message || 'The selected chart provider did not return verifiable chart data.' }}
                            </p>
                            <p v-if="scope === 'global'" class="mt-3 text-sm text-[var(--vibely-text-muted)]">
                                Global charts use Deezer without a key. Last.fm is optional; the chart will load when a supported provider is reachable again.
                            </p>
                        </div>
                    </div>
                </div>

                <div v-else-if="chart.tracks.length" class="grid grid-cols-2 gap-4 p-4 sm:grid-cols-3 sm:p-6 lg:grid-cols-4 xl:grid-cols-5">
                    <article
                        v-for="song in chart.tracks"
                        :key="`${song.source}-${song.itunes_id || song.deezer_id || song.lastfm_id || song.title}-${song.artist}`"
                        class="group min-w-0 overflow-hidden rounded-2xl border border-[var(--vibely-border)] bg-[var(--vibely-surface)] transition duration-200 hover:-translate-y-1 hover:shadow-lg"
                    >
                        <button
                            type="button"
                            class="block w-full text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-inset"
                            :disabled="isEnriching"
                            :aria-label="`Create a card for ${song.title} by ${song.artist}`"
                            @click="selectSong(song)"
                        >
                            <div class="relative aspect-square overflow-hidden bg-[var(--vibely-surface-alt)]">
                                <img
                                    v-if="song.album_art"
                                    :src="song.album_art"
                                    :alt="`${song.title} cover art`"
                                    loading="lazy"
                                    class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                />
                                <div v-else class="grid h-full place-items-center text-4xl text-[var(--vibely-text-muted)]" aria-hidden="true">♫</div>
                                <span class="absolute left-3 top-3 rounded-lg bg-black/75 px-2.5 py-1.5 text-xs font-black text-white backdrop-blur">
                                    #{{ song.rank }}
                                </span>
                                <span class="absolute bottom-3 right-3 grid h-9 w-9 place-items-center rounded-full bg-brand text-white opacity-0 shadow-lg transition group-hover:opacity-100">
                                    +
                                </span>
                            </div>
                            <div class="p-3.5">
                                <h3 class="truncate text-sm font-bold text-[var(--vibely-text)] group-hover:text-brand">{{ song.title }}</h3>
                                <p class="mt-1 truncate text-xs text-[var(--vibely-text-muted)]">{{ song.artist }}</p>
                                <p v-if="song.playcount" class="mt-3 text-[11px] font-semibold text-[var(--vibely-text-muted)]">
                                    {{ Number(song.playcount).toLocaleString() }} Last.fm plays
                                </p>
                                <p v-else class="mt-3 text-[11px] font-semibold text-[var(--vibely-text-muted)]">
                                    Rank {{ song.rank }} · {{ chart.source || 'Music chart' }}
                                </p>
                            </div>
                        </button>
                        <a
                            v-if="song.chart_url"
                            :href="song.chart_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mx-3.5 mb-3.5 inline-flex text-[11px] font-bold text-brand hover:text-brand-hover"
                            @click.stop
                        >
                            Verify track <span class="ml-1" aria-hidden="true">↗</span>
                        </a>
                    </article>
                </div>

                <div v-else class="p-10 text-center">
                    <div class="text-4xl text-[var(--vibely-text-muted)]" aria-hidden="true">♫</div>
                    <h3 class="mt-3 font-bold text-[var(--vibely-text)]">No chart tracks returned</h3>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">The provider returned no ranked tracks for this chart. Try another location.</p>
                </div>
            </section>

            <p class="mt-4 text-center text-xs leading-5 text-[var(--vibely-text-muted)]">
                Rankings and play counts are provided by the linked chart sources and may change as those charts update.
            </p>
        </div>

        <div v-if="isEnriching" class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-white/80 backdrop-blur-sm dark:bg-black/80">
            <div class="h-16 w-16 animate-spin rounded-full border-4 border-brand/20 border-t-brand"></div>
            <h3 class="mt-6 text-xl font-black text-[var(--vibely-text)]">Preparing your card</h3>
            <p class="mt-2 text-sm text-[var(--vibely-text-muted)]">Loading track details…</p>
        </div>
    </AuthenticatedLayout>
</template>
