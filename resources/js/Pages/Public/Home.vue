<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
    announcement: Object,
});
</script>

<template>
    <Head title="SongCard - Turn Tracks into Viral Posts" />

    <PublicLayout>
        
        <!-- Announcement Banner -->
        <div v-if="announcement" class="bg-brand text-forest-dark text-center py-2 px-4 text-sm font-bold shadow-sm">
            {{ announcement.message }}
            <a v-if="announcement.link" :href="announcement.link" class="underline ml-2">Learn more</a>
        </div>

        <!-- Hero Section -->
        <div class="relative overflow-hidden bg-white dark:bg-forest-dark transition-colors duration-300">
            <div class="max-w-7xl mx-auto px-6 pt-20 pb-24 text-center relative z-10">
                <h1 class="text-5xl md:text-7xl font-black text-gray-900 dark:text-white tracking-tight mb-6">
                    Stop posting boring <br class="hidden md:block">
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-brand via-green-400 to-emerald-500">Spotify screenshots.</span>
                </h1>
                
                <p class="mt-4 max-w-2xl text-xl text-gray-500 dark:text-gray-400 mx-auto mb-10">
                    Search any song. Pull real BPM, Key, and Stream stats instantly. Generate a beautiful, viral-ready card for TikTok, Instagram, or X in seconds.
                </p>

                <div class="flex justify-center gap-4">
                    <Link :href="route('user.register')" class="bg-brand hover:bg-brand-hover text-forest-dark font-bold py-4 px-8 rounded-full text-lg transition-transform hover:scale-105 shadow-xl shadow-brand/20">
                        Start Creating Free
                    </Link>
                    <Link :href="route('pricing')" class="bg-white hover:bg-gray-50 text-gray-900 dark:bg-forest-card dark:hover:bg-forest-border dark:text-white font-bold py-4 px-8 rounded-full text-lg border-2 border-gray-200 dark:border-forest-border transition-colors">
                        View Pricing
                    </Link>
                </div>
            </div>
            
            <!-- Ambient glow -->
            <div class="absolute top-0 left-1/2 -translate-x-1/2 w-full max-w-3xl h-64 bg-brand/10 blur-[100px] rounded-full pointer-events-none"></div>
        </div>

        <!-- Value Props -->
        <div class="bg-gray-50 dark:bg-forest-dark border-t border-gray-100 dark:border-forest-border py-20 transition-colors duration-300 relative">
            <div class="max-w-7xl mx-auto px-6 relative z-10">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-12">
                    <div class="text-center bg-white dark:bg-forest-card p-8 rounded-3xl border border-gray-100 dark:border-forest-border shadow-sm">
                        <div class="w-14 h-14 rounded-2xl bg-brand/10 flex items-center justify-center text-2xl mx-auto mb-4">🔍</div>
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">Instant Data</h3>
                        <p class="text-gray-500 dark:text-gray-400">We query Spotify, Last.fm, and iTunes to pull accurate metadata, stream counts, and listener stats instantly.</p>
                    </div>
                    <div class="text-center bg-white dark:bg-forest-card p-8 rounded-3xl border border-gray-100 dark:border-forest-border shadow-sm">
                        <div class="w-14 h-14 rounded-2xl bg-brand/10 flex items-center justify-center text-2xl mx-auto mb-4">✨</div>
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">AI Enriched</h3>
                        <p class="text-gray-500 dark:text-gray-400">Missing BPM or Key? Our Claude AI engine estimates musical data and generates hooky social media captions.</p>
                    </div>
                    <div class="text-center bg-white dark:bg-forest-card p-8 rounded-3xl border border-gray-100 dark:border-forest-border shadow-sm">
                        <div class="w-14 h-14 rounded-2xl bg-brand/10 flex items-center justify-center text-2xl mx-auto mb-4">🎨</div>
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">Perfectly Sized</h3>
                        <p class="text-gray-500 dark:text-gray-400">Export high-res PNGs in 9:16 for TikTok, 1:1 for Insta, or 16:9 for YouTube. No cropping required.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- How it Works Section -->
        <div class="bg-white dark:bg-forest-dark border-t border-gray-100 dark:border-forest-border py-24 transition-colors duration-300">
            <div class="max-w-7xl mx-auto px-6">
                <div class="text-center max-w-2xl mx-auto mb-16">
                    <h2 class="text-4xl font-black text-gray-900 dark:text-white tracking-tight mb-4">From song to social post in 3 steps.</h2>
                    <p class="text-xl text-gray-500 dark:text-gray-400">No design skills required. We handle the data and the layout.</p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 relative">
                    <!-- Connecting line behind steps (hidden on mobile) -->
                    <div class="hidden md:block absolute top-1/2 left-0 w-full h-0.5 bg-gradient-to-r from-transparent via-brand/20 to-transparent -translate-y-1/2 z-0"></div>

                    <!-- Step 1 -->
                    <div class="relative p-8 bg-gradient-to-br from-white to-gray-50 dark:from-forest-card dark:to-[#1a261f] rounded-3xl border border-gray-100 dark:border-forest-border shadow-sm hover:-translate-y-2 hover:shadow-xl hover:shadow-brand/5 hover:border-brand/30 dark:hover:border-brand/30 transition-all duration-300 group z-10">
                        <div class="text-8xl font-black text-brand/5 dark:text-brand/5 absolute top-2 right-4 pointer-events-none transition-transform group-hover:scale-110 group-hover:-translate-y-1 duration-300">1</div>
                        <div class="w-12 h-12 bg-brand/10 text-brand rounded-2xl flex items-center justify-center text-xl mb-6">🔍</div>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-3 relative z-10">Search any track</h3>
                        <p class="text-gray-500 dark:text-gray-400 relative z-10 leading-relaxed">Type in a song or artist. We instantly query the world's biggest music databases to fetch the metadata.</p>
                    </div>
                    
                    <!-- Step 2 -->
                    <div class="relative p-8 bg-gradient-to-br from-white to-gray-50 dark:from-forest-card dark:to-[#1a261f] rounded-3xl border border-gray-100 dark:border-forest-border shadow-sm hover:-translate-y-2 hover:shadow-xl hover:shadow-brand/5 hover:border-brand/30 dark:hover:border-brand/30 transition-all duration-300 group z-10 md:mt-12">
                        <div class="text-8xl font-black text-brand/5 dark:text-brand/5 absolute top-2 right-4 pointer-events-none transition-transform group-hover:scale-110 group-hover:-translate-y-1 duration-300">2</div>
                        <div class="w-12 h-12 bg-brand/10 text-brand rounded-2xl flex items-center justify-center text-xl mb-6">🎨</div>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-3 relative z-10">Choose your vibe</h3>
                        <p class="text-gray-500 dark:text-gray-400 relative z-10 leading-relaxed">Select a theme like Neon, Vinyl, or Dark Wave. Then pick your target platform (TikTok, IG, Twitter) for perfect cropping.</p>
                    </div>
                    
                    <!-- Step 3 -->
                    <div class="relative p-8 bg-gradient-to-br from-white to-gray-50 dark:from-forest-card dark:to-[#1a261f] rounded-3xl border border-gray-100 dark:border-forest-border shadow-sm hover:-translate-y-2 hover:shadow-xl hover:shadow-brand/5 hover:border-brand/30 dark:hover:border-brand/30 transition-all duration-300 group z-10">
                        <div class="text-8xl font-black text-brand/5 dark:text-brand/5 absolute top-2 right-4 pointer-events-none transition-transform group-hover:scale-110 group-hover:-translate-y-1 duration-300">3</div>
                        <div class="w-12 h-12 bg-brand/10 text-brand rounded-2xl flex items-center justify-center text-xl mb-6">✨</div>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-3 relative z-10">Export and Share</h3>
                        <p class="text-gray-500 dark:text-gray-400 relative z-10 leading-relaxed">Download a crystal-clear, high-res PNG ready to go viral. We even use AI to write a catchy caption for you.</p>
                    </div>
                </div>

                <div class="mt-16 text-center">
                    <Link :href="route('user.register')" class="inline-block bg-brand hover:bg-brand-hover text-forest-dark font-bold py-4 px-10 rounded-full text-lg transition-transform hover:scale-105 shadow-xl shadow-brand/20">
                        Try it for free
                    </Link>
                </div>
            </div>
        </div>

    </PublicLayout>
</template>

