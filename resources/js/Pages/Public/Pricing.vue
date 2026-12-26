<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';

defineProps({
    premiumPlan: {
        type: Object,
        required: true,
    },
    checkoutAvailable: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <Head title="Pricing" />

    <PublicLayout>
        <div class="max-w-5xl mx-auto py-20 px-6">
            <div class="text-center max-w-2xl mx-auto mb-16">
                <h1 class="text-5xl font-black text-[var(--vibely-text)] tracking-tight mb-4">Simple, transparent plans.</h1>
                <p class="text-xl text-[var(--vibely-text-muted)]">Choose the tools that fit your music workflow.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 max-w-4xl mx-auto">
                
                <!-- Free Tier -->
                <div class="vibely-panel rounded-3xl p-8">
                    <h3 class="text-2xl font-bold text-[var(--vibely-text)] mb-2">Free</h3>
                    <p class="text-[var(--vibely-text-muted)] mb-6">For music discovery and personal creative workflows.</p>
                    <div class="mb-6">
                        <span class="text-5xl font-black text-gray-900 dark:text-white">$0</span>
                        <span class="text-gray-500 dark:text-gray-400 font-medium">/ forever</span>
                    </div>
                    
                    <ul class="space-y-4 mb-8">
                        <li class="flex items-center gap-3 text-gray-700 dark:text-gray-300 font-medium">
                            <span class="text-[var(--vibely-primary)]">✓</span> Configurable daily Card limit
                        </li>
                        <li class="flex items-center gap-3 text-[var(--vibely-text)] font-medium">
                            <span class="text-[var(--vibely-primary)]">✓</span> SongCard themes
                        </li>
                        <li class="flex items-center gap-3 text-[var(--vibely-text)] font-medium">
                            <span class="text-[var(--vibely-primary)]">✓</span> Music discovery and workspace tools
                        </li>
                    </ul>
                    
                    <Link :href="route('user.register')" class="block w-full text-center bg-gray-100 dark:bg-forest-border hover:bg-gray-200 dark:hover:bg-forest-border/80 text-gray-900 dark:text-white font-bold py-3 rounded-xl transition-colors">
                        Start Free
                    </Link>
                </div>

                <!-- Premium Tier -->
                <div
                    v-if="premiumPlan.visible"
                    class="vibely-panel rounded-3xl p-8 border-[var(--vibely-primary)] relative transform md:-translate-y-4"
                >
                    <div class="absolute top-0 right-8 transform -translate-y-1/2 bg-[var(--vibely-primary)] text-black px-3 py-1 text-xs font-bold uppercase tracking-widest rounded-full">
                        Premium
                    </div>

                    <h3 class="text-2xl font-bold text-[var(--vibely-text)] mb-2">Premium</h3>
                    <p class="text-[var(--vibely-text-muted)] mb-6">{{ premiumPlan.description }}</p>
                    <div class="mb-6">
                        <span class="text-2xl font-black text-[var(--vibely-text)] sm:text-3xl">
                            {{ premiumPlan.price_label || 'Pricing available on request' }}
                        </span>
                    </div>
                    
                    <ul class="space-y-4 mb-8">
                        <li
                            v-for="feature in premiumPlan.features"
                            :key="feature"
                            class="flex items-center gap-3 text-[var(--vibely-text)] font-medium"
                        >
                            <span class="text-[var(--vibely-primary)]">✓</span> {{ feature }}
                        </li>
                    </ul>
                    
                    <div v-if="checkoutAvailable" class="rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-4">
                        <p class="text-sm font-bold text-[var(--vibely-text)]">Stripe checkout available</p>
                        <p class="mt-1 text-sm leading-6 text-[var(--vibely-text-muted)]">
                            Cancel anytime — access remains active through the end of your billing period.
                        </p>
                        <Link
                            :href="route('user.upgrade')"
                            class="vibely-primary-button mt-4 inline-flex w-full justify-center px-4 py-3"
                        >
                            Upgrade to Premium
                        </Link>
                    </div>
                    <div v-else class="rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-4">
                        <p class="text-sm font-bold text-[var(--vibely-text)]">Online checkout is not available yet</p>
                        <p class="mt-1 text-sm leading-6 text-[var(--vibely-text-muted)]">
                            Premium access is arranged manually. Contact us to ask about getting access.
                        </p>
                        <Link
                            :href="route('contact.index')"
                            class="vibely-primary-button mt-4 inline-flex w-full justify-center px-4 py-3"
                        >
                            Contact us about Premium
                        </Link>
                    </div>
                </div>

            </div>
        </div>
    </PublicLayout>
</template>

