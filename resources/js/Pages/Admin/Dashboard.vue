<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import dayjs from 'dayjs';

const props = defineProps({
    stats: Object,
    apiStatuses: Array,
    recentUsers: Array,
});
</script>

<template>
    <Head title="Admin Dashboard" />

    <AdminLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">System Overview</h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
                
                <!-- Quick Stats Grid -->
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-center">
                        <span class="text-gray-500 text-sm font-medium">Total Users</span>
                        <span class="text-3xl font-black text-gray-900">{{ stats.totalUsers }}</span>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-center border-l-4 border-l-brand">
                        <span class="text-gray-500 text-sm font-medium">Cards Today</span>
                        <span class="text-3xl font-black text-gray-900">{{ stats.cardsToday }}</span>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-center">
                        <span class="text-gray-500 text-sm font-medium">Total Cards</span>
                        <span class="text-3xl font-black text-gray-900">{{ stats.totalCards }}</span>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-center">
                        <span class="text-gray-500 text-sm font-medium">Searches Today</span>
                        <span class="text-3xl font-black text-gray-900">{{ stats.searchesToday }}</span>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-center border-l-4 border-l-amber-500">
                        <span class="text-gray-500 text-sm font-medium">Open Tickets</span>
                        <span class="text-3xl font-black text-gray-900">{{ stats.openTickets }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    
                    <!-- API Service Health -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100">
                        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                            <h3 class="text-lg font-bold text-gray-900">API Health</h3>
                            <Link :href="route('admin.api-keys.index')" class="text-brand text-sm font-medium hover:text-brand-hover">Manage Keys →</Link>
                        </div>
                        <div class="p-0">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider">
                                        <th class="p-4 font-semibold">Service</th>
                                        <th class="p-4 font-semibold">Status</th>
                                        <th class="p-4 font-semibold text-right">Calls Today</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="api in apiStatuses" :key="api.service" class="border-b border-gray-50 last:border-0 hover:bg-gray-50/50">
                                        <td class="p-4 font-medium text-gray-900 capitalize">{{ api.service }}</td>
                                        <td class="p-4">
                                            <span 
                                                class="px-2 py-1 text-xs font-bold rounded-full uppercase"
                                                :class="{
                                                    'bg-green-100 text-green-700': api.status === 'active',
                                                    'bg-amber-100 text-amber-700': api.status === 'error',
                                                    'bg-red-100 text-red-700': api.status === 'invalid',
                                                    'bg-gray-100 text-gray-700': api.status === 'inactive'
                                                }"
                                            >
                                                {{ api.status }}
                                            </span>
                                        </td>
                                        <td class="p-4 text-right text-gray-500 font-mono">{{ api.daily_calls }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Recent Signups -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100">
                        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                            <h3 class="text-lg font-bold text-gray-900">Recent Signups</h3>
                            <Link :href="route('admin.users.index')" class="text-brand text-sm font-medium hover:text-brand-hover">View All →</Link>
                        </div>
                        <div class="p-0">
                            <ul class="divide-y divide-gray-100">
                                <li v-for="user in recentUsers" :key="user.id" class="p-4 flex justify-between items-center hover:bg-gray-50">
                                    <div>
                                        <p class="font-bold text-gray-900">{{ user.name }}</p>
                                        <p class="text-sm text-gray-500">{{ user.email }}</p>
                                    </div>
                                    <div class="text-right text-xs text-gray-400 font-medium">
                                        {{ dayjs(user.created_at).format('MMM D, YYYY') }}
                                    </div>
                                </li>
                            </ul>
                            <div v-if="recentUsers.length === 0" class="p-8 text-center text-gray-500">
                                No recent signups.
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </AdminLayout>
</template>

