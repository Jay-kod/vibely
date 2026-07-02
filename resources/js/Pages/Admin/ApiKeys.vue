<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    apiKeys: Array,
});

const testingKeyId = ref(null);
const testResult = ref({ id: null, status: null, message: null });

const form = useForm({
    service: '',
    client_id: '',
    client_secret: '',
    api_key: '',
});

const editingKey = ref(null);

const serviceMeta = {
    spotify: {
        icon: '🎧',
        color: 'text-green-500',
        description: 'Music search, metadata, and audio features.',
        docsUrl: 'https://developer.spotify.com/dashboard',
        docsLabel: 'Spotify Developer Dashboard',
    },
    lastfm: {
        icon: '📻',
        color: 'text-red-500',
        description: 'Listener counts, scrobbles, and music stats.',
        docsUrl: 'https://www.last.fm/api/account/create',
        docsLabel: 'Last.fm API Account',
    },
    itunes: {
        icon: '🍎',
        color: 'text-gray-900 dark:text-white',
        description: 'Music catalog and high-quality artwork search.',
        docsUrl: 'https://affiliate.itunes.apple.com/resources/documentation/itunes-store-web-service-search-api/',
        docsLabel: 'iTunes Search API Docs',
    },
    deezer: {
        icon: '🎵',
        color: 'text-pink-500',
        description: 'Track metadata including precise BPM (Beats Per Minute).',
        docsUrl: 'https://developers.deezer.com/api',
        docsLabel: 'Deezer API Documentation',
    },
    musicbrainz: {
        icon: '🧠',
        color: 'text-orange-500',
        description: 'Open source encyclopedia for deep metadata and genres.',
        docsUrl: 'https://musicbrainz.org/doc/MusicBrainz_API',
        docsLabel: 'MusicBrainz API Guide',
    },
    lrclib: {
        icon: '🎶',
        color: 'text-cyan-500',
        description: 'Free open-source synced and plain lyrics database.',
        docsUrl: 'https://lrclib.net/docs',
        docsLabel: 'LRCLIB Documentation',
    },
    openai: {
        icon: '🧿',
        color: 'text-emerald-500',
        description: 'AI-powered BPM/key estimation and caption generation.',
        docsUrl: 'https://platform.openai.com/api-keys',
        docsLabel: 'OpenAI API Keys',
    },
};

const editKey = (key) => {
    editingKey.value = key.id;
    form.service = key.service;
    form.client_id = key.has_client_id ? '********' : '';
    form.client_secret = key.has_client_secret ? '********' : '';
    form.api_key = key.has_api_key ? '********' : '';
};

const cancelEdit = () => {
    editingKey.value = null;
    form.reset();
};

const saveKey = (id) => {
    // Prevent sending dummy asterisks if they weren't changed
    const payload = { ...form };
    if (payload.client_id === '********') delete payload.client_id;
    if (payload.client_secret === '********') delete payload.client_secret;
    if (payload.api_key === '********') delete payload.api_key;

    form.transform((data) => payload).put(route('admin.api-keys.update', id), {
        preserveScroll: true,
        onSuccess: () => {
            editingKey.value = null;
            form.reset();
        },
    });
};

const testKey = async (id) => {
    testingKeyId.value = id;
    testResult.value = { id: null, status: null, message: null };
    
    try {
        const response = await axios.post(route('admin.api-keys.test', id));
        testResult.value = {
            id: id,
            status: response.data.status,
            message: response.data.message
        };
    } catch (e) {
        testResult.value = {
            id: id,
            status: 'error',
            message: 'An unexpected error occurred during the test.'
        };
    } finally {
        testingKeyId.value = null;
    }
};
</script>

<template>
    <Head title="API Keys" />

    <AdminLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">API Key Manager</h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <div v-if="$page.props.flash?.success" class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 p-4 rounded-xl font-medium">
                    ✅ {{ $page.props.flash.success }}
                </div>

                <div v-for="key in apiKeys" :key="key.id" class="bg-white dark:bg-forest-card p-6 rounded-2xl shadow-sm border border-gray-100 dark:border-forest-border flex flex-col md:flex-row gap-6 items-start">
                    
                    <!-- Left: Service Info -->
                    <div class="w-full md:w-1/4">
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white capitalize flex items-center gap-2">
                            <span class="text-2xl">{{ serviceMeta[key.service]?.icon || '🔑' }}</span>
                            {{ key.service }}
                            <span 
                                class="w-2.5 h-2.5 rounded-full"
                                :class="{
                                    'bg-green-500': key.status === 'connected',
                                    'bg-red-500': key.status === 'error',
                                    'bg-gray-300 dark:bg-gray-600': key.status === 'untested'
                                }"
                            ></span>
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ serviceMeta[key.service]?.description }}</p>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1 mb-3">Daily Calls: {{ key.daily_calls }}</p>

                        <!-- Get API Key link -->
                        <a 
                            :href="serviceMeta[key.service]?.docsUrl" 
                            target="_blank" 
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-brand hover:text-brand-hover mb-3 transition-colors"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                            {{ serviceMeta[key.service]?.docsLabel || 'Get API Key' }}
                        </a>

                        <br>

                        <button 
                            @click="testKey(key.id)"
                            :disabled="testingKeyId === key.id || (['spotify', 'lastfm', 'openai'].includes(key.service) && !key.has_api_key && !key.has_client_id)"
                            class="text-sm font-bold bg-gray-100 dark:bg-forest-border hover:bg-gray-200 dark:hover:bg-forest-dark text-gray-800 dark:text-gray-200 py-1.5 px-4 rounded-lg transition-colors disabled:opacity-50 flex items-center gap-2"
                        >
                            <span v-if="testingKeyId === key.id" class="animate-spin">⏳</span>
                            <span v-else>🔌</span>
                            Test Connection
                        </button>
                    </div>

                    <!-- Right: Editor -->
                    <div class="w-full md:w-3/4 bg-gray-50 dark:bg-forest-dark rounded-xl p-5 border border-gray-200 dark:border-forest-border">
                        
                        <div v-if="testResult.id === key.id" class="mb-4 p-3 rounded-lg text-sm font-medium" :class="testResult.status === 'connected' ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-400' : 'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-400'">
                            {{ testResult.message }}
                        </div>

                        <div v-if="editingKey === key.id" class="space-y-4">
                            <div v-if="key.service === 'spotify'">
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-1">Client ID</label>
                                <input type="text" v-model="form.client_id" class="w-full border-gray-300 dark:border-forest-border dark:bg-forest-card dark:text-white rounded-lg text-sm" />
                                
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-1 mt-3">Client Secret</label>
                                <input type="text" v-model="form.client_secret" class="w-full border-gray-300 dark:border-forest-border dark:bg-forest-card dark:text-white rounded-lg text-sm" />
                            </div>
                            <div v-else-if="['itunes', 'deezer', 'musicbrainz', 'lrclib'].includes(key.service)" class="text-sm text-gray-500 dark:text-gray-400 py-4">
                                This service is completely free and public. No API key is required to use it!
                            </div>
                            <div v-else>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-1">API Key</label>
                                <input type="text" v-model="form.api_key" class="w-full border-gray-300 dark:border-forest-border dark:bg-forest-card dark:text-white rounded-lg text-sm" />
                            </div>

                            <div class="flex gap-2 justify-end mt-4">
                                <button @click="cancelEdit" class="px-4 py-2 text-sm text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 font-medium">Cancel</button>
                                <button v-if="!['itunes', 'deezer', 'musicbrainz', 'lrclib'].includes(key.service)" @click="saveKey(key.id)" class="px-4 py-2 bg-brand hover:bg-brand-hover text-white rounded-lg text-sm font-bold shadow-sm">Save Keys</button>
                            </div>
                        </div>

                        <div v-else class="flex justify-between items-center h-full">
                            <div class="text-sm font-mono text-gray-500 dark:text-gray-400">
                                <div v-if="key.service === 'spotify'">
                                    Client ID: {{ key.has_client_id ? '****************' : 'Not Set' }}<br>
                                    Client Secret: {{ key.has_client_secret ? '****************' : 'Not Set' }}
                                </div>
                                <div v-else-if="['itunes', 'deezer', 'musicbrainz', 'lrclib'].includes(key.service)">
                                    API Key: <span class="text-green-500">Not Required (Public API)</span>
                                </div>
                                <div v-else>
                                    API Key: {{ key.has_api_key ? '****************' : 'Not Set' }}
                                </div>
                            </div>
                            <button v-if="!['itunes', 'deezer', 'musicbrainz', 'lrclib'].includes(key.service)" @click="editKey(key)" class="text-brand hover:text-brand-hover text-sm font-bold bg-brand/10 px-4 py-2 rounded-lg">Edit</button>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </AdminLayout>
</template>
