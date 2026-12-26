<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useCardStore } from '@/Stores/useCardStore';
import PlatformSwitcher from '@/Components/PlatformSwitcher.vue';
import ThemePicker from '@/Components/ThemePicker.vue';
import SongCardPreview from '@/Components/SongCardPreview.vue';
import AudioTrimmer from '@/Components/AudioTrimmer.vue';
import ToastNotification from '@/Components/ToastNotification.vue';
import { computed, onMounted, ref } from 'vue';
import axios from 'axios';
import html2canvas from 'html2canvas';
import { FFmpeg } from '@ffmpeg/ffmpeg';
import { fetchFile } from '@ffmpeg/util';
import { audioBufferToWav } from '@/utils/audio';
import confetti from 'canvas-confetti';

const props = defineProps({
    requiresCatalogConnection: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const entitlement = computed(() => page.props.auth?.entitlement || null);
const aiCaptionLocked = computed(() => entitlement.value?.features?.ai_caption === false);
const stemSplittingLocked = computed(() => entitlement.value?.features?.stem_splitting === false);

const store = useCardStore();
const isGeneratingCaption = ref(false);
const isExporting = ref(false);
const isCheckingConnections = ref(false);
const audioClipData = ref(null);
const exportFormat = ref('png'); // 'png', 'jpeg', 'video'
const connectionReadiness = ref({
    required: props.requiresCatalogConnection,
    ready: !props.requiresCatalogConnection,
    providers: {},
    directions: [],
});
const isConnectionBlocked = computed(() => connectionReadiness.value.required
    && (!connectionReadiness.value.ready || isCheckingConnections.value));
const canExport = computed(() => store.hasSong && !isExporting.value && !isConnectionBlocked.value);

// Toast state
const toast = ref({
    show: false,
    message: '',
    type: 'error'
});

const showToast = (message, type = 'error') => {
    toast.value = { show: true, message, type };
};

const checkConnections = async () => {
    if (!props.requiresCatalogConnection) return;

    isCheckingConnections.value = true;
    try {
        const response = await axios.get(route('user.card.readiness'));
        connectionReadiness.value = response.data;
    } catch (error) {
        console.error('Failed to check card creation connections:', error);
        connectionReadiness.value = {
            required: true,
            ready: false,
            message: 'Connection status could not be verified.',
            providers: {},
            directions: [
                'Check the application server database and outbound internet connection, then recheck.',
                'Ask an administrator to verify Spotify under Admin > API Integrations.',
                'The application server must be able to reach itunes.apple.com; iTunes Search does not require an API key.',
            ],
        };
    } finally {
        isCheckingConnections.value = false;
    }
};

const connectionStatusClasses = (status) => ({
    connected: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    unavailable: 'bg-red-500/10 text-red-700 dark:text-red-300',
    not_configured: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
}[status] ?? 'bg-gray-500/10 text-gray-600 dark:text-gray-300');

const connectionStatusLabel = (status) => ({
    connected: 'Connected',
    unavailable: 'Unavailable',
    not_configured: 'Not configured',
    not_required: 'Optional',
}[status] ?? 'Not checked');

onMounted(checkConnections);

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
        store.setCaption(response.data.caption, Boolean(response.data.is_ai));
        if (response.data.premium_required) {
            showToast(response.data.message || 'AI captions require Premium. Inserted a fallback caption instead.', 'info');
        } else {
            showToast(response.data.is_ai ? 'AI caption generated successfully!' : 'Fallback caption inserted.', 'success');
        }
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
    if (isConnectionBlocked.value) {
        return showToast(
            connectionReadiness.value.message
                || 'A song search provider must be connected before your first card can be created.',
            'error'
        );
    }
    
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
        } else if (error.response?.status === 503 && error.response.data?.setup) {
            connectionReadiness.value = error.response.data.setup;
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
            <h2 class="font-semibold text-xl text-[var(--vibely-text)] leading-tight">Card Editor</h2>
        </template>

        <div class="pb-8">
            <div class="max-w-7xl mx-auto">
                <div class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand">Vibely Studio</p>
                        <h1 class="mt-2 text-3xl font-black tracking-tight text-[var(--vibely-text)] sm:text-4xl">
                            Make this track yours
                        </h1>
                        <p class="mt-2 max-w-2xl text-sm text-[var(--vibely-text-muted)]">
                            Shape the artwork, caption, and format, then export a share-ready music card.
                        </p>
                    </div>
                    <Link
                        :href="route('user.search')"
                        class="vibely-secondary-button self-start sm:self-auto"
                    >
                        Choose a different song
                    </Link>
                </div>

                <div class="mb-8 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="vibely-panel flex items-center gap-3 p-4">
                        <span
                            class="flex h-9 w-9 items-center justify-center rounded-full text-sm font-black"
                            :class="store.hasSong ? 'bg-brand/10 text-brand' : 'bg-gray-100 text-gray-500 dark:bg-white/10'"
                        >01</span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">Step 1</p>
                            <p class="font-bold text-[var(--vibely-text)]">{{ store.hasSong ? store.song.title : 'Choose a song' }}</p>
                        </div>
                    </div>
                    <div class="vibely-panel flex items-center gap-3 p-4">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand/10 text-sm font-black text-brand">02</span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">Step 2</p>
                            <p class="font-bold text-[var(--vibely-text)]">Customize your card</p>
                        </div>
                    </div>
                    <div class="vibely-panel flex items-center gap-3 p-4">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-sm font-black text-gray-500 dark:bg-white/10">03</span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-[var(--vibely-text-muted)]">Step 3</p>
                            <p class="font-bold text-[var(--vibely-text)]">Export and share</p>
                        </div>
                    </div>
                </div>

                <section
                    v-if="connectionReadiness.required"
                    class="vibely-panel mb-8 overflow-hidden"
                    aria-live="polite"
                >
                    <div class="flex flex-col gap-4 border-b border-gray-100 p-5 dark:border-forest-border sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-brand/10 text-lg text-brand">↗</span>
                            <div>
                                <h2 class="font-bold text-[var(--vibely-text)]">First-card connection check</h2>
                                <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                                    At least one song search provider must be reachable before your first card can be saved.
                                </p>
                            </div>
                        </div>
                        <span
                            class="self-start rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider sm:self-auto"
                            :class="isCheckingConnections
                                ? 'bg-blue-500/10 text-blue-700 dark:text-blue-300'
                                : connectionReadiness.ready
                                    ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                    : 'bg-amber-500/10 text-amber-700 dark:text-amber-300'"
                        >
                            {{ isCheckingConnections ? 'Checking' : connectionReadiness.ready ? 'Ready' : 'Action needed' }}
                        </span>
                    </div>

                    <div v-if="isCheckingConnections" class="p-5 text-sm text-[var(--vibely-text-muted)]" role="status">
                        Checking available song search providers...
                    </div>

                    <div v-else class="p-5">
                        <div v-if="Object.keys(connectionReadiness.providers).length" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div
                                v-for="(provider, key) in connectionReadiness.providers"
                                :key="key"
                                class="rounded-xl border border-gray-100 p-4 dark:border-forest-border"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="font-bold text-[var(--vibely-text)]">{{ provider.name }}</h3>
                                    <span
                                        class="rounded-full px-2 py-1 text-[10px] font-bold uppercase"
                                        :class="connectionStatusClasses(provider.status)"
                                    >
                                        {{ connectionStatusLabel(provider.status) }}
                                    </span>
                                </div>
                                <p class="mt-2 text-xs leading-relaxed text-[var(--vibely-text-muted)]">{{ provider.message }}</p>
                            </div>
                        </div>

                        <div
                            v-if="!connectionReadiness.ready"
                            class="mt-4 rounded-xl border border-amber-500/20 bg-amber-500/5 p-4"
                            role="alert"
                        >
                            <h3 class="font-bold text-[var(--vibely-text)]">
                                {{ connectionReadiness.message || 'No song search provider is ready.' }}
                            </h3>
                            <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                                Fix one of the options below, then recheck. AI captions and personal Spotify sign-in are not required to create a card.
                            </p>
                            <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-[var(--vibely-text-muted)]">
                                <li v-for="(direction, index) in connectionReadiness.directions" :key="index">
                                    {{ direction }}
                                </li>
                            </ol>
                            <a
                                href="https://developer.spotify.com/dashboard"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="mt-4 inline-flex text-sm font-bold text-brand hover:text-brand-hover"
                            >
                                Open Spotify Developer Dashboard →
                            </a>
                            <button
                                type="button"
                                :disabled="isCheckingConnections"
                                class="vibely-secondary-button mt-4 w-full sm:ml-4 sm:mt-0 sm:w-auto"
                                @click="checkConnections"
                            >
                                Recheck connections
                            </button>
                        </div>

                        <p v-else class="mt-4 text-sm text-emerald-700 dark:text-emerald-300">
                            A song search provider is responding. Optional AI services can still be unavailable; captions have a fallback.
                        </p>
                    </div>
                </section>

                <div
                    v-if="!store.hasSong"
                    class="vibely-panel mb-8 flex flex-col gap-4 border-brand/20 p-5 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <h2 class="font-bold text-[var(--vibely-text)]">Choose a track to get started</h2>
                        <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">
                            Search for a song first; its details will fill the preview and card editor.
                        </p>
                    </div>
                    <Link :href="route('user.search')" class="vibely-primary-button whitespace-nowrap">
                        Search songs
                    </Link>
                </div>

                <div class="flex flex-col lg:flex-row gap-8">
                    
                    <!-- Left: Editor Controls -->
                    <div class="w-full lg:w-1/2 vibely-panel p-6">
                        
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
                                        class="text-xs font-bold py-1 px-3 rounded-full flex items-center gap-1 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                        :class="aiCaptionLocked ? 'text-amber-700 dark:text-amber-300 bg-amber-500/15 hover:bg-amber-500/25' : 'text-brand bg-brand/10 hover:bg-brand/20'"
                                        :title="aiCaptionLocked ? 'AI captions require Premium — click to insert a free fallback caption' : 'Generate an AI caption'"
                                    >
                                        <span v-if="isGeneratingCaption" class="animate-spin">⏳</span>
                                        <span v-else-if="aiCaptionLocked">🔒</span>
                                        <span v-else>✨</span>
                                        {{ aiCaptionLocked ? 'Fallback Caption' : 'AI Write' }}
                                    </button>
                                </div>
                            </div>
                            <div v-if="aiCaptionLocked" class="mb-2 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-amber-500/30 bg-amber-500/10 px-3 py-1.5 text-[11px] text-amber-800 dark:text-amber-200">
                                <span>AI captions are a Premium feature. Free accounts get starter fallback captions.</span>
                                <Link :href="route('user.upgrade')" class="font-bold underline">Upgrade</Link>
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
                        <div v-if="entitlement" class="mb-4 flex items-center justify-between rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] px-3 py-2 text-xs">
                            <span class="text-[var(--vibely-text-muted)]">
                                Daily cards today:
                                <strong class="text-[var(--vibely-text)]">{{ entitlement.daily_card_count }} / {{ entitlement.daily_card_limit }}</strong>
                                <span class="ml-1 uppercase text-[10px] font-bold">({{ entitlement.plan }})</span>
                            </span>
                            <Link v-if="!entitlement.is_premium" :href="route('user.upgrade')" class="font-bold text-brand hover:underline">
                                Raise limit →
                            </Link>
                        </div>

                        <AudioTrimmer 
                            v-if="store.hasSong"
                            :preview-url="store.song.previewUrl"
                            :has-song="store.hasSong"
                            :stem-locked="stemSplittingLocked"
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
                                :disabled="!canExport"
                                class="w-full flex items-center justify-center gap-2 bg-gray-900 dark:bg-blue-600 hover:bg-black dark:hover:bg-blue-500 text-white font-bold py-4 rounded-xl transition-all disabled:opacity-50 disabled:cursor-not-allowed shadow-lg hover:shadow-xl"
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
                            <Link :href="route('user.search')" class="font-bold underline hover:text-red-600">
                                Search songs
                            </Link>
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
