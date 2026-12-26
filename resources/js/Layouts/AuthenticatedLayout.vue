<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NotificationDropdown from '@/Components/NotificationDropdown.vue';
import { Link, router } from '@inertiajs/vue3';
import { useTheme } from '@/Composables/useTheme';
import { confirmAction } from '@/Composables/useActionAlerts';
import { useActiveSidebarLink } from '@/Composables/useActiveSidebarLink';

// Sidebar is expanded by default on larger screens, collapsed on mobile
const isSidebarOpen = ref(window.innerWidth > 768);
const isMobile = ref(window.innerWidth <= 768);
const { isDark, toggleTheme } = useTheme();
const { navigation: sidebarNavigation } = useActiveSidebarLink();

const handleLogout = async () => {
    const confirmed = await confirmAction({
        title: 'Log out?',
        message: 'Are you sure you want to log out of your account?',
        confirmLabel: 'Log out',
        cancelLabel: 'Stay logged in',
    });

    if (confirmed) {
        router.post(route('user.logout'));
    }
};

const toggleSidebar = () => {
    if (isMobile.value) {
        isSidebarOpen.value = !isSidebarOpen.value;
        return;
    }
    isSidebarOpen.value = !isSidebarOpen.value;
};

const updateViewport = () => {
    isMobile.value = window.innerWidth <= 768;
    if (!isMobile.value) {
        isSidebarOpen.value = true;
    } else {
        isSidebarOpen.value = false;
    }
};

onMounted(() => window.addEventListener('resize', updateViewport));
onBeforeUnmount(() => window.removeEventListener('resize', updateViewport));
</script>

<template>
    <div class="flex h-screen bg-[var(--vibely-bg)] transition-colors duration-300 overflow-hidden font-sans text-[var(--vibely-text)]">
        
        <!-- Sidebar -->
        <aside 
            class="flex flex-col bg-[var(--vibely-surface)] border-r border-[var(--vibely-border)] transition-all duration-300 ease-in-out z-40 flex-shrink-0"
            :class="[
                isMobile ? 'fixed inset-y-0 left-0 shadow-2xl' : 'relative',
                isSidebarOpen ? (isMobile ? 'translate-x-0 w-64' : 'w-64') : (isMobile ? '-translate-x-full w-64' : 'w-20')
            ]"
        >
            <!-- Sidebar Header (Logo) -->
            <div class="h-16 flex items-center justify-center border-b border-gray-200 dark:border-forest-border px-4 transition-colors">
                <Link :href="route('user.dashboard')" class="flex items-center gap-3 overflow-hidden whitespace-nowrap">
                    <ApplicationLogo class="h-8 w-8 text-brand flex-shrink-0" />
                    <span 
                        class="font-black text-xl tracking-tight text-gray-900 dark:text-white transition-opacity duration-300"
                        :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 w-0 hidden'"
                    >
                        Vibely
                    </span>
                </Link>
            </div>

            <!-- Navigation Links -->
            <div ref="sidebarNavigation" class="sidebar-navigation flex-1 overflow-y-auto py-6 px-3 space-y-2">
                <div class="px-3 pb-1">
                    <span v-if="isSidebarOpen" class="text-[10px] font-semibold uppercase tracking-[0.14em] text-gray-400 dark:text-gray-500">Home</span>
                    <span v-else class="block border-t border-[var(--vibely-border)]" aria-hidden="true"></span>
                </div>

                <!-- Dashboard -->
                <Link 
                    :href="route('user.dashboard')" 
                    :aria-current="route().current('user.dashboard') ? 'page' : undefined"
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

                <div class="px-3 pt-4 pb-1">
                    <span v-if="isSidebarOpen" class="text-[10px] font-semibold uppercase tracking-[0.14em] text-gray-400 dark:text-gray-500">Explore & create</span>
                    <span v-else class="block border-t border-[var(--vibely-border)]" aria-hidden="true"></span>
                </div>

                <!-- Search Song -->
                <Link 
                    :href="route('user.search')" 
                    :aria-current="route().current('user.search') ? 'page' : undefined"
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

                <!-- Create Card -->
                <Link
                    :href="route('user.card.create')"
                    :aria-current="route().current('user.card.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-3 rounded-xl transition-colors group relative"
                    :class="route().current('user.card.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Create Card' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14"/></svg>
                    </div>
                    <span class="font-bold whitespace-nowrap" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Create Card</span>
                </Link>

                <!-- Spotify Studio -->
                <Link
                    :href="route('user.spotify.index')"
                    :aria-current="route().current('user.spotify.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-3 rounded-xl transition-colors group relative"
                    :class="route().current('user.spotify.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Spotify Studio' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" stroke-width="2"/><path stroke-linecap="round" stroke-width="2" d="M7.5 9.5c3-1 7-1 9.5.5M8 13c2.5-.8 5.5-.7 8 .5M9 16c2-.5 4-.4 6 .4"/></svg>
                    </div>
                    <span class="font-bold whitespace-nowrap" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Spotify Studio</span>
                </Link>

                <!-- AI Assistant -->
                <Link
                    :href="route('user.ai.index')"
                    :aria-current="route().current('user.ai.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-3 rounded-xl transition-colors group relative"
                    :class="route().current('user.ai.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'AI Assistant' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v3m0 12v3M3 12h3m12 0h3M7.5 7.5l2.1 2.1m4.8 4.8l2.1 2.1m0-9-2.1 2.1m-4.8 4.8-2.1 2.1M12 8a4 4 0 100 8 4 4 0 000-8z"/></svg>
                    </div>
                    <span class="font-bold whitespace-nowrap" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">AI Assistant</span>
                </Link>

                <!-- Workspaces -->
                <Link
                    :href="route('user.workspaces.index')"
                    :aria-current="route().current('user.workspaces.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-3 rounded-xl transition-colors group relative"
                    :class="route().current('user.workspaces.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Workspaces' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2M10 10a4 4 0 100-8 4 4 0 000 8zm10 10v-2a4 4 0 00-3-3.87M16 2.13a4 4 0 010 7.75"/></svg>
                    </div>
                    <span class="font-bold whitespace-nowrap" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Workspaces</span>
                </Link>

                <!-- Trending Songs -->
                <Link 
                    :href="route('user.trending')" 
                    :aria-current="route().current('user.trending') ? 'page' : undefined"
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
                    :aria-current="route().current('user.recent-songs') ? 'page' : undefined"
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

                <div class="px-3 pt-4 pb-1">
                    <span v-if="isSidebarOpen" class="text-[10px] font-semibold uppercase tracking-[0.14em] text-gray-400 dark:text-gray-500">Updates & library</span>
                    <span v-else class="block border-t border-[var(--vibely-border)]" aria-hidden="true"></span>
                </div>

                <!-- Notifications -->
                <Link 
                    :href="route('user.notifications.index')" 
                    :aria-current="route().current('user.notifications.index') ? 'page' : undefined"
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


                <!-- Saved Music -->
                <Link
                    :href="route('user.saved-songs.index')"
                    :aria-current="route().current('user.saved-songs.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-3 rounded-xl transition-colors group relative"
                    :class="route().current('user.saved-songs.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Saved Music' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                    </div>
                    <span class="font-bold whitespace-nowrap" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Saved Music</span>
                </Link>

                <Link
                    :href="route('user.connected-accounts.index')"
                    :aria-current="route().current('user.connected-accounts.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-3 rounded-xl transition-colors group relative"
                    :class="route().current('user.connected-accounts.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Connected Accounts' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 13a5 5 0 007.07 0l3-3a5 5 0 00-7.07-7.07l-1.72 1.71m2.72 6.36a5 5 0 01-7.07 0l-3-3a5 5 0 017.07-7.07l1.72 1.71"/></svg>
                    </div>
                    <span class="font-bold whitespace-nowrap" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Connected Accounts</span>
                </Link>

                <!-- My Cards -->
                <Link 
                    :href="route('user.cards.index')" 
                    :aria-current="route().current('user.cards.*') ? 'page' : undefined"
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

                <div class="px-3 pt-4 pb-1">
                    <span v-if="isSidebarOpen" class="text-[10px] font-semibold uppercase tracking-[0.14em] text-gray-400 dark:text-gray-500">Membership</span>
                    <span v-else class="block border-t border-[var(--vibely-border)]" aria-hidden="true"></span>
                </div>

                <!-- Upgrade -->
                <Link
                    :href="route('user.upgrade')"
                    :aria-current="route().current('user.upgrade') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-3 rounded-xl transition-colors group relative"
                    :class="route().current('user.upgrade') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Upgrade' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l3 6 6 .9-4.5 4.3 1.1 6.3L12 17.3l-5.6 3.2 1.1-6.3L3 9.9 9 9l3-6z"/></svg>
                    </div>
                    <span class="font-bold whitespace-nowrap" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Upgrade</span>
                </Link>

            </div>

            <div class="flex items-center gap-1 border-t border-[var(--vibely-border)] bg-[var(--vibely-surface)] p-2">
                <Link
                    :href="route('user.profile.edit')"
                    :aria-current="route().current('user.profile.*') ? 'page' : undefined"
                    class="flex min-w-0 flex-1 items-center rounded-xl py-3 transition-colors"
                    :class="[
                        isSidebarOpen ? 'gap-3 px-2' : 'justify-center',
                        route().current('user.profile.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white',
                    ]"
                    :title="!isSidebarOpen ? 'Profile Settings' : ''"
                    :aria-label="!isSidebarOpen ? 'Profile Settings' : undefined"
                >
                    <svg class="h-5 w-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 21a8 8 0 00-16 0m8-10a4 4 0 100-8 4 4 0 000 8z"/></svg>
                    <span v-if="isSidebarOpen" class="font-bold whitespace-nowrap">Profile Settings</span>
                </Link>
                <button
                    type="button"
                    class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-xl text-red-600 transition-colors hover:bg-red-500/10 focus:outline-none focus:ring-2 focus:ring-red-500 dark:text-red-400"
                    title="Log Out"
                    aria-label="Log Out"
                    @click="handleLogout"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M18 15l3-3m0 0l-3-3m3 3H9"/></svg>
                </button>
            </div>
        </aside>

        <button
            v-if="isMobile && isSidebarOpen"
            type="button"
            class="fixed inset-0 z-30 bg-black/50"
            aria-label="Close navigation"
            @click="isSidebarOpen = false"
        ></button>

        <!-- Main Content Wrapper -->
        <div class="flex-1 flex flex-col overflow-hidden w-full">
            
            <!-- Top Header -->
            <header class="h-16 flex items-center justify-between px-4 sm:px-6 bg-[var(--vibely-surface)] border-b border-[var(--vibely-border)] transition-colors duration-300 z-10">
                
                <!-- Left side Header (Hamburger & Page Title) -->
                <div class="flex items-center gap-4">
                    <button 
                        @click="toggleSidebar" 
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-gray-500 shadow-sm hover:bg-[var(--vibely-surface-alt)] dark:text-gray-400 focus:outline-none focus:ring-2 focus:ring-brand transition-colors"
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
                                        <span v-if="!$page.props.auth.user.email_verified_at && !$page.props.auth.user.phone_verified_at" class="absolute -top-1 -right-1 flex h-3 w-3">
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
                                    <DropdownLink :href="route('user.profile.edit')" class="dark:hover:bg-forest-border dark:text-gray-300 font-medium">
                                        Profile Settings
                                    </DropdownLink>
                                    <DropdownLink v-if="$page.props.auth.user.role === 'admin' || $page.props.auth.user.role === 'super_admin'" :href="route('admin.dashboard')" class="dark:hover:bg-forest-border dark:text-brand font-bold">
                                        Admin Console
                                    </DropdownLink>
                                </div>
                            </template>
                        </Dropdown>
                    </div>
                </div>
            </header>

            <!-- Main Page Content -->
            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-[var(--vibely-bg)] p-4 sm:p-6 lg:p-8 relative">
                <div
                    v-if="$page.props.auth.user && !$page.props.auth.user.email_verified"
                    role="status"
                    aria-live="polite"
                    class="mb-6 flex flex-col gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <p class="font-bold text-amber-800 dark:text-amber-200">Email verification is still pending</p>
                        <p class="mt-1 text-sm text-amber-700 dark:text-amber-300">You can continue using Vibely and verify your email whenever you're ready.</p>
                    </div>
                    <Link
                        :href="route('user.verification.notice')"
                        class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-amber-500/40 px-4 py-2 text-sm font-bold text-amber-800 transition-colors hover:bg-amber-500/10 dark:text-amber-200"
                    >
                        Verify email
                    </Link>
                </div>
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

