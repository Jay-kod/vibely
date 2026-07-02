<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NotificationDropdown from '@/Components/NotificationDropdown.vue';
import { Link } from '@inertiajs/vue3';
import { useTheme } from '@/Composables/useTheme';

// Sidebar is expanded by default on larger screens, collapsed on mobile
const isSidebarOpen = ref(window.innerWidth > 768);
const { isDark, toggleTheme } = useTheme();

const toggleSidebar = () => {
    isSidebarOpen.value = !isSidebarOpen.value;
};
</script>

<template>
    <div class="flex h-screen bg-gray-100 dark:bg-[#0e1410] transition-colors duration-300 overflow-hidden font-sans text-gray-900 dark:text-gray-100">
        
        <!-- Sidebar -->
        <aside 
            class="flex flex-col bg-white dark:bg-forest-card border-r border-gray-200 dark:border-forest-border transition-all duration-300 ease-in-out z-20 flex-shrink-0"
            :class="isSidebarOpen ? 'w-64' : 'w-20'"
        >
            <!-- Sidebar Header (Logo) -->
            <div class="h-16 flex items-center justify-center border-b border-gray-200 dark:border-forest-border px-4 transition-colors">
                <Link :href="route('user.dashboard')" class="flex items-center gap-3 overflow-hidden whitespace-nowrap">
                    <ApplicationLogo class="h-8 w-8 text-brand flex-shrink-0" />
                    <span 
                        class="font-black text-xl tracking-tight text-gray-900 dark:text-white transition-opacity duration-300"
                        :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 w-0 hidden'"
                    >
                        SongCard
                    </span>
                </Link>
            </div>

            <!-- Navigation Links -->
            <div class="flex-1 overflow-y-auto py-6 px-3 space-y-2">
                
                <!-- Dashboard -->
                <Link 
                    :href="route('user.dashboard')" 
                    class="flex items-center gap-4 px-3 py-3 rounded-xl transition-colors group relative"
                    :class="route().current('user.dashboard') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Dashboard' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    </div>
                    <span 
                        class="font-bold whitespace-nowrap transition-opacity duration-300"
                        :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'"
                    >
                        Dashboard
                    </span>
                </Link>

                <!-- Search Song -->
                <Link 
                    :href="route('user.search')" 
                    class="flex items-center gap-4 px-3 py-3 rounded-xl transition-colors group relative"
                    :class="route().current('user.search') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Search Song' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <span 
                        class="font-bold whitespace-nowrap transition-opacity duration-300"
                        :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'"
                    >
                        Search Song
                    </span>
                </Link>

                <!-- Trending Songs -->
                <Link 
                    :href="route('user.trending')" 
                    class="flex items-center gap-4 px-3 py-3 rounded-xl transition-colors group relative"
                    :class="route().current('user.trending') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Trending Songs' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                    </div>
                    <span 
                        class="font-bold whitespace-nowrap transition-opacity duration-300"
                        :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'"
                    >
                        Trending Songs
                    </span>
                </Link>

                <!-- New Releases -->
                <Link 
                    :href="route('user.recent-songs')" 
                    class="flex items-center gap-4 px-3 py-3 rounded-xl transition-colors group relative"
                    :class="route().current('user.recent-songs') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'New Releases' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <!-- Rocket icon for new releases -->
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    </div>
                    <span 
                        class="font-bold whitespace-nowrap transition-opacity duration-300"
                        :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'"
                    >
                        New Releases
                    </span>
                </Link>

                <!-- Notifications -->
                <Link 
                    :href="route('user.notifications.index')" 
                    class="flex items-center justify-between px-3 py-3 rounded-xl transition-colors group relative"
                    :class="route().current('user.notifications.index') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Notifications' : ''"
                >
                    <div class="flex items-center gap-4">
                        <div class="flex items-center justify-center w-8 h-8 flex-shrink-0 relative">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                            <!-- Mini badge for collapsed state -->
                            <span v-if="!isSidebarOpen && $page.props.auth.unread_notifications_count > 0" class="absolute top-0 right-0 w-3 h-3 bg-red-500 rounded-full border-2 border-white dark:border-forest-dark"></span>
                        </div>
                        <span 
                            class="font-bold whitespace-nowrap transition-opacity duration-300"
                            :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'"
                        >
                            Notifications
                        </span>
                    </div>
                    <!-- Full badge for expanded state -->
                    <span v-if="isSidebarOpen && $page.props.auth.unread_notifications_count > 0" class="bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full">
                        {{ $page.props.auth.unread_notifications_count > 9 ? '9+' : $page.props.auth.unread_notifications_count }}
                    </span>
                </Link>


                <!-- My Cards -->
                <Link 
                    :href="route('user.cards.index')" 
                    class="flex items-center gap-4 px-3 py-3 rounded-xl transition-colors group relative"
                    :class="route().current('user.cards.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'My Cards' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </div>
                    <span 
                        class="font-bold whitespace-nowrap transition-opacity duration-300"
                        :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'"
                    >
                        My Cards
                    </span>
                </Link>

            </div>
        </aside>

        <!-- Main Content Wrapper -->
        <div class="flex-1 flex flex-col overflow-hidden w-full">
            
            <!-- Top Header -->
            <header class="h-16 flex items-center justify-between px-6 bg-white dark:bg-forest-card border-b border-gray-200 dark:border-forest-border transition-colors duration-300 z-10 shadow-sm dark:shadow-none">
                
                <!-- Left side Header (Hamburger & Page Title) -->
                <div class="flex items-center gap-4">
                    <button 
                        @click="toggleSidebar" 
                        class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-forest-border focus:outline-none focus:ring-2 focus:ring-brand transition-colors"
                        title="Toggle Sidebar"
                    >
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    
                    <!-- Page Header Slot (Dynamic Page Title) -->
                    <div v-if="$slots.header" class="hidden sm:block text-xl font-bold text-gray-800 dark:text-white mt-1">
                        <slot name="header" />
                    </div>
                </div>

                <!-- Right side Header (Profile, Theme) -->
                <div class="flex items-center gap-4">
                    <!-- Theme Toggle -->
                    <button @click="toggleTheme" class="text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-brand transition-colors text-xl" title="Toggle Theme">
                        <span v-if="isDark">☀️</span>
                        <span v-else>🌙</span>
                    </button>

                    <!-- Notifications Dropdown -->
                    <NotificationDropdown :admin="false" />

                    <!-- Settings Dropdown -->
                    <div class="relative">
                        <Dropdown align="right" width="48">
                            <template #trigger>
                                <button type="button" class="flex items-center gap-3 px-2 py-1.5 rounded-lg hover:bg-gray-50 dark:hover:bg-forest-border transition-colors focus:outline-none focus:ring-2 focus:ring-brand">
                                    <div class="relative">
                                        <div class="w-8 h-8 rounded-full bg-brand/20 text-brand flex items-center justify-center font-bold text-sm uppercase">
                                            {{ $page.props.auth.user.name.charAt(0) }}
                                        </div>
                                        <span v-if="!$page.props.auth.user.email_verified_at || !$page.props.auth.user.phone_verified_at" class="absolute -top-1 -right-1 flex h-3 w-3">
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-3 w-3 bg-red-500 border border-white dark:border-forest-dark"></span>
                                        </span>
                                    </div>
                                    <span class="hidden sm:block text-sm font-bold text-gray-700 dark:text-gray-200">
                                        {{ $page.props.auth.user.name }}
                                    </span>
                                    <svg class="h-4 w-4 text-gray-500 dark:text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </template>

                            <template #content>
                                <div class="dark:bg-forest-card border dark:border-forest-border rounded-md shadow-lg overflow-hidden py-1">
                                    <DropdownLink :href="route('user.profile.edit')" class="dark:hover:bg-forest-border dark:text-gray-300 font-medium flex items-center justify-between">
                                        <span>Profile Settings</span>
                                        <span v-if="!$page.props.auth.user.email_verified_at || !$page.props.auth.user.phone_verified_at" class="flex h-2 w-2 relative">
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-2 w-2 bg-red-500"></span>
                                        </span>
                                    </DropdownLink>
                                    <DropdownLink v-if="$page.props.auth.user.role === 'admin' || $page.props.auth.user.role === 'super_admin'" :href="route('admin.dashboard')" class="dark:hover:bg-forest-border dark:text-brand font-bold">
                                        Admin Console
                                    </DropdownLink>
                                    <div class="border-t border-gray-100 dark:border-forest-border my-1"></div>
                                    <DropdownLink :href="route('user.logout')" method="post" as="button" class="dark:hover:bg-forest-border text-red-600 dark:text-red-400 font-bold w-full text-left">
                                        Log Out
                                    </DropdownLink>
                                </div>
                            </template>
                        </Dropdown>
                    </div>
                </div>
            </header>

            <!-- Main Page Content -->
            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 dark:bg-[#0e1410] p-4 sm:p-8 relative">
                <slot />
            </main>
        </div>
    </div>
</template>

<style>
/* Base dark mode styles */
html.dark {
    color-scheme: dark;
}
/* Strip default h2 styles applied to slots so we can override them cleanly */
html.dark h2.font-semibold.text-gray-800 {
    color: white !important;
}
</style>

