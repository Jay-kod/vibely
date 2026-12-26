<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import dayjs from 'dayjs';

const props = defineProps({
    stats: Object,
    apiStatuses: Array,
    recentUsers: Array,
    systemHealth: Object,
});

const isRefreshingHealth = ref(false);
const healthChecks = computed(() => Object.entries(props.systemHealth?.checks ?? {})
    .map(([key, check]) => ({ key, ...check })));

const healthStatusClasses = (status) => ({
    healthy: 'bg-emerald-100 text-emerald-700',
    degraded: 'bg-amber-100 text-amber-700',
    unavailable: 'bg-red-100 text-red-700',
}[status] ?? 'bg-gray-100 text-gray-700');

const refreshHealth = () => {
    isRefreshingHealth.value = true;
    router.reload({
        only: ['systemHealth'],
        onFinish: () => {
            isRefreshingHealth.value = false;
        },
    });
};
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
                <div class="grid grid-cols-1 md:grid-cols-3 xl:grid-cols-7 gap-4">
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
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-center border-l-4 border-l-brand">
                        <span class="text-gray-500 text-sm font-medium">AI Requests Today</span>
                        <span class="text-3xl font-black text-gray-900">{{ stats.aiRequestsToday }}</span>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-center border-l-4 border-l-amber-500">
                        <span class="text-gray-500 text-sm font-medium">AI Fallbacks Today</span>
                        <span class="text-3xl font-black text-gray-900">{{ stats.aiFallbacksToday }}</span>
                    </div>
                </div>

                <section class="bg-white rounded-2xl shadow-sm border border-gray-100">
                    <div class="p-6 border-b border-gray-100 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">System health</h3>
                            <p class="mt-1 text-sm text-gray-500">
                                Infrastructure checks and worker heartbeats. Checked {{ dayjs(systemHealth.checkedAt).format('MMM D, h:mm:ss A') }}.
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span
                                class="px-3 py-1 text-xs font-bold rounded-full uppercase"
                                :class="healthStatusClasses(systemHealth.status)"
                            >
                                {{ systemHealth.status }}
                            </span>
                            <button
                                type="button"
                                class="px-4 py-2 rounded-lg border border-gray-200 text-sm font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                                :disabled="isRefreshingHealth"
                                @click="refreshHealth"
                            >
                                {{ isRefreshingHealth ? 'Checking...' : 'Refresh checks' }}
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3 p-4">
                        <article
                            v-for="check in healthChecks"
                            :key="check.key"
                            class="rounded-xl border border-gray-100 p-4"
                        >
                            <div class="flex items-center justify-between gap-3">
                                <h4 class="font-bold text-gray-900">{{ check.label }}</h4>
                                <span
                                    class="px-2 py-1 text-[10px] font-bold rounded-full uppercase"
                                    :class="healthStatusClasses(check.status)"
                                >
                                    {{ check.status }}
                                </span>
                            </div>
                            <p class="mt-2 text-sm text-gray-500">{{ check.message }}</p>
                            <div v-if="check.metrics" class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500">
                                <span v-if="check.metrics.driver">Driver: {{ check.metrics.driver }}</span>
                                <span v-if="check.metrics.pendingDefault !== undefined">
                                    Default pending: {{ check.metrics.pendingDefault }}
                                </span>
                                <span v-if="check.metrics.pendingStems !== undefined">
                                    Stems pending: {{ check.metrics.pendingStems }}
                                </span>
                                <span v-if="check.metrics.failedJobs !== undefined">
                                    Failed jobs: {{ check.metrics.failedJobs }}
                                </span>
                            </div>
                            <p v-if="check.lastSeen" class="mt-3 text-xs text-gray-400">
                                Last heartbeat: {{ dayjs(check.lastSeen).format('MMM D, h:mm:ss A') }}
                            </p>
                        </article>
                    </div>
                </section>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    
                    <!-- API Service Health -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100">
                        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">API Health</h3>
                                <p class="mt-1 text-xs text-gray-500">Status reflects the latest connection test.</p>
                            </div>
                            <Link :href="route('admin.api-keys.index')" class="text-brand text-sm font-medium hover:text-brand-hover">API connections →</Link>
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
                                                    'bg-green-100 text-green-700': ['active', 'connected'].includes(api.status),
                                                    'bg-amber-100 text-amber-700': ['error', 'rate_limited'].includes(api.status),
                                                    'bg-red-100 text-red-700': api.status === 'invalid',
                                                    'bg-gray-100 text-gray-700': ['inactive', 'untested'].includes(api.status)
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

