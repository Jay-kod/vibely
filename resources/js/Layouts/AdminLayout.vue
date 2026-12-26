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
        message: 'Are you sure you want to log out of your admin account?',
        confirmLabel: 'Log out',
        cancelLabel: 'Stay logged in',
    });

    if (confirmed) {
        router.post(route('admin.logout'));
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
    <div class="admin-theme flex h-screen bg-[var(--vibely-bg)] transition-colors duration-300 overflow-hidden font-sans text-[var(--vibely-text)]">
        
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
                <Link :href="route('admin.dashboard')" class="flex items-center gap-3 overflow-hidden whitespace-nowrap">
                    <ApplicationLogo class="h-8 w-8 text-blue-500 flex-shrink-0" />
                    <span 
                        class="font-black text-xl tracking-tight text-brand transition-opacity duration-300 flex flex-col leading-none"
                        :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 w-0 hidden'"
                    >
                        <span>Vibely</span>
                        <span class="text-[10px] uppercase tracking-widest text-gray-400">Admin</span>
                    </span>
                </Link>
            </div>

            <!-- Navigation Links -->
            <div ref="sidebarNavigation" class="sidebar-navigation flex-1 overflow-y-auto py-4 px-3 space-y-1">
                <div class="px-3 pb-1">
                    <span v-if="isSidebarOpen" class="text-[10px] font-semibold uppercase tracking-[0.14em] text-gray-400 dark:text-gray-500">Overview</span>
                    <span v-else class="block border-t border-[var(--vibely-border)]" aria-hidden="true"></span>
                </div>

                <!-- Overview -->
                <Link 
                    :href="route('admin.dashboard')" 
                    :aria-current="route().current('admin.dashboard') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-2 rounded-xl transition-colors group relative"
                    :class="route().current('admin.dashboard') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Overview' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    </div>
                    <span 
                        class="font-bold whitespace-nowrap transition-opacity duration-300"
                        :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'"
                    >
                        Overview
                    </span>
                </Link>

                <div class="px-3 pt-3 pb-1">
                    <span v-if="isSidebarOpen" class="text-[10px] font-semibold uppercase tracking-[0.14em] text-gray-400 dark:text-gray-500">API Connections</span>
                    <span v-else class="block border-t border-[var(--vibely-border)]" aria-hidden="true"></span>
                </div>

                <!-- API Keys -->
                <Link 
                    :href="route('admin.api-keys.index')" 
                    :aria-current="route().current('admin.api-keys.*') || route().current('admin.gemini.*') || route().current('admin.spotify.index') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-2 rounded-xl transition-colors group relative"
                    :class="route().current('admin.api-keys.*') || route().current('admin.gemini.*') || route().current('admin.spotify.index') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'API Connections' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                    </div>
                    <span 
                        class="font-bold whitespace-nowrap transition-opacity duration-300"
                        :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'"
                    >
                        API Connections
                    </span>
                </Link>

                <Link
                    :href="route('admin.spotify.accounts.index')"
                    :aria-current="route().current('admin.spotify.accounts.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-2 rounded-xl transition-colors group relative"
                    :class="route().current('admin.spotify.accounts.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Connected Spotify Accounts' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke-width="2"/><path stroke-linecap="round" stroke-width="2" d="M7.5 9.5c3-1 7-1 9.5.5M8 13c2.5-.8 5.5-.7 8 .5M9 16c2-.5 4-.4 6 .4"/></svg>
                    </div>
                    <span class="font-bold whitespace-nowrap transition-opacity duration-300" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">
                        Connected Spotify Accounts
                    </span>
                </Link>

                <div class="px-3 pt-3 pb-1">
                    <span v-if="isSidebarOpen" class="text-[10px] font-semibold uppercase tracking-[0.14em] text-gray-400 dark:text-gray-500">People & activity</span>
                    <span v-else class="block border-t border-[var(--vibely-border)]" aria-hidden="true"></span>
                </div>

                <!-- Users -->
                <Link 
                    :href="route('admin.users.index')" 
                    :aria-current="route().current('admin.users.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-2 rounded-xl transition-colors group relative"
                    :class="route().current('admin.users.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Users' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </div>
                    <span 
                        class="font-bold whitespace-nowrap transition-opacity duration-300"
                        :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'"
                    >
                        Users
                    </span>
                </Link>

                <!-- Workspace Administration -->
                <Link
                    :href="route('admin.workspaces.index')"
                    :aria-current="route().current('admin.workspaces.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-2 rounded-xl transition-colors group relative"
                    :class="route().current('admin.workspaces.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Workspaces' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2M10 10a4 4 0 100-8 4 4 0 000 8zm10 10v-2a4 4 0 00-3-3.87M16 2.13a4 4 0 010 7.75"/></svg>
                    </div>
                    <span class="font-bold whitespace-nowrap transition-opacity duration-300" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Workspaces</span>
                </Link>

                <!-- Analytics -->
                <Link
                    :href="route('admin.analytics.index')"
                    :aria-current="route().current('admin.analytics.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-2 rounded-xl transition-colors group relative"
                    :class="route().current('admin.analytics.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Analytics' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19V5m0 14h16M8 16v-5m4 5V8m4 8v-7m4 7V4"/></svg>
                    </div>
                    <span class="font-bold whitespace-nowrap transition-opacity duration-300" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">
                        Analytics
                    </span>
                </Link>

                <!-- Notifications -->
                <Link 
                    :href="route('admin.notifications.index')" 
                    :aria-current="route().current('admin.notifications.index') ? 'page' : undefined"
                    class="flex items-center justify-between px-3 py-2 rounded-xl transition-colors group relative"
                    :class="route().current('admin.notifications.index') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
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

                <!-- Support Tickets -->
                <Link
                    :href="route('admin.support.index')"
                    :aria-current="route().current('admin.support.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-2 rounded-xl transition-colors group relative"
                    :class="route().current('admin.support.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Support Tickets' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <span class="font-bold whitespace-nowrap transition-opacity duration-300" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Support</span>
                </Link>

                <div class="px-3 pt-3 pb-1">
                    <span v-if="isSidebarOpen" class="text-[10px] font-semibold uppercase tracking-[0.14em] text-gray-400 dark:text-gray-500">System & operations</span>
                    <span v-else class="block border-t border-[var(--vibely-border)]" aria-hidden="true"></span>
                </div>

                <!-- Queue Operations -->
                <Link
                    :href="route('admin.operations.index')"
                    :aria-current="route().current('admin.operations.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-2 rounded-xl transition-colors group relative"
                    :class="route().current('admin.operations.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Operations' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.36-6.36-1.42 1.42M7.06 16.94l-1.42 1.42m12.72 0-1.42-1.42M7.06 7.06 5.64 5.64M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                    <span class="font-bold whitespace-nowrap transition-opacity duration-300" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Operations</span>
                </Link>

                <Link
                    :href="route('admin.queue.index')"
                    :aria-current="route().current('admin.queue.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-2 rounded-xl transition-colors group relative"
                    :class="route().current('admin.queue.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Queue' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h10"/></svg>
                    </div>
                    <span class="font-bold whitespace-nowrap transition-opacity duration-300" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Queue Operations</span>
                </Link>

                <!-- Brevo Email -->
                <Link
                    :href="route('admin.brevo.index')"
                    :aria-current="route().current('admin.brevo.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-2 rounded-xl transition-colors group relative"
                    :class="route().current('admin.brevo.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Brevo Email' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6.75A2.25 2.25 0 0 1 5.25 4.5h13.5A2.25 2.25 0 0 1 21 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 17.25V6.75Zm0 .75 9 6 9-6"/>
                        </svg>
                    </div>
                    <span class="font-bold whitespace-nowrap transition-opacity duration-300" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Brevo Email</span>
                </Link>

                <!-- System Settings -->
                <Link
                    :href="route('admin.settings.index')"
                    :aria-current="route().current('admin.settings.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-2 rounded-xl transition-colors group relative"
                    :class="route().current('admin.settings.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Settings' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15.5a3.5 3.5 0 100-7 3.5 3.5 0 000 7z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.4 15a1.7 1.7 0 00.34 1.88l.06.06-1.42 1.42-.06-.06A1.7 1.7 0 0016.44 18a1.7 1.7 0 00-1.02 1.56V20h-2v-.44A1.7 1.7 0 0012.4 18a1.7 1.7 0 00-1.88.34l-.06.06-1.42-1.42.06-.06A1.7 1.7 0 009.44 15a1.7 1.7 0 00-1.56-1.02H7.44v-2h.44A1.7 1.7 0 009.44 10.96a1.7 1.7 0 00-.34-1.88l-.06-.06 1.42-1.42.06.06A1.7 1.7 0 0012.4 7a1.7 1.7 0 001.02-1.56V5h2v.44A1.7 1.7 0 0016.44 7a1.7 1.7 0 001.88-.34l.06-.06 1.42 1.42-.06.06A1.7 1.7 0 0019.4 9.96a1.7 1.7 0 001.56 1.02h.44v2h-.44A1.7 1.7 0 0019.4 14z"/></svg>
                    </div>
                    <span class="font-bold whitespace-nowrap transition-opacity duration-300" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Settings</span>
                </Link>

                <Link
                    :href="route('admin.plans.index')"
                    :aria-current="route().current('admin.plans.*') ? 'page' : undefined"
                    class="flex items-center gap-4 px-3 py-2 rounded-xl transition-colors group relative"
                    :class="route().current('admin.plans.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white'"
                    :title="!isSidebarOpen ? 'Plans & Billing' : ''"
                >
                    <div class="flex items-center justify-center w-8 h-8 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2" stroke-width="2"/>
                            <path stroke-linecap="round" stroke-width="2" d="M3 10h18M7 15h3"/>
                        </svg>
                    </div>
                    <span class="font-bold whitespace-nowrap transition-opacity duration-300" :class="isSidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Plans &amp; Billing</span>
                </Link>

            </div>

            <div class="flex items-center gap-1 border-t border-[var(--vibely-border)] bg-[var(--vibely-surface)] p-2">
                <Link
                    :href="route('admin.profile.edit')"
                    :aria-current="route().current('admin.profile.*') ? 'page' : undefined"
                    class="flex min-w-0 flex-1 items-center rounded-xl py-3 transition-colors"
                    :class="[
                        isSidebarOpen ? 'gap-3 px-2' : 'justify-center',
                        route().current('admin.profile.*') ? 'bg-brand/10 text-brand' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-forest-border dark:hover:text-white',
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
                    <NotificationDropdown :admin="true" />

                    <!-- Settings Dropdown -->
                    <div class="relative">
                        <Dropdown align="right" width="48">
                            <template #trigger>
                                <button type="button" class="flex items-center gap-3 px-2 py-1.5 rounded-lg hover:bg-gray-50 dark:hover:bg-forest-border transition-colors focus:outline-none focus:ring-2 focus:ring-brand">
                                    <div class="w-8 h-8 rounded-full bg-brand/20 text-brand flex items-center justify-center font-bold text-sm uppercase">
                                        {{ $page.props.auth.user.name.charAt(0) }}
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
                                    <DropdownLink :href="route('admin.profile.edit')" class="dark:hover:bg-forest-border dark:text-gray-300 font-medium">
                                        Profile Settings
                                    </DropdownLink>
                                    <DropdownLink :href="route('user.dashboard')" class="dark:hover:bg-forest-border dark:text-gray-300 font-medium">
                                        User Dashboard
                                    </DropdownLink>
                                </div>
                            </template>
                        </Dropdown>
                    </div>
                </div>
            </header>

            <!-- Main Page Content -->
            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-[var(--vibely-bg)] p-4 sm:p-6 lg:p-8 relative">
                <slot />
            </main>
        </div>
    </div>
</template>

<style>
.admin-theme {
    color-scheme: light;
    --vibely-bg: #f4f7fb;
    --vibely-surface: #ffffff;
    --vibely-surface-alt: #eef3f9;
    --vibely-primary: #2563eb;
    --vibely-primary-hover: #1d4ed8;
    --vibely-text: #111827;
    --vibely-text-muted: #64748b;
    --vibely-border: #dce4ef;
}

html.dark .admin-theme {
    color-scheme: dark;
    --vibely-bg: #080b12;
    --vibely-surface: #0f1724;
    --vibely-surface-alt: #151f2e;
    --vibely-primary: #3b82f6;
    --vibely-primary-hover: #60a5fa;
    --vibely-text: #f1f5f9;
    --vibely-text-muted: #94a3b8;
    --vibely-border: #253248;
}

.admin-theme .text-brand {
    color: var(--vibely-primary) !important;
}

.admin-theme .hover\:text-brand-hover:hover,
.admin-theme .dark\:hover\:text-brand:hover {
    color: var(--vibely-primary-hover) !important;
}

.admin-theme [class~="bg-brand/10"] {
    background-color: color-mix(in srgb, var(--vibely-primary) 10%, transparent);
}

.admin-theme [class~="bg-brand/20"] {
    background-color: color-mix(in srgb, var(--vibely-primary) 20%, transparent);
}

.admin-theme [class~="border-brand"] {
    border-color: var(--vibely-primary);
}

.admin-theme [class~="border-l-brand"] {
    border-left-color: var(--vibely-primary);
}

.admin-theme [class~="focus:ring-brand"]:focus {
    --tw-ring-color: var(--vibely-primary);
}

html.dark .admin-theme [class~="dark:bg-forest-card"] {
    background-color: var(--vibely-surface);
}

html.dark .admin-theme [class~="dark:border-forest-border"] {
    border-color: var(--vibely-border);
}

html.dark .admin-theme [class~="dark:hover:bg-forest-border"]:hover {
    background-color: var(--vibely-surface-alt);
}

.admin-theme ::selection {
    background: rgb(37 99 235 / 20%);
}

/* Base dark mode styles */
html.dark {
    color-scheme: dark;
}
/* Strip default h2 styles applied to slots so we can override them cleanly */
html.dark h2.font-semibold.text-gray-800 {
    color: white !important;
}
</style>

