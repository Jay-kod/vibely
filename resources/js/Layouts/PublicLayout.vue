<script setup>
import { Link } from '@inertiajs/vue3';
import NavLink from '@/Components/NavLink.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { useTheme } from '@/Composables/useTheme';

const { isDark, toggleTheme } = useTheme();
</script>

<template>
    <div class="min-h-screen flex flex-col bg-white dark:bg-forest-dark transition-colors duration-300">
        <!-- Navigation Bar -->
        <nav class="border-b border-gray-100 dark:border-forest-border bg-white dark:bg-forest-dark/95 backdrop-blur sticky top-0 z-50 transition-colors duration-300">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <div class="flex items-center">
                        <Link :href="route('home')" class="flex items-center gap-2">
                            <ApplicationLogo class="block h-9 w-9 text-brand" />
                            <span class="font-black text-xl tracking-tight text-gray-900 dark:text-white">SongCard</span>
                        </Link>
                    </div>

                    <div class="hidden sm:flex sm:items-center sm:ml-6 gap-6 h-16">
                        <NavLink :href="route('home')" :active="route().current('home')">Home</NavLink>
                        <NavLink :href="route('about')" :active="route().current('about')">About</NavLink>
                        <NavLink :href="route('pricing')" :active="route().current('pricing')">Pricing</NavLink>
                        <NavLink :href="route('contact.index')" :active="route().current('contact.*')">Contact</NavLink>
                        
                        <div class="h-6 w-px bg-gray-200 dark:bg-forest-border"></div>

                        <button @click="toggleTheme" class="text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-brand transition-colors text-lg" title="Toggle Theme">
                            <span v-if="isDark">☀️</span>
                            <span v-else>🌙</span>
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
                            <span class="font-black text-xl text-gray-900 dark:text-white">SongCard</span>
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
                            <li><a href="#" class="text-sm text-gray-500 hover:text-brand dark:text-gray-400 dark:hover:text-brand transition-colors">Twitter / X</a></li>
                            <li><a href="#" class="text-sm text-gray-500 hover:text-brand dark:text-gray-400 dark:hover:text-brand transition-colors">Instagram</a></li>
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
                    <span class="text-sm text-gray-400 dark:text-gray-500 mb-4 md:mb-0">© {{ new Date().getFullYear() }} SongCard.io. All rights reserved.</span>
                    <div class="text-sm text-gray-400 dark:text-gray-500">
                        Not affiliated with Spotify, Apple Music, or Last.fm.
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>

