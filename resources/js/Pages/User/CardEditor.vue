<script setup>
import { Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useCardStore } from '@/Stores/useCardStore';
import PlatformSwitcher from '@/Components/PlatformSwitcher.vue';
import ThemePicker from '@/Components/ThemePicker.vue';
import SongCardPreview from '@/Components/SongCardPreview.vue';
import AudioTrimmer from '@/Components/AudioTrimmer.vue';
import ToastNotification from '@/Components/ToastNotification.vue';
import { ref } from 'vue';
import axios from 'axios';
import html2canvas from 'html2canvas';
import { FFmpeg } from '@ffmpeg/ffmpeg';
import { fetchFile } from '@ffmpeg/util';
import { audioBufferToWav } from '@/utils/audio';
import confetti from 'canvas-confetti';

const store = useCardStore();
const isGeneratingCaption = ref(false);
const isExporting = ref(false);
const audioClipData = ref(null);
const exportFormat = ref('png'); // 'png', 'jpeg', 'video'

// Toast state
const toast = ref({
    show: false,
    message: '',
    type: 'error'
});

const showToast = (message, type = 'error') => {
    toast.value = { show: true, message, type };
};

const generateAICaption = async () => {
    if (!store.hasSong) return showToast('Please search and select a song first.', 'info');
    
    isGeneratingCaption.value = true;
    try {
        const response = await axios.post(route('user.card.caption'), {
            song_title: store.song.title,
            artist: store.song.artist,
            platform: store.platform,
            genre: store.song.genre,
            release_year: store.song.releaseYear,
        });
        store.setCaption(response.data.caption, true);
        showToast('AI caption generated successfully!', 'success');
    } catch (error) {
        console.error(error);
        showToast('Failed to generate caption.');
    } finally {
        isGeneratingCaption.value = false;
    }
};

const fileInputRef = ref(null);

const triggerImageUpload = () => {
    fileInputRef.value?.click();
};

const handleCustomImageUpload = (event) => {
    const file = event.target.files[0];
    if (!file) return;

    if (!file.type.startsWith('image/')) {
        return showToast('Please select a valid image file.', 'error');
    }

    const reader = new FileReader();
    reader.onload = (e) => {
        store.setCustomImage(e.target.result);
        showToast('Custom image applied!', 'success');
    };
    reader.readAsDataURL(file);
    event.target.value = ''; // Reset input
};

const onClipReady = (clipInfo) => {
    audioClipData.value = clipInfo;
    exportFormat.value = 'video'; // Auto-switch to video when audio is added
};

const exportCard = async () => {
    if (!store.hasSong) return showToast('Please search and select a song first.', 'info');
    
    isExporting.value = true;
    try {
        // Save to backend history
        await axios.post(route('user.card.store'), {
            song_title: store.song.title,
            artist: store.song.artist,
            album: store.song.album,
            album_art_url: store.song.albumArt,
            release_year: store.song.releaseYear,
            genre: store.song.genre,
            bpm: store.song.bpm,
            bpm_estimated: store.song.bpmEstimated,
            musical_key: store.song.musicalKey,
            key_estimated: store.song.keyEstimated,
            stream_count: store.song.streamCount,
            listener_count: store.song.listenerCount,
            platform: store.platform,
            theme: store.theme,
            caption: store.caption,
            caption_is_ai: store.captionIsAi,
            stats_visible: store.statsVisible,
            accent_color: store.accentColor,
        });

        // Generate card image with html2canvas
        const node = document.getElementById('songcard-export-node');
        if (!node) throw new Error('Export node not found');

        const cardCanvas = await html2canvas(node, {
            scale: 2,
            useCORS: true,
            allowTaint: false,
            backgroundColor: null,
            logging: false,
            imageTimeout: 15000,
            onclone: (clonedDoc) => {
                // Remove any elements that might taint the canvas
                const noiseOverlays = clonedDoc.querySelectorAll('[style*="feTurbulence"]');
                noiseOverlays.forEach(el => el.remove());
            },
        });

        if (exportFormat.value === 'video') {
            if (!audioClipData.value) {
                return showToast('You must add an audio clip to export a video.', 'error');
            }
            // Export as video with audio
            await exportVideo(cardCanvas);
        } else {
            // Export as Image
            const mimeType = exportFormat.value === 'jpeg' ? 'image/jpeg' : 'image/png';
            const extension = exportFormat.value === 'jpeg' ? 'jpg' : 'png';
            
            const dataUrl = cardCanvas.toDataURL(mimeType, 1.0);
            const link = document.createElement('a');
            link.download = `SongCard_${store.song.title.replace(/\s+/g, '_')}_${store.platform}.${extension}`;
            link.href = dataUrl;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            confetti({
                particleCount: 150,
                spread: 100,
                origin: { y: 0.6 },
                colors: [store.platformAccentColor, '#ffffff']
            });
            showToast('Card exported successfully!', 'success');
        }

    } catch (error) {
        console.error('Export failed:', error);
        if (error.response && error.response.status === 429) {
            showToast(error.response.data.error, 'error');
        } else if (error.message && error.message.includes('tainted')) {
            showToast('Export failed: Album art image blocked by browser security. Try selecting a different song.', 'error');
        } else {
            showToast('Failed to export card: ' + (error.message || 'Please try again.'), 'error');
        }
    } finally {
        isExporting.value = false;
    }
};

const exportVideo = async (cardCanvas) => {
    const clip = audioClipData.value;
    if (!clip || !clip.buffer || !clip.context) {
        throw new Error('No audio clip data available');
    }

    const ffmpeg = new FFmpeg();
    showToast('Loading video encoder engine...', 'info');

    // Load FFmpeg from CDN to avoid needing SharedArrayBuffer headers
    await ffmpeg.load({
        coreURL: 'https://unpkg.com/@ffmpeg/core@0.12.6/dist/umd/ffmpeg-core.js',
        wasmURL: 'https://unpkg.com/@ffmpeg/core@0.12.6/dist/umd/ffmpeg-core.wasm',
    });

    showToast('Encoding MP4 (this may take a few seconds)...', 'info');

    // Get the image blob
    const imageBlob = await new Promise(resolve => cardCanvas.toBlob(resolve, 'image/png'));

    // Render Audio to WAV using OfflineAudioContext
    const clipDuration = clip.end - clip.start;
    const sampleRate = clip.buffer.sampleRate;
    const numChannels = clip.buffer.numberOfChannels;
    const totalSamples = Math.ceil(clipDuration * sampleRate);

    const offlineCtx = new OfflineAudioContext(numChannels, totalSamples, sampleRate);

    if (clip.hasStems && clip.stemBuffers) {
        // ---- AI Multi-Track Mix ----
        const vocalGain = clip.volumes?.vocal ?? 1.0;
        const instGain = clip.volumes?.instrumental ?? 1.0;

        // Vocals
        if (clip.stemBuffers.vocals) {
            const vSrc = offlineCtx.createBufferSource();
            vSrc.buffer = clip.stemBuffers.vocals;
            const vGain = offlineCtx.createGain();
            vGain.gain.value = vocalGain;
            vSrc.connect(vGain).connect(offlineCtx.destination);
            vSrc.start(0, clip.start, clipDuration);
        }

        // Bass, Drums, Other → Instrumental bus
        ['bass', 'drums', 'other'].forEach(stem => {
            if (clip.stemBuffers[stem]) {
                const src = offlineCtx.createBufferSource();
                src.buffer = clip.stemBuffers[stem];
                const gain = offlineCtx.createGain();
                gain.gain.value = instGain;
                src.connect(gain).connect(offlineCtx.destination);
                src.start(0, clip.start, clipDuration);
            }
        });
    } else {
        // ---- Master Volume Only ----
        const masterGain = clip.volumes?.master ?? 1.0;
        const source = offlineCtx.createBufferSource();
        source.buffer = clip.buffer;
        const gain = offlineCtx.createGain();
        gain.gain.value = masterGain;
        source.connect(gain).connect(offlineCtx.destination);
        source.start(0, clip.start, clipDuration);
    }

    const renderedBuffer = await offlineCtx.startRendering();
    const wavBlob = audioBufferToWav(renderedBuffer);

    // Write files to FFmpeg virtual FS
    await ffmpeg.writeFile('image.png', await fetchFile(imageBlob));
    await ffmpeg.writeFile('audio.wav', await fetchFile(wavBlob));

    // Run FFmpeg command: Loop image, add audio, output mp4
    await ffmpeg.exec([
        '-loop', '1',
        '-i', 'image.png',
        '-i', 'audio.wav',
        '-c:v', 'libx264',
        '-tune', 'stillimage',
        '-c:a', 'aac',
        '-b:a', '192k',
        '-pix_fmt', 'yuv420p',
        '-shortest',
        '-y',
        'output.mp4'
    ]);

    const mp4Data = await ffmpeg.readFile('output.mp4');
    const blob = new Blob([mp4Data.buffer], { type: 'video/mp4' });
    const link = document.createElement('a');
    link.download = `SongCard_${store.song.title.replace(/\s+/g, '_')}_${store.platform}.mp4`;
    link.href = URL.createObjectURL(blob);
    link.click();
    URL.revokeObjectURL(link.href);
    
    confetti({
        particleCount: 150,
        spread: 100,
        origin: { y: 0.6 },
        colors: [store.platformAccentColor, '#ffffff']
    });
    showToast('Video exported successfully!', 'success');
};
</script>

<template>
    <Head title="Card Editor" />

    <AuthenticatedLayout>
        <!-- Custom Toast Notification -->
        <ToastNotification 
            :show="toast.show" 
            :message="toast.message" 
            :type="toast.type" 
            @close="toast.show = false" 
        />

        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Card Editor</h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="flex flex-col lg:flex-row gap-8">
                    
                    <!-- Left: Editor Controls -->
                    <div class="w-full lg:w-1/2 bg-white dark:bg-forest-card rounded-2xl shadow-sm border border-gray-100 dark:border-forest-border p-6">
                        
                        <PlatformSwitcher />
                        <hr class="my-6 border-gray-100 dark:border-forest-border" />
                        
                        <ThemePicker />
                        <hr class="my-6 border-gray-100 dark:border-forest-border" />

                        <!-- Caption Editor -->
                        <div class="mb-6">
                            <div class="flex justify-between items-end mb-2">
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Caption & Cover Art</label>
                                <div class="flex flex-wrap gap-2">
                                    <div v-if="store.customImage" class="relative group">
                                        <img :src="store.customImage" class="w-6 h-6 rounded-md object-cover border border-gray-300 dark:border-gray-600" />
                                        <button @click="store.setCustomImage(null)" class="absolute -top-1 -right-1 bg-red-500 text-white rounded-full w-3 h-3 flex items-center justify-center text-[8px] opacity-0 group-hover:opacity-100 transition-opacity">✕</button>
                                    </div>
                                    <input type="file" ref="fileInputRef" accept="image/*" class="hidden" @change="handleCustomImageUpload" />
                                    <button 
                                        @click="triggerImageUpload"
                                        :disabled="!store.hasSong"
                                        class="text-xs font-bold text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-white/10 hover:bg-gray-200 dark:hover:bg-white/20 py-1 px-3 rounded-full flex items-center gap-1 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                        title="Upload custom background image"
                                    >
                                        <span>📸</span>
                                        Image
                                    </button>
                                    <button 
                                        v-if="store.song.plainLyrics"
                                        @click="store.toggleLyrics()" 
                                        :disabled="!store.hasSong"
                                        class="text-xs font-bold py-1 px-3 rounded-full flex items-center gap-1 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                        :class="store.showLyrics ? 'bg-purple-500/20 text-purple-600 dark:text-purple-400' : 'bg-gray-100 dark:bg-white/10 text-gray-700 dark:text-gray-300'"
                                    >
                                        <span>🎤</span>
                                        Lyrics
                                    </button>
                                    <button 
                                        @click="generateAICaption" 
                                        :disabled="isGeneratingCaption || !store.hasSong"
                                        class="text-xs font-bold text-brand bg-brand/10 hover:bg-brand/20 py-1 px-3 rounded-full flex items-center gap-1 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        <span v-if="isGeneratingCaption" class="animate-spin">⏳</span>
                                        <span v-else>✨</span>
                                        AI Write
                                    </button>
                                </div>
                            </div>
                            <textarea
                                v-model="store.caption"
                                @input="store.captionIsAi = false"
                                rows="3"
                                placeholder="Type your thoughts about this song..."
                                class="w-full border-gray-300 dark:border-forest-border dark:bg-forest-dark dark:text-white focus:border-brand focus:ring-brand rounded-xl shadow-sm placeholder-gray-400 dark:placeholder-gray-500"
                            ></textarea>

                            <!-- Image Overlay Opacity Slider -->
                            <div v-if="store.customImage" class="mt-4 bg-gray-50 dark:bg-forest-dark/50 p-3 rounded-xl border border-gray-100 dark:border-forest-border">
                                <div class="flex justify-between items-center mb-2">
                                    <label class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Background Dimmer</label>
                                    <span class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ store.overlayOpacity }}%</span>
                                </div>
                                <input 
                                    type="range" 
                                    v-model="store.overlayOpacity" 
                                    min="0" 
                                    max="100" 
                                    class="w-full h-2 bg-gray-200 dark:bg-gray-700 rounded-lg appearance-none cursor-pointer accent-brand"
                                >
                            </div>
                        </div>

                        <hr class="my-6 border-gray-100 dark:border-forest-border" />

                        <!-- Audio Clip Editor -->
                        <AudioTrimmer 
                            v-if="store.hasSong"
                            :preview-url="store.song.previewUrl"
                            :has-song="store.hasSong"
                            @clip-ready="onClipReady"
                        />

                        <hr v-if="store.hasSong" class="my-6 border-gray-100 dark:border-forest-border" />

                        <!-- Settings Toggles -->
                        <div class="mb-8 flex items-center justify-between">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300 flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" v-model="store.statsVisible" class="rounded border-gray-300 dark:border-forest-border dark:bg-forest-dark text-brand focus:ring-brand" />
                                Show Stats Block (BPM, Key, Streams)
                            </label>
                        </div>

                        <!-- Export Format -->
                        <div class="mb-6">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3 block">Export Format</label>
                            <div class="grid grid-cols-3 gap-3">
                                <button 
                                    @click="exportFormat = 'png'"
                                    class="border p-3 rounded-xl flex flex-col items-center justify-center gap-1 transition-all"
                                    :class="exportFormat === 'png' ? 'border-brand bg-brand/10 text-brand' : 'border-gray-200 dark:border-forest-border text-gray-500 hover:border-brand/50'"
                                >
                                    <span class="font-bold text-sm">PNG</span>
                                    <span class="text-[10px] opacity-70">Best Quality</span>
                                </button>
                                
                                <button 
                                    @click="exportFormat = 'jpeg'"
                                    class="border p-3 rounded-xl flex flex-col items-center justify-center gap-1 transition-all"
                                    :class="exportFormat === 'jpeg' ? 'border-brand bg-brand/10 text-brand' : 'border-gray-200 dark:border-forest-border text-gray-500 hover:border-brand/50'"
                                >
                                    <span class="font-bold text-sm">JPG</span>
                                    <span class="text-[10px] opacity-70">Smallest Size</span>
                                </button>

                                <button 
                                    @click="exportFormat = 'video'"
                                    :disabled="!audioClipData"
                                    class="border p-3 rounded-xl flex flex-col items-center justify-center gap-1 transition-all disabled:opacity-50 disabled:cursor-not-allowed group relative"
                                    :class="exportFormat === 'video' ? 'border-brand bg-brand/10 text-brand' : 'border-gray-200 dark:border-forest-border text-gray-500 hover:border-brand/50'"
                                >
                                    <span class="font-bold text-sm">VIDEO</span>
                                    <span class="text-[10px] opacity-70 text-center leading-tight">Animated w/ Sound</span>
                                    
                                    <div v-if="!audioClipData" class="absolute -top-8 left-1/2 transform -translate-x-1/2 bg-black text-white text-[9px] px-2 py-1 rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap pointer-events-none">
                                        Trim audio snippet first
                                    </div>
                                </button>
                            </div>
                        </div>

                        <!-- Export Button -->
                        <div class="space-y-3">
                            <button 
                                @click="exportCard"
                                :disabled="isExporting || !store.hasSong"
                                class="w-full flex items-center justify-center gap-2 bg-gray-900 dark:bg-white/10 hover:bg-black dark:hover:bg-white/20 text-white font-bold py-4 rounded-xl transition-all disabled:opacity-50 disabled:cursor-not-allowed shadow-lg hover:shadow-xl"
                            >
                                <span v-if="isExporting" class="animate-spin">⏳</span>
                                <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                                {{ isExporting ? 'Exporting...' : `Export ${exportFormat.toUpperCase()}` }}
                            </button>
                        </div>
                        <p v-if="!store.hasSong" class="text-xs text-center text-red-500 mt-3">
                            You must search and select a song first.
                        </p>
                    </div>

                    <!-- Right: Live Preview -->
                    <div class="w-full lg:w-1/2 flex justify-center items-start sticky top-6">
                        <div class="w-full max-w-sm">
                            <h3 class="text-sm font-medium text-gray-500 mb-4 text-center uppercase tracking-wider">Live Preview</h3>
                            <SongCardPreview />
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
