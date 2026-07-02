<script setup>
import { useCardStore } from '@/Stores/useCardStore';

const store = useCardStore();

const themes = [
    { id: 'dark_wave', name: 'Dark Wave', preview: 'bg-gray-900 border-red-500' },
    { id: 'clean', name: 'Clean', preview: 'bg-white border-gray-200' },
    { id: 'vinyl', name: 'Vinyl', preview: 'bg-[#2c221e] border-[#d4af37]' },
    { id: 'neon', name: 'Neon', preview: 'bg-black border-[#00f2ea]' },
];
</script>

<template>
    <div class="mb-6">
        <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Card Theme</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <button
                v-for="theme in themes"
                :key="theme.id"
                @click="store.setTheme(theme.id)"
                :class="[
                    'relative overflow-hidden rounded-xl border-2 transition-all p-4 text-left h-20',
                    store.theme === theme.id
                        ? 'border-brand ring-2 ring-brand ring-offset-2'
                        : 'border-transparent hover:border-gray-300',
                    theme.preview
                ]"
            >
                <span 
                    class="absolute bottom-2 left-3 text-sm font-bold"
                    :class="theme.id === 'clean' ? 'text-gray-900' : 'text-white'"
                >
                    {{ theme.name }}
                </span>
            </button>
        </div>
    </div>
</template>
