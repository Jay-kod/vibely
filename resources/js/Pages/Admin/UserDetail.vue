<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import dayjs from 'dayjs';

const props = defineProps({
    user: Object,
    cardCount: Number,
});

const toggleSuspension = () => {
    const action = props.user.is_suspended ? 'unsuspend' : 'suspend';
    if (!confirm(`Are you sure you want to ${action} this user?`)) return;
    
    router.put(route(`admin.users.${action}`, props.user.id), {}, { preserveScroll: true });
};

const resetPassword = () => {
    if (!confirm('Are you sure you want to generate a temporary password for this user?')) return;
    
    router.put(route('admin.users.reset-password', props.user.id), {}, { preserveScroll: true });
};

const deleteUser = () => {
    if (!confirm('WARNING: This will permanently delete this user and all their cards. Are you sure?')) return;
    
    router.delete(route('admin.users.destroy', props.user.id));
};
</script>

<template>
    <Head :title="`${user.name} - User Profile`" />

    <AdminLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    <Link :href="route('admin.users.index')" class="text-brand hover:underline">Users</Link>
                    <span class="text-gray-400 mx-2">/</span>
                    {{ user.name }}
                </h2>
                
                <span v-if="user.is_suspended" class="bg-red-100 text-red-800 text-sm font-bold px-3 py-1 rounded-full uppercase tracking-wide border border-red-200">
                    Suspended
                </span>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <div v-if="$page.props.flash?.success" class="bg-green-50 border border-green-200 text-green-700 p-4 rounded-xl font-medium">
                    ✅ {{ $page.props.flash.success }}
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    
                    <!-- Left: Profile Info -->
                    <div class="md:col-span-1 space-y-6">
                        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                            <div class="w-20 h-20 bg-brand/10 text-brand rounded-full flex items-center justify-center text-3xl font-black mb-4 mx-auto border-4 border-white shadow-sm">
                                {{ user.name.charAt(0).toUpperCase() }}
                            </div>
                            <h3 class="text-xl font-bold text-center text-gray-900">{{ user.name }}</h3>
                            <p class="text-sm text-center text-gray-500 mb-6">{{ user.email }}</p>

                            <div class="space-y-3">
                                <div class="flex justify-between border-b border-gray-50 pb-2">
                                    <span class="text-sm text-gray-500">Plan</span>
                                    <span class="text-sm font-bold capitalize">{{ user.plan }}</span>
                                </div>
                                <div class="flex justify-between border-b border-gray-50 pb-2">
                                    <span class="text-sm text-gray-500">Joined</span>
                                    <span class="text-sm font-medium">{{ dayjs(user.created_at).format('MMM D, YYYY') }}</span>
                                </div>
                                <div class="flex justify-between pb-2">
                                    <span class="text-sm text-gray-500">Total Cards</span>
                                    <span class="text-sm font-bold">{{ cardCount }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                            <h4 class="text-sm font-bold text-gray-900 uppercase tracking-wide mb-4">Admin Actions</h4>
                            
                            <div class="space-y-3">
                                <button @click="resetPassword" class="w-full text-left px-4 py-3 rounded-xl border border-gray-200 hover:bg-gray-50 transition-colors">
                                    <div class="font-bold text-gray-900">Reset Password</div>
                                    <div class="text-xs text-gray-500">Generates a temporary password</div>
                                </button>
                                
                                <button @click="toggleSuspension" class="w-full text-left px-4 py-3 rounded-xl border" :class="user.is_suspended ? 'border-green-200 hover:bg-green-50' : 'border-amber-200 hover:bg-amber-50'">
                                    <div class="font-bold" :class="user.is_suspended ? 'text-green-700' : 'text-amber-700'">
                                        {{ user.is_suspended ? 'Unsuspend Account' : 'Suspend Account' }}
                                    </div>
                                    <div class="text-xs" :class="user.is_suspended ? 'text-green-600/70' : 'text-amber-600/70'">
                                        {{ user.is_suspended ? 'Restore access to the platform' : 'Temporarily disable login access' }}
                                    </div>
                                </button>
                                
                                <button @click="deleteUser" class="w-full text-left px-4 py-3 rounded-xl border border-red-200 hover:bg-red-50 transition-colors">
                                    <div class="font-bold text-red-700">Delete Account</div>
                                    <div class="text-xs text-red-600/70">Permanently erase user and data</div>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Right: User Data -->
                    <div class="md:col-span-2 space-y-6">
                        
                        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                            <h3 class="text-lg font-bold text-gray-900 mb-4">Recent Cards</h3>
                            <div v-if="user.cards.length > 0" class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                <div v-for="card in user.cards.slice(0,8)" :key="card.id" class="rounded-xl overflow-hidden border border-gray-200 aspect-[9/16] relative">
                                    <img v-if="card.album_art_url" :src="card.album_art_url" class="absolute inset-0 w-full h-full object-cover" />
                                    <div class="absolute inset-x-0 bottom-0 bg-black/70 p-2 text-white">
                                        <div class="text-xs font-bold truncate">{{ card.song_title }}</div>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="text-gray-500 py-8 text-center border-2 border-dashed border-gray-100 rounded-xl">
                                This user hasn't created any cards yet.
                            </div>
                        </div>

                    </div>

                </div>

            </div>
        </div>
    </AdminLayout>
</template>

