<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="dark flex min-h-screen bg-forest-dark transition-colors duration-300">
        
        <!-- Left Side: Auth Form -->
        <div class="w-full lg:w-1/2 flex flex-col justify-center px-8 sm:px-16 xl:px-24">
            <div class="mb-10 max-w-md w-full mx-auto">
                <Link href="/" class="flex items-center gap-2 mb-10">
                    <ApplicationLogo class="h-10 w-10 text-brand" />
                    <span class="font-black text-2xl tracking-tight text-white">Vibely</span>
                </Link>
                <slot />
            </div>
        </div>

        <!-- Right Side: Dashboard Preview / Information -->
        <div class="hidden lg:flex w-1/2 bg-forest-card relative overflow-hidden flex-col justify-center items-center p-12 border-l border-forest-border">
            <!-- Background Decoration -->
            <div class="absolute top-0 right-0 w-full h-full bg-gradient-to-br from-brand/5 to-transparent pointer-events-none"></div>
            
            <div class="relative z-10 w-full max-w-lg">
                <h2 class="text-4xl font-black text-white mb-4 tracking-tight">Turn tracks into viral content.</h2>
                <p class="text-gray-400 mb-10 text-lg leading-relaxed">Discover music, build SongCards, and coordinate Spotify playlists in one cohesive workspace.</p>
                
                <!-- Dashboard preview -->
                <div class="bg-forest-dark border border-forest-border rounded-2xl shadow-2xl overflow-hidden relative group">
                    <!-- Preview title bar -->
                    <div class="flex gap-2 p-4 border-b border-forest-border bg-forest-card/50">
                        <div class="w-3 h-3 rounded-full bg-red-500/50"></div>
                        <div class="w-3 h-3 rounded-full bg-yellow-500/50"></div>
                        <div class="w-3 h-3 rounded-full bg-brand/50"></div>
                    </div>
                    
                    <div class="p-8">
                        <div class="flex gap-6 items-center">
                            <div class="w-24 h-24 rounded-xl shadow-lg flex-shrink-0 bg-gradient-to-br from-brand to-emerald-700 transform group-hover:scale-105 transition-transform duration-500"></div>
                            <div class="flex-grow">
                                <div class="h-5 w-3/4 bg-gray-700/50 rounded-full mb-3"></div>
                                <div class="h-4 w-1/2 bg-gray-800/50 rounded-full mb-6"></div>
                                
                                <div class="flex gap-2">
                                    <span class="px-3 py-1 bg-brand/10 border border-brand/20 text-brand text-xs rounded-lg font-bold uppercase tracking-wider">124 BPM</span>
                                    <span class="px-3 py-1 bg-brand/10 border border-brand/20 text-brand text-xs rounded-lg font-bold uppercase tracking-wider">C Minor</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>

    </div>
</template>
