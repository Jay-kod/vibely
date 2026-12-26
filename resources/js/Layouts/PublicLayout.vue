<script setup>
import { Link } from '@inertiajs/vue3';
import NavLink from '@/Components/NavLink.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { useTheme } from '@/Composables/useTheme';
import { ref } from 'vue';

const { isDark, toggleTheme } = useTheme();
const mobileMenuOpen = ref(false);
</script>

<template>
    <div class="min-h-screen flex flex-col bg-[var(--vibely-bg)] text-[var(--vibely-text)] transition-colors duration-300">
        <!-- Navigation Bar -->
        <nav class="border-b border-gray-100 dark:border-forest-border bg-white dark:bg-forest-dark/95 backdrop-blur sticky top-0 z-50 transition-colors duration-300">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <div class="flex items-center">
                        <Link :href="route('home')" class="flex items-center gap-2">
                            <ApplicationLogo class="block h-9 w-9 text-brand" />
                            <span class="font-black text-xl tracking-tight text-[var(--vibely-text)]">Vibely</span>
                        </Link>
                    </div>

                    <div class="hidden sm:flex sm:items-center sm:ml-6 gap-6 h-16">
                        <NavLink :href="route('home')" :active="route().current('home')">Home</NavLink>
                        <NavLink :href="route('about')" :active="route().current('about')">About</NavLink>
                        <NavLink :href="route('pricing')" :active="route().current('pricing')">Pricing</NavLink>
                        <NavLink :href="route('contact.index')" :active="route().current('contact.*')">Contact</NavLink>
                        
                        <div class="h-6 w-px bg-gray-200 dark:bg-forest-border"></div>

                        <button
                            type="button"
                            @click="toggleTheme"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-gray-500 shadow-sm hover:bg-[var(--vibely-surface-alt)] dark:text-gray-400 dark:hover:text-brand transition-colors"
                            :title="isDark ? 'Switch to light theme' : 'Switch to dark theme'"
                            :aria-label="isDark ? 'Switch to light theme' : 'Switch to dark theme'"
                        >
                            <svg v-if="isDark" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="4" stroke-width="1.8" />
                                <path stroke-linecap="round" stroke-width="1.8" d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" />
                            </svg>
                            <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.2 15.4A8.5 8.5 0 018.6 3.8 8.5 8.5 0 1020.2 15.4z" />
                            </svg>
                        </button>

                        <div class="h-6 w-px bg-gray-200 dark:bg-forest-border"></div>

                        <div v-if="$page.props.auth.user" class="flex items-center gap-4">
                            <Link :href="route('user.dashboard')" class="text-sm font-medium text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">Dashboard</Link>
                        </div>
                        <div v-else class="flex items-center gap-4">
                            <Link :href="route('user.login')" class="text-sm font-medium text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">Log in</Link>
                            <Link :href="route('user.register')" class="text-sm font-bold bg-brand hover:bg-brand-hover text-forest-dark px-4 py-2 rounded-full transition-colors">Sign up</Link>
                        </div>
                    </div>

                    <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" class="sm:hidden inline-flex items-center justify-center rounded-lg p-2 text-[var(--vibely-text-muted)] hover:text-[var(--vibely-primary)]" :aria-expanded="mobileMenuOpen">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                </div>

                <div v-if="mobileMenuOpen" class="sm:hidden border-t border-[var(--vibely-border)] py-3 space-y-1">
                    <Link :href="route('home')" class="block rounded-lg px-3 py-2 text-sm font-bold">Home</Link>
                    <Link :href="route('about')" class="block rounded-lg px-3 py-2 text-sm font-bold">About</Link>
                    <Link :href="route('pricing')" class="block rounded-lg px-3 py-2 text-sm font-bold">Pricing</Link>
                    <Link :href="route('contact.index')" class="block rounded-lg px-3 py-2 text-sm font-bold">Contact</Link>
                    <div class="flex items-center gap-3 px-3 pt-2">
                        <button type="button" @click="toggleTheme" class="rounded-lg border border-[var(--vibely-border)] px-3 py-2 text-sm">{{ isDark ? 'Light theme' : 'Dark theme' }}</button>
                        <Link v-if="!$page.props.auth.user" :href="route('user.login')" class="rounded-lg border border-[var(--vibely-border)] px-3 py-2 text-sm font-bold">Log in</Link>
                        <Link v-if="!$page.props.auth.user" :href="route('user.register')" class="vibely-primary-button px-3 py-2 text-sm">Sign up</Link>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="flex-grow">
            <slot />
        </main>

        <!-- Footer -->
        <footer class="bg-gray-50 dark:bg-forest-card border-t border-gray-100 dark:border-forest-border pt-16 pb-8 mt-auto transition-colors duration-300">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-12">
                    <div class="md:col-span-1">
                        <div class="flex items-center gap-2 mb-4">
                            <ApplicationLogo class="block h-8 w-8 text-brand" />
                            <span class="font-black text-xl text-[var(--vibely-text)]">Vibely</span>
                        </div>
                        <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed">
                            The ultimate tool for music curators, DJs, and fans to share their favorite tracks beautifully on social media. Turn metadata into viral posts.
                        </p>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 dark:text-white mb-4 uppercase tracking-wider text-sm">Product</h4>
                        <ul class="space-y-2">
                            <li><Link :href="route('home')" class="text-sm text-gray-500 hover:text-brand dark:text-gray-400 dark:hover:text-brand transition-colors">Features</Link></li>
                            <li><Link :href="route('pricing')" class="text-sm text-gray-500 hover:text-brand dark:text-gray-400 dark:hover:text-brand transition-colors">Pricing</Link></li>
                            <li><Link :href="route('user.register')" class="text-sm text-gray-500 hover:text-brand dark:text-gray-400 dark:hover:text-brand transition-colors">Create Free Account</Link></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 dark:text-white mb-4 uppercase tracking-wider text-sm">Company</h4>
                        <ul class="space-y-2">
                            <li><Link :href="route('about')" class="text-sm text-gray-500 hover:text-brand dark:text-gray-400 dark:hover:text-brand transition-colors">About Us</Link></li>
                            <li><Link :href="route('contact.index')" class="text-sm text-gray-500 hover:text-brand dark:text-gray-400 dark:hover:text-brand transition-colors">Contact Support</Link></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 dark:text-white mb-4 uppercase tracking-wider text-sm">Legal</h4>
                        <ul class="space-y-2">
                            <li><Link :href="route('privacy')" class="text-sm text-gray-500 hover:text-brand dark:text-gray-400 dark:hover:text-brand transition-colors">Privacy Policy</Link></li>
                            <li><Link :href="route('terms')" class="text-sm text-gray-500 hover:text-brand dark:text-gray-400 dark:hover:text-brand transition-colors">Terms of Service</Link></li>
                        </ul>
                    </div>
                </div>
                <div class="border-t border-gray-200 dark:border-forest-border pt-8 flex flex-col md:flex-row justify-between items-center">
                    <span class="text-sm text-[var(--vibely-text-muted)] mb-4 md:mb-0">© {{ new Date().getFullYear() }} Vibely. All rights reserved.</span>
                    <div class="text-sm text-gray-400 dark:text-gray-500">
                        Not affiliated with Spotify, Apple Music, or Last.fm.
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>

