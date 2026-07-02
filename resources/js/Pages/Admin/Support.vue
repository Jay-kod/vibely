<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { ref, watch } from 'vue';
import dayjs from 'dayjs';

const props = defineProps({
    tickets: Object,
    filters: Object,
});

const statusFilter = ref(props.filters.status || '');

watch(statusFilter, (value) => {
    router.get(route('admin.support.index'), { status: value }, {
        preserveState: true,
        replace: true,
    });
});
</script>

<template>
    <Head title="Support Tickets" />

    <AdminLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Support Tickets</h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                    <div class="flex justify-between items-center mb-6">
                        <select 
                            v-model="statusFilter"
                            class="w-full md:w-1/4 border-gray-300 focus:border-brand focus:ring-brand rounded-xl"
                        >
                            <option value="">All Statuses</option>
                            <option value="open">Open</option>
                            <option value="in_progress">In Progress</option>
                            <option value="resolved">Resolved</option>
                            <option value="closed">Closed</option>
                        </select>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider border-y border-gray-200">
                                    <th class="p-4 font-semibold">User</th>
                                    <th class="p-4 font-semibold">Subject</th>
                                    <th class="p-4 font-semibold">Status</th>
                                    <th class="p-4 font-semibold">Created</th>
                                    <th class="p-4 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="ticket in tickets.data" :key="ticket.id" class="hover:bg-gray-50 cursor-pointer" @click="router.visit(route('admin.support.show', ticket.id))">
                                    <td class="p-4">
                                        <div class="font-medium text-gray-900">{{ ticket.user ? ticket.user.name : ticket.name }}</div>
                                        <div class="text-xs text-gray-500">{{ ticket.email }}</div>
                                    </td>
                                    <td class="p-4">
                                        <div class="font-medium text-gray-900 line-clamp-1">{{ ticket.subject }}</div>
                                        <div class="text-xs text-gray-500 line-clamp-1">{{ ticket.message }}</div>
                                    </td>
                                    <td class="p-4">
                                        <span class="text-xs font-bold px-2 py-1 rounded-full uppercase" :class="{
                                            'bg-green-100 text-green-800': ticket.status === 'open',
                                            'bg-amber-100 text-amber-800': ticket.status === 'in_progress',
                                            'bg-gray-100 text-gray-800': ticket.status === 'resolved',
                                            'bg-red-100 text-red-800': ticket.status === 'closed'
                                        }">
                                            {{ ticket.status.replace('_', ' ') }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-gray-500 text-sm">
                                        {{ dayjs(ticket.created_at).format('MMM D, YYYY') }}
                                    </td>
                                    <td class="p-4 text-right">
                                        <Link :href="route('admin.support.show', ticket.id)" class="text-brand hover:text-brand-hover text-sm font-bold transition-colors">
                                            View →
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <div v-if="tickets.data.length === 0" class="p-8 text-center text-gray-500">
                            No tickets found.
                        </div>
                    </div>

                    <div class="mt-6 flex justify-between items-center text-sm text-gray-500">
                        <div>
                            Showing {{ tickets.from || 0 }} to {{ tickets.to || 0 }} of {{ tickets.total }} results
                        </div>
                        <div class="flex gap-2">
                            <Link 
                                v-for="(link, idx) in tickets.links" 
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

