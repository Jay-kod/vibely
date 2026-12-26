<script setup>
import { useCardStore } from '@/Stores/useCardStore';
import { ref, watch, computed } from 'vue';
import { useMouseInElement } from '@vueuse/core';

const store = useCardStore();
const cardContainer = ref(null);

const { elementX, elementY, isOutside, elementHeight, elementWidth } = useMouseInElement(cardContainer);

const animatedBpm = ref(0);
const animatedStreams = ref(0);

const animateValue = (targetRef, targetValue, duration = 2000) => {
    let startTimestamp = null;
    const initialValue = 0;

    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        
        // easeOutExpo
        const easeProgress = progress === 1 ? 1 : 1 - Math.pow(2, -10 * progress);
        
        targetRef.value = Math.floor(initialValue + (targetValue - initialValue) * easeProgress);
        
        if (progress < 1) {
            window.requestAnimationFrame(step);
        } else {
            targetRef.value = targetValue;
        }
    };
    
    window.requestAnimationFrame(step);
};

const formatAnimatedStreams = (count) => {
    if (count >= 1_000_000_000) return `${(count / 1_000_000_000).toFixed(1)}B`;
    if (count >= 1_000_000) return `${(count / 1_000_000).toFixed(1)}M`;
    if (count >= 1_000) return `${(count / 1_000).toFixed(1)}K`;
    return count.toString();
};

watch(() => store.song.bpm, (newBpm) => {
    const val = parseInt(newBpm) || 105;
    animateValue(animatedBpm, val, 2000);
}, { immediate: true });

watch([() => store.song.streamCount, () => store.song.listenerCount], ([newStream, newListener]) => {
    const val = parseInt(newStream) || parseInt(newListener) || 0;
    animateValue(animatedStreams, val, 2500);
}, { immediate: true });

const getThemeClasses = () => {
    switch (store.theme) {
        case 'clean':
            return 'bg-white text-gray-900 border-gray-200 shadow-xl';
        case 'vinyl':
            return 'bg-[#2c221e] text-[#f4ecd8] border-[#d4af37] shadow-2xl';
        case 'neon':
            return 'bg-black text-white border-[#00f2ea] shadow-[0_0_30px_rgba(0,242,234,0.3)]';
        case 'dark_wave':
        default:
            return 'bg-gradient-to-br from-gray-900 to-gray-800 text-white border-red-500 shadow-2xl';
    }
};

const cardTransformStyle = computed(() => {
    // Only apply 3D effect if hovering and we have a valid width/height
    if (isOutside.value || !elementWidth.value || !elementHeight.value) {
        return {
            transform: 'perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)',
            transition: 'transform 0.5s cubic-bezier(0.23, 1, 0.32, 1)' // Snap back smoothly
        };
    }

    // Calculate rotation (-5 to 5 degrees max)
    const MAX_ROTATION = 8;
    
    // Normalize coordinates from -1 to 1 based on center of element
    const xPct = (elementX.value / elementWidth.value) * 2 - 1;
    const yPct = (elementY.value / elementHeight.value) * 2 - 1;
    
    // Y-axis rotation based on X position (inverse)
    const rotateY = xPct * MAX_ROTATION;
    // X-axis rotation based on Y position (inverse)
    const rotateX = -yPct * MAX_ROTATION;

    return {
        transform: `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.02, 1.02, 1.02)`,
        transition: 'transform 0.1s ease-out',
        willChange: 'transform'
    };
});
</script>

<template>
    <!-- Card Container -->
    <div 
        ref="cardContainer"
        id="songcard-export-node"
        class="relative w-full overflow-hidden rounded-3xl border-4 flex flex-col transform-gpu"
        :class="getThemeClasses()"
        :style="{ 
            aspectRatio: store.platformDimensions.ratio.replace(':', '/'),
            ...cardTransformStyle
        }"
    >
        <!-- Custom Background Image (full, visible) -->
        <div 
            v-if="store.customImage"
            class="absolute inset-0 bg-cover bg-center z-0 transition-all duration-500"
            :style="{ backgroundImage: `url(${store.customImage})` }"
        ></div>
        <div v-if="store.customImage" class="absolute inset-0 bg-black z-0 transition-all duration-300" :style="{ opacity: store.overlayOpacity / 100 }"></div>

        <!-- Blurred Album Art Background (only when no custom image) -->
        <div 
            v-else-if="store.song.albumArt"
            class="absolute inset-0 opacity-40 bg-cover bg-center blur-[80px] scale-110 z-0 transition-all duration-500"
            :style="{ backgroundImage: `url(${store.song.albumArt})` }"
        ></div>
        
        <!-- Subtle Grain Overlay (CSS-only, export-safe) -->
        <div class="absolute inset-0 opacity-[0.04] z-0" style="background: repeating-conic-gradient(rgba(255,255,255,0.06) 0% 25%, transparent 0% 50%) 0 0 / 3px 3px;"></div>

        <!-- Top Right Elements -->
        <div class="absolute top-6 right-6 z-20 flex flex-col items-end gap-2">
            <!-- Chart Badge -->
            <div class="bg-black/40 backdrop-blur-md border border-white/20 text-white text-[10px] font-bold uppercase tracking-widest px-3 py-1.5 rounded-full flex items-center gap-1.5 shadow-xl">
                <span class="text-brand">📈</span> 
                {{ store.hasSong ? (store.song.chartPosition || 'SELECTED TRACK') : 'TRACK PREVIEW' }}
            </div>
            <!-- Format Badge -->
            <div class="bg-black/40 backdrop-blur-md border border-white/20 text-white/70 text-[8px] font-bold uppercase tracking-widest px-2 py-1 rounded-md shadow-xl flex gap-1">
                <span>Lossless</span>
                <span>•</span>
                <span>Hi-Res</span>
            </div>
        </div>

        <!-- Content Wrapper -->
        <div class="relative z-10 flex flex-col h-full p-8 pb-6">
            
            <!-- Header: Platform Logo / Identifier -->
            <div class="flex justify-between items-center">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full shadow-[0_0_10px_currentColor]" :style="{ backgroundColor: store.platformAccentColor, color: store.platformAccentColor }"></span>
                    <span class="text-xs font-bold uppercase tracking-widest opacity-80 drop-shadow-md">
                        {{ store.platformDimensions.label }}
                    </span>
                </div>
                <div class="text-[10px] font-black tracking-widest opacity-30 mr-24 uppercase">VIBELY</div>
            </div>

            <!-- Custom Caption / Lyric Snippet -->
            <div v-if="store.showLyrics && store.song.plainLyrics" class="my-auto z-10 relative pl-2">
                <span class="absolute -top-8 -left-6 text-7xl font-serif leading-none select-none"
                      :class="store.theme === 'clean' ? 'text-black/5' : 'text-white/10'">"</span>
                
                <div class="relative z-10 flex flex-col gap-1 drop-shadow-lg max-h-[160px] overflow-hidden">
                    <p v-for="(line, index) in store.song.plainLyrics.split('\n').slice(0, 4)" :key="index"
                       class="text-xl md:text-2xl font-bold leading-tight tracking-tight opacity-90"
                       :class="store.theme === 'clean' ? 'text-gray-900' : 'text-white'"
                    >
                        {{ line }}
                    </p>
                    <p class="text-sm font-bold opacity-50 mt-1" :class="store.theme === 'clean' ? 'text-gray-900' : 'text-white'">
                        ...
                    </p>
                </div>
            </div>
            <div v-else-if="store.caption || !store.hasSong" class="my-auto z-10 relative pl-2">
                <span class="absolute -top-12 -left-6 text-9xl font-serif leading-none select-none"
                      :class="store.theme === 'clean' ? 'text-black/5' : 'text-white/10'">"</span>
                <p class="text-2xl md:text-3xl font-black leading-tight tracking-tight relative z-10 drop-shadow-lg"
                   :class="store.theme === 'clean' ? 'text-gray-900' : 'text-white'"
                >
                    {{ store.hasSong ? (store.caption || 'This track is an absolute masterpiece 🎵🔥') : 'Write your viral caption or lyric snippet here ✨' }}
                </p>
            </div>

            <!-- Main Song Info -->
            <div class="mt-auto flex flex-col gap-5 z-10">
                <!-- Album Art & Titles -->
                <div class="flex items-center gap-5 backdrop-blur-sm p-4 rounded-3xl border shadow-2xl"
                     :class="store.theme === 'clean' ? 'bg-black/5 border-black/10' : 'bg-black/10 border-white/5'">
                    <div 
                        class="w-24 h-24 shrink-0 rounded-2xl bg-gray-200 overflow-hidden shadow-2xl relative border border-white/10"
                    >
                        <img v-if="store.song.albumArt" :src="store.song.albumArt" alt="Cover Art" class="w-full h-full object-cover transition-all duration-500" />
                        <div v-else class="w-full h-full flex items-center justify-center bg-gray-900 text-white font-bold opacity-20">
                            COVER
                        </div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            <h1 class="text-2xl font-black tracking-tight leading-none truncate drop-shadow-md">
                                {{ store.hasSong ? (store.song.title || 'Unknown Title') : 'Song Title' }}
                            </h1>
                            <!-- Explicit Tag -->
                            <span class="shrink-0 bg-white/20 text-[8px] font-bold px-1.5 py-0.5 rounded-sm backdrop-blur-sm border border-white/10" title="Explicit">E</span>
                        </div>
                        
                        <h2 class="text-sm font-bold opacity-90 truncate drop-shadow-sm flex items-center gap-1.5">
                            <svg class="w-3 h-3 opacity-70" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path></svg>
                            {{ store.hasSong ? (store.song.artist || 'Unknown Artist') : 'Artist Name' }}
                        </h2>

                        <h3 class="text-[10px] font-medium opacity-60 mb-3 truncate flex items-center gap-1.5 mt-0.5">
                            <svg class="w-3 h-3 opacity-70" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm1 14a1 1 0 100-2 1 1 0 000 2zm10-1a1 1 0 11-2 0 1 1 0 012 0zM7 10a3 3 0 116 0 3 3 0 01-6 0z" clip-rule="evenodd"></path></svg>
                            {{ store.hasSong ? (store.song.album || 'Single') : 'Album Name' }}
                        </h3>
                        
                        <!-- Mini Tags: Year, Genre -->
                        <div class="flex flex-wrap gap-2 text-[9px] uppercase font-bold tracking-widest">
                            <span class="px-2 py-1 rounded-md shadow-inner border" :class="store.theme === 'clean' ? 'bg-black/5 border-black/10' : 'bg-white/10 border-white/5'">
                                {{ store.hasSong ? (store.song.releaseYear || '2024') : '2024' }}
                            </span>
                            <span class="px-2 py-1 rounded-md shadow-inner border truncate max-w-[100px]" :class="store.theme === 'clean' ? 'bg-black/5 border-black/10' : 'bg-white/10 border-white/5'">
                                {{ store.hasSong ? (store.song.genre || 'Pop') : 'Afrobeats' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Progress Bar & EQ -->
                <div class="w-full flex flex-col gap-1.5 px-2">
                    <div class="flex justify-between items-end mb-0.5">
                        <div class="flex items-center gap-1 text-[10px] font-bold opacity-80 uppercase tracking-widest">
                            <span class="w-1.5 h-1.5 rounded-full bg-brand animate-pulse"></span>
                            Now Playing
                        </div>
                        <!-- Mini EQ bars -->
                        <div class="flex items-end gap-0.5 h-3 opacity-60">
                            <div class="w-0.5 h-full bg-current rounded-t-sm" style="animation: eq 1s ease-in-out infinite alternate;"></div>
                            <div class="w-0.5 h-2/3 bg-current rounded-t-sm" style="animation: eq 1.2s ease-in-out infinite alternate-reverse;"></div>
                            <div class="w-0.5 h-1/2 bg-current rounded-t-sm" style="animation: eq 0.8s ease-in-out infinite alternate;"></div>
                            <div class="w-0.5 h-full bg-current rounded-t-sm" style="animation: eq 1.1s ease-in-out infinite alternate-reverse;"></div>
                        </div>
                    </div>
                    
                    <div class="h-1.5 w-full rounded-full overflow-hidden shadow-inner relative" :class="store.theme === 'clean' ? 'bg-black/10' : 'bg-white/20'">
                        <div class="absolute inset-y-0 left-0 rounded-full" :class="store.theme === 'clean' ? 'bg-gray-900 shadow-[0_0_10px_gray]' : 'bg-white shadow-[0_0_10px_white]'" style="width: 45%;"></div>
                    </div>
                    <div class="flex justify-between text-[9px] font-bold opacity-60 tracking-wider">
                        <span>1:04</span>
                        <span>{{ store.hasSong ? (store.formattedDuration || '2:45') : '2:45' }}</span>
                    </div>
                </div>

                <!-- Stats Grid (Stream Count, BPM, Key) -->
                <div v-if="store.statsVisible" class="grid grid-cols-3 gap-4 pt-4 px-2"
                     :class="store.theme === 'clean' ? 'border-gray-200' : 'border-white/10'"
                >
                    <!-- STREAMS -->
                    <div class="flex flex-col">
                        <span class="text-[9px] uppercase tracking-widest font-bold opacity-50 mb-1 flex items-center gap-1 drop-shadow-sm">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z" clip-rule="evenodd"></path></svg>
                            {{ store.song.streamCount || !store.hasSong ? 'STREAMS' : 'LISTENERS' }}
                        </span>
                        <span class="text-3xl font-black tracking-tighter drop-shadow-md">
                            {{ store.hasSong && (store.song.streamCount || store.song.listenerCount) ? formatAnimatedStreams(animatedStreams) : '—' }}
                        </span>
                    </div>

                    <!-- BPM -->
                    <div class="flex flex-col">
                        <span class="text-[9px] uppercase tracking-widest font-bold opacity-50 mb-1 drop-shadow-sm">BPM</span>
                        <div class="flex items-baseline gap-1 drop-shadow-md">
                            <span class="text-3xl font-black tracking-tighter">{{ store.hasSong && store.song.bpm ? animatedBpm : '—' }}</span>
                            <span v-if="store.song.bpmEstimated && store.hasSong" class="text-[9px] opacity-40">*est</span>
                        </div>
                    </div>
                    
                    <!-- KEY -->
                    <div class="flex flex-col">
                        <span class="text-[9px] uppercase tracking-widest font-bold opacity-50 mb-1 drop-shadow-sm">KEY</span>
                        <div class="flex items-baseline gap-1 drop-shadow-md">
                            <span class="text-3xl font-black tracking-tighter">{{ store.hasSong ? (store.song.musicalKey || '—') : '—' }}</span>
                            <span v-if="store.song.keyEstimated && store.hasSong" class="text-[9px] opacity-40">*est</span>
                        </div>
                    </div>
                </div>

                <!-- Footer / Extra Authenticity -->
                <div class="flex justify-between items-end mt-2 px-2 opacity-50">
                    <div class="text-[7px] uppercase tracking-widest font-bold flex flex-col gap-0.5">
                        <span>℗ {{ store.hasSong ? (store.song.releaseYear || '2024') : '2024' }} {{ store.hasSong ? (store.song.recordLabel || 'Independent') : 'Record Label' }}</span>
                        <span>Generated by Vibely</span>
                    </div>
                    <!-- Decorative barcode -->
                    <div class="h-6 w-20 opacity-70" style="background-image: repeating-linear-gradient(90deg, currentColor, currentColor 2px, transparent 2px, transparent 4px, currentColor 4px, currentColor 5px, transparent 5px, transparent 8px);"></div>
                </div>
            </div>

        </div>
    </div>
</template>

<style scoped>
@keyframes eq {
    0% { height: 30%; }
    100% { height: 100%; }
}
</style>
