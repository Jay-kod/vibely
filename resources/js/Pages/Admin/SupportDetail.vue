<script setup>
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import dayjs from 'dayjs';

const props = defineProps({
    ticket: Object,
});

const form = useForm({
    admin_reply: props.ticket.admin_reply || '',
});

const submitReply = () => {
    form.put(route('admin.support.reply', props.ticket.id));
};

const updateStatus = (status) => {
    router.put(route('admin.support.status', props.ticket.id), { status }, { preserveScroll: true });
};
</script>

<template>
    <Head :title="`Ticket #${ticket.id}`" />

    <AdminLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    <Link :href="route('admin.support.index')" class="text-brand hover:underline">Tickets</Link>
                    <span class="text-gray-400 mx-2">/</span>
                    #{{ ticket.id }}
                </h2>
                
                <div class="flex gap-2">
                    <button v-if="ticket.status !== 'open'" @click="updateStatus('open')" class="px-3 py-1 text-xs font-bold rounded-lg border border-green-200 text-green-700 hover:bg-green-50">Mark Open</button>
                    <button v-if="ticket.status !== 'in_progress'" @click="updateStatus('in_progress')" class="px-3 py-1 text-xs font-bold rounded-lg border border-amber-200 text-amber-700 hover:bg-amber-50">Mark In Progress</button>
                    <button v-if="ticket.status !== 'resolved'" @click="updateStatus('resolved')" class="px-3 py-1 text-xs font-bold rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50">Mark Resolved</button>
                    <button v-if="ticket.status !== 'closed'" @click="updateStatus('closed')" class="px-3 py-1 text-xs font-bold rounded-lg border border-red-200 text-red-700 hover:bg-red-50">Mark Closed</button>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <div v-if="$page.props.flash?.success" class="bg-green-50 border border-green-200 text-green-700 p-4 rounded-xl font-medium">
                    ✅ {{ $page.props.flash.success }}
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-6 border-b border-gray-100 bg-gray-50 flex justify-between items-start">
                        <div>
                            <h3 class="text-xl font-black text-gray-900 mb-1">{{ ticket.subject }}</h3>
                            <div class="text-sm text-gray-500">
                                From: <span class="font-bold text-gray-700">{{ ticket.name }}</span> ({{ ticket.email }})
                                <span v-if="ticket.user" class="ml-2 text-xs bg-brand/10 text-brand-hover px-2 py-0.5 rounded-full font-bold">Registered User</span>
                            </div>
                        </div>
                        <span class="text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wide" :class="{
                            'bg-green-100 text-green-800': ticket.status === 'open',
                            'bg-amber-100 text-amber-800': ticket.status === 'in_progress',
                            'bg-gray-100 text-gray-800': ticket.status === 'resolved',
                            'bg-red-100 text-red-800': ticket.status === 'closed'
                        }">
                            {{ ticket.status.replace('_', ' ') }}
                        </span>
                    </div>

                    <div class="p-6 text-gray-800 whitespace-pre-wrap leading-relaxed">
                        {{ ticket.message }}
                    </div>
                    
                    <div class="px-6 pb-6 text-xs text-gray-400">
                        Received on {{ dayjs(ticket.created_at).format('MMMM D, YYYY h:mm A') }}
                    </div>
                </div>

                <!-- Reply Area -->
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Admin Reply</h3>
                    
                    <form @submit.prevent="submitReply">
                        <textarea 
                            v-model="form.admin_reply" 
                            rows="6" 
                            class="w-full border-gray-300 focus:border-brand focus:ring-brand rounded-xl mb-4"
                            placeholder="Type your response here..."
                        ></textarea>
                        
                        <div class="flex justify-between items-center">
                            <div class="text-sm text-gray-500">
                                <span v-if="ticket.replied_by">Last replied by {{ ticket.replied_by.name }}</span>
                            </div>
                            <button 
                                type="submit" 
                                :disabled="form.processing"
                                class="bg-brand hover:bg-brand-hover text-white font-bold py-2 px-6 rounded-xl transition-colors disabled:opacity-50"
                            >
                                {{ form.processing ? 'Sending...' : 'Send Reply' }}
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </AdminLayout>
</template>

