<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { ref, watch } from 'vue';
import debounce from 'lodash/debounce';

const props = defineProps({
    users: Object,
    filters: Object,
});

const search = ref(props.filters.search || '');

const accessSourceLabel = (user) => {
    if (user.entitlement_source === 'both') return 'Paid + Manual';
    if (user.entitlement_source === 'manual') return 'Manual Grant';
    if (user.subscription_status === 'revoked') return 'Paid · Revoked';
    if (user.subscription_in_grace) return 'Paid · Grace';
    if (user.subscription_canceling && user.plan === 'premium') return 'Paid · Canceling';
    if (user.entitlement_source === 'subscription') return 'Paid · Active';
    if (user.subscription_status === 'expired') return 'Paid · Expired';
    return 'Free';
};

watch(search, debounce(function (value) {
    router.get(route('admin.users.index'), { search: value }, {
        preserveState: true,
        replace: true,
    });
}, 300));
</script>

<template>
    <Head title="Manage Users" />

    <AdminLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">User Management</h2>
        </template>

        <div class="pb-8">
            <div class="max-w-7xl mx-auto space-y-6">
                
                <div class="vibely-panel p-6">
                    <div class="flex justify-between items-center mb-6">
                        <input 
                            v-model="search"
                            type="text" 
                            placeholder="Search users by name or email..." 
                            class="w-full md:w-1/3 border-gray-300 focus:border-brand focus:ring-brand rounded-xl"
                        >
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider border-y border-gray-200">
                                    <th class="p-4 font-semibold">Name</th>
                                    <th class="p-4 font-semibold">Email</th>
                                    <th class="p-4 font-semibold">Email verification</th>
                                    <th class="p-4 font-semibold">Plan</th>
                                    <th class="p-4 font-semibold">Access Source</th>
                                    <th class="p-4 font-semibold">Status</th>
                                    <th class="p-4 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="user in users.data" :key="user.id" class="hover:bg-gray-50">
                                    <td class="p-4 font-medium text-gray-900">{{ user.name }}</td>
                                    <td class="p-4 text-gray-500">{{ user.email }}</td>
                                    <td class="p-4">
                                        <span
                                            class="rounded-full px-2 py-1 text-xs font-bold"
                                            :class="user.email_verified ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-800'"
                                        >
                                            {{ user.email_verified ? 'Verified' : 'Unverified' }}
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <span class="text-xs font-bold px-2 py-1 rounded-full uppercase" :class="user.plan === 'premium' ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-800'">
                                            {{ user.plan }}
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <span
                                            class="text-xs font-semibold px-2 py-1 rounded-full"
                                            :class="user.subscription_status === 'revoked' ? 'bg-red-100 text-red-700' : (user.subscription_in_grace ? 'bg-amber-100 text-amber-800' : (user.entitlement_source === 'manual' ? 'bg-indigo-100 text-indigo-800' : (user.entitlement_source === 'subscription' || user.entitlement_source === 'both' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600')))"
                                        >
                                            {{ accessSourceLabel(user) }}
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <span v-if="user.is_suspended" class="text-xs font-bold text-red-600 bg-red-50 px-2 py-1 rounded-full">Suspended</span>
                                        <span v-else class="text-xs font-bold text-green-600 bg-green-50 px-2 py-1 rounded-full">Active</span>
                                    </td>
                                    <td class="p-4 text-right">
                                        <Link :href="route('admin.users.show', user.id)" class="text-brand hover:text-brand-hover text-sm font-bold bg-brand/10 px-3 py-1.5 rounded-lg transition-colors">
                                            View
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <div v-if="users.data.length === 0" class="p-8 text-center text-gray-500">
                            No users found matching "{{ search }}".
                        </div>
                    </div>

                    <div class="mt-6 flex justify-between items-center text-sm text-gray-500">
                        <div>
                            Showing {{ users.from || 0 }} to {{ users.to || 0 }} of {{ users.total }} results
                        </div>
                        <div class="flex gap-2">
                            <Link 
                                v-for="(link, idx) in users.links" 
                                :key="idx" 
                                :href="link.url || '#'" 
                                v-html="link.label"
                                class="px-3 py-1 rounded-md border"
                                :class="[
                                    link.active ? 'bg-brand text-white border-brand' : 'bg-white text-gray-700 hover:bg-gray-50 border-gray-200',
                                    !link.url ? 'opacity-50 cursor-not-allowed' : ''
                                ]"
                            />
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </AdminLayout>
</template>

