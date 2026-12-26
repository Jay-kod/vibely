<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import axios from 'axios';
import { notifyAction } from '@/Composables/useActionAlerts';

const props = defineProps({
    notifications: Object,
});

const markAsRead = async (id) => {
    try {
        await axios.post(route('admin.notifications.mark-single-read', id));
        notifyAction('Notification marked as read.');
        router.reload({ only: ['notifications', 'auth'] });
    } catch (error) {
        notifyAction(error.response?.data?.message || 'Could not mark the notification as read.', 'error');
    }
};

const markAllAsRead = async () => {
    try {
        await axios.post(route('admin.notifications.mark-read'));
        notifyAction('All notifications marked as read.');
        router.reload({ only: ['notifications', 'auth'] });
    } catch (error) {
        notifyAction(error.response?.data?.message || 'Could not mark notifications as read.', 'error');
    }
};
</script>

<template>
    <Head title="Admin Notifications" />

    <AdminLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-bold text-xl text-gray-800 dark:text-gray-200 leading-tight">Admin Notifications</h2>
                <button @click="markAllAsRead" class="text-sm text-brand hover:text-brand-hover font-medium">Mark all as read</button>
            </div>
        </template>

        <div class="pb-8">
            <div class="max-w-4xl mx-auto">
                <div class="vibely-panel overflow-hidden">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        
                        <div v-if="notifications.data.length === 0" class="text-center py-8 text-gray-500 dark:text-gray-400">
                            No notifications found.
                        </div>

                        <div v-else class="space-y-4">
                            <div v-for="notification in notifications.data" :key="notification.id" 
                                 class="p-4 rounded-lg border transition-colors flex items-start gap-4"
                                 :class="[notification.read_at ? 'border-gray-100 dark:border-forest-border bg-gray-50 dark:bg-forest-card/50 opacity-75' : 'border-brand/30 bg-brand/5 dark:bg-brand/10 shadow-sm']">
                                
                                <div class="flex-shrink-0 mt-1">
                                    <div v-if="notification.data.type === 'success'" class="w-3 h-3 rounded-full bg-brand"></div>
                                    <div v-else-if="notification.data.type === 'info'" class="w-3 h-3 rounded-full bg-blue-500"></div>
                                    <div v-else-if="notification.data.type === 'warning'" class="w-3 h-3 rounded-full bg-yellow-500"></div>
                                    <div v-else class="w-3 h-3 rounded-full bg-gray-400"></div>
                                </div>

                                <div class="flex-grow">
                                    <h4 class="font-bold text-lg text-gray-900 dark:text-white">{{ notification.data.title }}</h4>
                                    <p class="text-gray-600 dark:text-gray-300 mt-1">{{ notification.data.message }}</p>
                                    
                                    <div class="mt-3 flex items-center gap-4">
                                        <a v-if="notification.data.link" :href="notification.data.link" class="text-sm font-medium text-brand hover:underline">View Details</a>
                                        <button v-if="!notification.read_at" @click="markAsRead(notification.id)" class="text-sm font-medium text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">Mark as read</button>
                                    </div>
                                </div>
                                
                                <div class="flex-shrink-0 text-xs text-gray-400">
                                    {{ new Date(notification.created_at).toLocaleDateString() }}
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
