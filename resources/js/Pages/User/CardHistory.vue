<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { confirmAction } from '@/Composables/useActionAlerts';
import { ref } from 'vue';
import dayjs from 'dayjs';
import relativeTime from 'dayjs/plugin/relativeTime';

dayjs.extend(relativeTime);

const props = defineProps({
    cards: Object, // Paginated results
});

const isDeleting = ref(null);

const deleteCard = async (id) => {
    const confirmed = await confirmAction({
        title: 'Delete this card?',
        message: 'This card will be permanently removed from your history.',
        confirmLabel: 'Delete card',
    });
    if (!confirmed) return;

    isDeleting.value = id;
    router.delete(route('card.destroy', id), {
        preserveScroll: true,
        onFinish: () => isDeleting.value = null,
    });
};
</script>

<template>
    <Head title="Card History" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Card History</h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                
                <div class="vibely-panel p-6 sm:p-8">
                    
                    <div v-if="cards.data.length > 0">
                        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-6">
                            <div 
                                v-for="card in cards.data" 
                                :key="card.id" 
                                class="group relative rounded-2xl overflow-hidden border border-gray-200 aspect-[9/16] shadow-sm hover:shadow-lg transition-all"
                            >
                                <!-- Background Art -->
                                <img 
                                    v-if="card.album_art_url" 
                                    :src="card.album_art_url" 
                                    class="absolute inset-0 w-full h-full object-cover opacity-90" 
                                />
                                <div v-else class="absolute inset-0 bg-gray-800"></div>
                                
                                <!-- Overlay Content -->
                                <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/40 to-black/10 flex flex-col justify-end p-4">
                                    <div class="mb-auto flex justify-end">
                                        <button 
                                            @click="deleteCard(card.id)"
                                            class="w-8 h-8 rounded-full bg-white/20 backdrop-blur hover:bg-red-500 hover:text-white flex items-center justify-center text-white/80 transition-colors opacity-0 group-hover:opacity-100"
                                            title="Delete Card"
                                        >
                                            <span v-if="isDeleting === card.id" class="animate-spin text-xs">⏳</span>
                                            <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    </div>
                                    
                                    <h4 class="text-white font-black text-lg leading-tight mb-1 drop-shadow-md">{{ card.song_title }}</h4>
                                    <p class="text-white/80 text-xs font-medium mb-3">{{ card.artist }}</p>
                                    
                                    <div class="flex justify-between items-center text-[10px] font-bold tracking-wider text-white/60">
                                        <span class="uppercase">{{ card.platform }}</span>
                                        <span>{{ dayjs(card.created_at).fromNow() }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Pagination (Simple) -->
                        <div class="mt-8 flex justify-center gap-2" v-if="cards.links && cards.links.length > 3">
                            <Link 
                                v-for="(link, idx) in cards.links" 
                                :key="idx" 
                                :href="link.url || '#'" 
                                v-html="link.label"
                                class="px-3 py-1 rounded-md text-sm border transition-colors"
                                :class="[
                                    link.active ? 'bg-brand text-white border-brand' : 'bg-white text-gray-700 hover:bg-gray-50 border-gray-200',
                                    !link.url ? 'opacity-50 cursor-not-allowed' : ''
                                ]"
                            />
                        </div>
                    </div>

                    <div v-else class="text-center py-20">
                        <div class="text-5xl mb-4">🗂️</div>
                        <h3 class="text-xl font-bold text-[var(--vibely-text)] mb-2">No History Yet</h3>
                        <p class="text-[var(--vibely-text-muted)] mb-6 max-w-sm mx-auto">Your created cards will appear here. Start by searching for a song and creating your first card.</p>
                        <Link :href="route('user.search')" class="inline-flex items-center px-6 py-3 bg-brand text-white font-bold rounded-xl hover:bg-brand-hover transition-colors">
                            Create First Card
                        </Link>
                    </div>

                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

