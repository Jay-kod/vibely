<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { confirmAction } from '@/Composables/useActionAlerts';

defineProps({ savedSongs: Object });

const removeSong = async (songId) => {
    const confirmed = await confirmAction({
        title: 'Remove saved song?',
        message: 'This song will be removed from your saved music library.',
        confirmLabel: 'Remove song',
    });

    if (confirmed) router.delete(route('user.saved-songs.destroy', songId));
};
</script>

<template>
    <Head title="Saved Music" />
    <AuthenticatedLayout>
        <template #header>Saved Music</template>

        <section class="vibely-panel p-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-[var(--vibely-primary)]">Your library</p>
                    <h2 class="mt-1 text-2xl font-black text-[var(--vibely-text)]">Saved tracks</h2>
                </div>
                <span class="rounded-full border border-[var(--vibely-border)] px-3 py-1 text-sm text-[var(--vibely-text-muted)]">
                    {{ savedSongs.total }} tracks
                </span>
            </div>

            <div v-if="savedSongs.data.length" class="mt-6 grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <article v-for="song in savedSongs.data" :key="song.id" class="overflow-hidden rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface)]">
                    <img v-if="song.album_art_url" :src="song.album_art_url" :alt="song.album || song.song_title" class="h-44 w-full object-cover" />
                    <div v-else class="h-44 bg-[var(--vibely-surface-alt)]"></div>
                    <div class="p-4">
                        <h3 class="font-black text-[var(--vibely-text)]">{{ song.song_title }}</h3>
                        <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">{{ song.artist }}</p>
                        <div class="mt-4 flex items-center justify-between">
                            <span class="text-xs text-[var(--vibely-text-muted)]">{{ song.album || 'Single' }}</span>
                            <button @click="removeSong(song.id)" class="rounded-lg border border-red-400/50 px-3 py-1.5 text-xs font-bold text-red-500">
                                Remove
                            </button>
                        </div>
                    </div>
                </article>
            </div>

            <div v-else class="mt-8 text-center py-12">
                <p class="text-4xl">🎵</p>
                <p class="mt-3 font-bold text-[var(--vibely-text)]">No saved songs yet</p>
                <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">Save tracks while discovering music.</p>
            </div>

            <nav v-if="savedSongs.links?.length" class="mt-6 flex flex-wrap gap-2">
                <button v-for="link in savedSongs.links" :key="link.label" :disabled="!link.url" @click="link.url && router.visit(link.url)" class="rounded-lg border border-[var(--vibely-border)] px-3 py-1.5 text-xs" :class="link.active ? 'bg-[var(--vibely-primary)] text-black' : 'text-[var(--vibely-text-muted)]'" v-html="link.label"></button>
            </nav>
        </section>
    </AuthenticatedLayout>
</template>
