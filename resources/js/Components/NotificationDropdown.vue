<script setup>
import { computed } from 'vue';
import { usePage, Link, router } from '@inertiajs/vue3';
import Dropdown from '@/Components/Dropdown.vue';

const page = usePage();
const notifications = computed(() => page.props.auth.notifications || []);
const count = computed(() => page.props.auth.unread_notifications_count || 0);

const props = defineProps({
    admin: {
        type: Boolean,
        default: false
    }
});

const markAllAsRead = () => {
    const endpoint = props.admin ? route('admin.notifications.mark-read') : route('user.notifications.mark-read');
    axios.post(endpoint).then(() => {
        router.reload({ only: ['auth'] });
    });
};
</script>

<template>
    <div class="relative">
        <Dropdown align="right" width="80">
            <template #trigger>
                <button type="button" class="relative p-2 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-none transition-colors rounded-full hover:bg-gray-100 dark:hover:bg-forest-border">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                    </svg>
                    <!-- Notification Badge -->
                    <span v-if="count > 0" class="absolute top-0 right-0 w-4 h-4 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center border-2 border-white dark:border-forest-dark">
                        {{ count > 9 ? '9+' : count }}
                    </span>
                </button>
            </template>

            <template #content>
                <div class="dark:bg-forest-card border border-gray-100 dark:border-forest-border rounded-md shadow-lg overflow-hidden py-1 w-80">
                    <div class="px-4 py-3 border-b border-gray-100 dark:border-forest-border flex justify-between items-center bg-gray-50 dark:bg-forest-card/50">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">Notifications</h3>
                        <button v-if="count > 0" @click="markAllAsRead" class="text-xs text-brand hover:text-brand-hover font-medium">
                            Mark all read
                        </button>
                    </div>

                    <div class="max-h-96 overflow-y-auto">
                        <div v-if="notifications.length === 0" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                            You're all caught up!
                        </div>
                        
                        <div v-else>
                            <a v-for="notification in notifications" :key="notification.id" :href="notification.data.link" class="block px-4 py-3 hover:bg-gray-50 dark:hover:bg-forest-border border-b border-gray-100 dark:border-forest-border/50 last:border-0 transition-colors">
                                <div class="flex items-start gap-3">
                                    <div class="flex-shrink-0 mt-0.5">
                                        <div v-if="notification.data.type === 'success'" class="w-2 h-2 mt-1.5 rounded-full bg-brand"></div>
                                        <div v-else-if="notification.data.type === 'info'" class="w-2 h-2 mt-1.5 rounded-full bg-blue-500"></div>
                                        <div v-else-if="notification.data.type === 'warning'" class="w-2 h-2 mt-1.5 rounded-full bg-yellow-500"></div>
                                        <div v-else class="w-2 h-2 mt-1.5 rounded-full bg-gray-400"></div>
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-gray-900 dark:text-white">{{ notification.data.title }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ notification.data.message }}</p>
                                    </div>
                                </div>
                            </a>
                        </div>

                        <div class="p-2 border-t border-gray-100 dark:border-forest-border bg-gray-50 dark:bg-forest-card/50 text-center">
                            <Link :href="admin ? route('admin.notifications.index') : route('user.notifications.index')" class="text-xs font-bold text-brand hover:text-brand-hover">
                                View all notifications
                            </Link>
                        </div>
                    </div>
                </div>
            </template>
        </Dropdown>
    </div>
</template>
