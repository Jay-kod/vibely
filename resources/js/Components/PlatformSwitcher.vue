<script setup>
import { useCardStore } from '@/Stores/useCardStore';

const store = useCardStore();

const platforms = [
    { id: 'tiktok', name: 'TikTok', icon: '📱', aspect: '9:16' },
    { id: 'instagram', name: 'Instagram', icon: '📸', aspect: '1:1' },
    { id: 'youtube', name: 'YouTube', icon: '▶️', aspect: '16:9' },
    { id: 'twitter', name: 'X / Twitter', icon: '𝕏', aspect: '16:9' },
    { id: 'whatsapp', name: 'WhatsApp', icon: '💬', aspect: '1:1' },
];
</script>

<template>
    <div class="mb-6">
        <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Platform Format</h3>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
            <button
                v-for="platform in platforms"
                :key="platform.id"
                @click="store.setPlatform(platform.id)"
                :class="[
                    'flex flex-col items-center justify-center p-3 border rounded-xl transition-all',
                    store.platform === platform.id
                        ? 'border-brand bg-brand/10 text-brand shadow-sm ring-1 ring-brand'
                        : 'border-gray-200 dark:border-forest-border hover:border-brand/50 hover:bg-gray-50 dark:hover:bg-forest-border text-gray-600 dark:text-gray-400'
                ]"
            >
                <span class="text-2xl mb-1">{{ platform.icon }}</span>
                <span class="text-xs font-semibold">{{ platform.name }}</span>
                <span class="text-[10px] text-gray-400 mt-0.5">{{ platform.aspect }}</span>
            </button>
        </div>
    </div>
</template>
