<script setup>
import { Head } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
</script>

<template>
    <Head title="About Us" />

    <PublicLayout>
        <div class="max-w-3xl mx-auto py-20 px-6">
            <h1 class="text-5xl font-black text-gray-900 dark:text-white mb-8 tracking-tight">Built for Music Curators.</h1>
            
            <div class="prose prose-lg text-gray-600 dark:text-gray-400 dark:prose-headings:text-white dark:prose-strong:text-white">
                <p>
                    SongCard was born out of a simple frustration: sharing music on social media looked terrible. 
                    You're a DJ, a music blogger, or just someone with great taste. When you want to share a track, a plain screenshot from a streaming app doesn't do it justice.
                </p>
                <p>
                    We built SongCard to give your recommendations the premium visual treatment they deserve, while adding the data that music nerds actually care about: BPM, musical keys, release years, and stream counts.
                </p>
                
                <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-12 mb-4">How it works</h3>
                <p>
                    We use a complex backend engine that concurrently searches Spotify, Last.fm, iTunes, and Musixmatch to find the exact track you're looking for. Then, we compile the best metadata from all sources.
                </p>
                <p>
                    If data is missing (like a niche indie track's BPM), our AI model intelligently estimates the missing data based on the genre and audio profile.
                </p>
                
                <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-12 mb-4">Our Mission</h3>
                <p>
                    To help music curators look as good as their playlists sound.
                </p>
                
                <h3 class="text-2xl font-bold text-gray-900 dark:text-white mt-12 mb-6">Our Values</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 not-prose mb-12">
                    <div class="bg-gray-50 dark:bg-forest-card p-6 rounded-2xl border border-gray-100 dark:border-forest-border">
                        <div class="text-2xl mb-2">🎨</div>
                        <h4 class="font-bold text-gray-900 dark:text-white mb-2">Design First</h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400">We believe that beautiful design elevates the music it represents. We sweat the small details on every card template.</p>
                    </div>
                    <div class="bg-gray-50 dark:bg-forest-card p-6 rounded-2xl border border-gray-100 dark:border-forest-border">
                        <div class="text-2xl mb-2">⚡</div>
                        <h4 class="font-bold text-gray-900 dark:text-white mb-2">Speed is a Feature</h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Inspiration strikes fast. You shouldn't have to wait 30 seconds for a social post to render.</p>
                    </div>
                    <div class="bg-gray-50 dark:bg-forest-card p-6 rounded-2xl border border-gray-100 dark:border-forest-border">
                        <div class="text-2xl mb-2">🤖</div>
                        <h4 class="font-bold text-gray-900 dark:text-white mb-2">AI as an Assistant</h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400">We use AI to enrich missing metadata and write drafts, but we never use it to replace human curation.</p>
                    </div>
                    <div class="bg-gray-50 dark:bg-forest-card p-6 rounded-2xl border border-gray-100 dark:border-forest-border">
                        <div class="text-2xl mb-2">🎵</div>
                        <h4 class="font-bold text-gray-900 dark:text-white mb-2">For the Love of Music</h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Built by music nerds, for music nerds. We care about BPMs and sample sources as much as you do.</p>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
