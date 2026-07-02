<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
</script>

<template>
    <Head title="Pricing" />

    <PublicLayout>
        <div class="max-w-5xl mx-auto py-20 px-6">
            <div class="text-center max-w-2xl mx-auto mb-16">
                <h1 class="text-5xl font-black text-gray-900 dark:text-white tracking-tight mb-4">Simple, transparent pricing.</h1>
                <p class="text-xl text-gray-500 dark:text-gray-400">Start for free. Upgrade when you go viral.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 max-w-4xl mx-auto">
                
                <!-- Free Tier -->
                <div class="bg-white dark:bg-forest-card rounded-3xl p-8 border-2 border-gray-100 dark:border-forest-border shadow-sm">
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">Hobbyist</h3>
                    <p class="text-gray-500 dark:text-gray-400 mb-6">Perfect for casual sharing.</p>
                    <div class="mb-6">
                        <span class="text-5xl font-black text-gray-900 dark:text-white">$0</span>
                        <span class="text-gray-500 dark:text-gray-400 font-medium">/ forever</span>
                    </div>
                    
                    <ul class="space-y-4 mb-8">
                        <li class="flex items-center gap-3 text-gray-700 dark:text-gray-300 font-medium">
                            <span class="text-brand">✓</span> 10 Cards per day
                        </li>
                        <li class="flex items-center gap-3 text-gray-700 dark:text-gray-300 font-medium">
                            <span class="text-brand">✓</span> Standard Themes
                        </li>
                        <li class="flex items-center gap-3 text-gray-700 dark:text-gray-300 font-medium">
                            <span class="text-brand">✓</span> Basic Metadata
                        </li>
                    </ul>
                    
                    <Link :href="route('user.register')" class="block w-full text-center bg-gray-100 dark:bg-forest-border hover:bg-gray-200 dark:hover:bg-forest-border/80 text-gray-900 dark:text-white font-bold py-3 rounded-xl transition-colors">
                        Start Free
                    </Link>
                </div>

                <!-- Premium Tier -->
                <div class="bg-forest-dark rounded-3xl p-8 border-2 border-brand shadow-2xl relative transform md:-translate-y-4">
                    <div class="absolute top-0 right-8 transform -translate-y-1/2 bg-brand text-forest-dark px-3 py-1 text-xs font-bold uppercase tracking-widest rounded-full">
                        Most Popular
                    </div>

                    <h3 class="text-2xl font-bold text-white mb-2">Creator Pro</h3>
                    <p class="text-gray-400 mb-6">For influencers, DJs, and labels.</p>
                    <div class="mb-6">
                        <span class="text-5xl font-black text-white">$12</span>
                        <span class="text-gray-400 font-medium">/ month</span>
                    </div>
                    
                    <ul class="space-y-4 mb-8">
                        <li class="flex items-center gap-3 text-white font-medium">
                            <span class="text-brand">✓</span> Unlimited Cards
                        </li>
                        <li class="flex items-center gap-3 text-white font-medium">
                            <span class="text-brand">✓</span> Premium Themes (Neon, Vinyl)
                        </li>
                        <li class="flex items-center gap-3 text-white font-medium">
                            <span class="text-brand">✓</span> AI Caption Generation
                        </li>
                        <li class="flex items-center gap-3 text-white font-medium">
                            <span class="text-brand">✓</span> Save Custom Colors
                        </li>
                    </ul>
                    
                    <Link :href="route('user.register')" class="block w-full text-center bg-brand hover:bg-brand-hover text-forest-dark font-bold py-3 rounded-xl transition-colors shadow-lg shadow-brand/30">
                        Get Pro
                    </Link>
                </div>

            </div>
        </div>
    </PublicLayout>
</template>

