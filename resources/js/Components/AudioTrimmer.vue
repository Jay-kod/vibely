<script setup>
import { ref, watch, onBeforeUnmount, computed, nextTick } from 'vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    previewUrl: { type: String, default: '' },
    hasSong: { type: Boolean, default: false },
    stemLocked: { type: Boolean, default: false },
});

const emit = defineEmits(['clip-ready']);

// Audio state
const audioContext = ref(null);
const audioBuffer = ref(null);
const sourceNode = ref(null);
const isPlaying = ref(false);
const isLoading = ref(false);
const audioFileName = ref('');
const waveformCanvas = ref(null);
const error = ref('');

const audioSourceType = ref(null); // 'preview' or 'upload'
const originalFile = ref(null);

// Volume state
const masterVolume = ref(1.0);
const vocalVolume = ref(1.0);
const instVolume = ref(1.0);
const masterGainNode = ref(null);
const vocalGainNode = ref(null);
const instGainNode = ref(null);

watch(masterVolume, (v) => { if (masterGainNode.value) masterGainNode.value.gain.value = v; });
watch(vocalVolume, (v) => { if (vocalGainNode.value) vocalGainNode.value.gain.value = v; });
watch(instVolume, (v) => { if (instGainNode.value) instGainNode.value.gain.value = v; });

// Stems state
const isSplitting = ref(false);
const hasStems = ref(false);
const splitError = ref('');
const stemBuffers = ref({ vocals: null, bass: null, drums: null, other: null });
const activeSources = ref([]);

// Trim state
const clipStart = ref(0);
const clipEnd = ref(30);
const totalDuration = ref(0);
const isDragging = ref(null); // 'start', 'end', or null
const playbackProgress = ref(0);
let animationFrame = null;
let playStartedAt = 0;
let playOffset = 0;

const clipDuration = computed(() => {
    return Math.max(0, clipEnd.value - clipStart.value);
});

const formatTime = (seconds) => {
    const m = Math.floor(seconds / 60);
    const s = Math.floor(seconds % 60);
    return `${m}:${s.toString().padStart(2, '0')}`;
};

// Load audio from file upload
const handleFileUpload = async (event) => {
    const file = event.target.files[0];
    if (!file) return;
    
    error.value = '';
    isLoading.value = true;
    audioFileName.value = file.name;
    audioSourceType.value = 'upload';
    originalFile.value = file;
    hasStems.value = false;
    
    try {
        const arrayBuffer = await file.arrayBuffer();
        await decodeAudio(arrayBuffer);
    } catch (e) {
        error.value = 'Failed to load audio file. Try a different format (MP3, M4A, WAV).';
        console.error(e);
    } finally {
        isLoading.value = false;
    }
};

// Load audio from preview URL
const loadFromPreview = async () => {
    if (!props.previewUrl) return;
    
    error.value = '';
    isLoading.value = true;
    audioFileName.value = 'Song Preview';
    audioSourceType.value = 'preview';
    originalFile.value = null;
    hasStems.value = false;
    
    try {
        const response = await fetch(props.previewUrl);
        const arrayBuffer = await response.arrayBuffer();
        await decodeAudio(arrayBuffer);
    } catch (e) {
        error.value = 'Failed to load preview audio.';
        console.error(e);
    } finally {
        isLoading.value = false;
    }
};

// Decode audio buffer and draw waveform
const decodeAudio = async (arrayBuffer) => {
    if (!audioContext.value) {
        audioContext.value = new (window.AudioContext || window.webkitAudioContext)();
    }
    
    audioBuffer.value = await audioContext.value.decodeAudioData(arrayBuffer);
    totalDuration.value = audioBuffer.value.duration;
    
    // Set default clip: first 15 seconds or full duration
    clipStart.value = 0;
    clipEnd.value = Math.min(15, totalDuration.value);
    
    await nextTick(); // Ensure canvas is rendered before drawing
    drawWaveform();
    emitClip();
};

const splitStems = async () => {
    if (props.stemLocked) {
        splitError.value = 'AI audio stem splitting requires a Premium plan.';
        return;
    }
    if (isSplitting.value || !audioBuffer.value) return;
    
    isSplitting.value = true;
    splitError.value = '';
    hasStems.value = false;
    
    try {
        let audioFile = originalFile.value;
        if (audioSourceType.value === 'preview') {
            const response = await fetch(props.previewUrl);
            if (!response.ok) throw new Error('Failed to download the song preview.');
            const blob = await response.blob();
            const extension = blob.type.includes('wav') ? 'wav'
                : blob.type.includes('ogg') ? 'ogg'
                    : blob.type.includes('mpeg') ? 'mp3'
                        : 'm4a';
            audioFile = new File([blob], `song-preview.${extension}`, {
                type: blob.type || 'audio/mp4',
            });
        }

        if (!audioFile) {
            throw new Error('No audio source available to split.');
        }

        const formData = new FormData();
        formData.append('audio', audioFile, audioFile.name);
        const { data: job } = await axios.post(route('user.stems.split'), formData, {
            timeout: 30000,
        });

        let status = job;
        const deadline = Date.now() + 180000;
        while (['queued', 'processing'].includes(status.status)) {
            if (Date.now() >= deadline) {
                throw new Error('Stem separation is taking longer than expected. Please check again later.');
            }
            await new Promise(resolve => setTimeout(resolve, 2000));
            const { data } = await axios.get(job.status_url);
            status = data;
        }

        if (status.status !== 'succeeded' || !status.stems) {
            throw new Error(status.error || 'Stem separation returned no results.');
        }
        await loadStemsFromUrls(status.stems);
    } catch (e) {
        splitError.value = e.response?.data?.error || e.message;
        console.error(e);
    } finally {
        isSplitting.value = false;
    }
};

const loadStemsFromUrls = async (stems) => {
    const ctx = audioContext.value;
    const decodeStem = async (url) => {
        const response = await fetch(url);
        if (!response.ok) throw new Error('A separated stem could not be downloaded.');
        return await ctx.decodeAudioData(await response.arrayBuffer());
    };
    
    const [vocals, bass, drums, other] = await Promise.all([
        stems.vocals ? decodeStem(stems.vocals) : Promise.resolve(null),
        stems.bass ? decodeStem(stems.bass) : Promise.resolve(null),
        stems.drums ? decodeStem(stems.drums) : Promise.resolve(null),
        stems.other ? decodeStem(stems.other) : Promise.resolve(null),
    ]);
    
    stemBuffers.value = { vocals, bass, drums, other };
    hasStems.value = true;
    
    // Stop playback if currently playing to switch to stems
    if (isPlaying.value) {
        stopPlayback();
        playClip();
    }
    
    emitClip(); // Re-emit to ensure CardEditor gets the updated state
};

// Draw waveform on canvas
const drawWaveform = () => {
    const canvas = waveformCanvas.value;
    if (!canvas || !audioBuffer.value) return;
    
    const ctx = canvas.getContext('2d');
    const width = canvas.offsetWidth;
    const height = canvas.offsetHeight;
    canvas.width = width * 2; // retina
    canvas.height = height * 2;
    ctx.scale(2, 2);
    
    const data = audioBuffer.value.getChannelData(0);
    const step = Math.ceil(data.length / width);
    const amp = height / 2;
    
    // Clear
    ctx.clearRect(0, 0, width, height);
    
    // Draw full waveform (dimmed)
    ctx.lineWidth = 1;
    ctx.strokeStyle = 'rgba(255, 255, 255, 0.15)';
    ctx.beginPath();
    for (let i = 0; i < width; i++) {
        let min = 1.0, max = -1.0;
        for (let j = 0; j < step; j++) {
            const datum = data[(i * step) + j];
            if (datum < min) min = datum;
            if (datum > max) max = datum;
        }
        ctx.moveTo(i, (1 + min) * amp);
        ctx.lineTo(i, (1 + max) * amp);
    }
    ctx.stroke();
    
    // Draw selected region highlight
    const startX = (clipStart.value / totalDuration.value) * width;
    const endX = (clipEnd.value / totalDuration.value) * width;
    
    // Selected region background
    ctx.fillStyle = 'rgba(0, 207, 93, 0.1)';
    ctx.fillRect(startX, 0, endX - startX, height);
    
    // Draw selected waveform (bright)
    ctx.strokeStyle = '#00cf5d';
    ctx.lineWidth = 1;
    ctx.beginPath();
    for (let i = Math.floor(startX); i < Math.ceil(endX); i++) {
        let min = 1.0, max = -1.0;
        for (let j = 0; j < step; j++) {
            const idx = (i * step) + j;
            if (idx < data.length) {
                const datum = data[idx];
                if (datum < min) min = datum;
                if (datum > max) max = datum;
            }
        }
        ctx.moveTo(i, (1 + min) * amp);
        ctx.lineTo(i, (1 + max) * amp);
    }
    ctx.stroke();
    
    // Draw playback progress line
    if (isPlaying.value && playbackProgress.value > 0) {
        const progressX = (playbackProgress.value / totalDuration.value) * width;
        ctx.strokeStyle = '#ffffff';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(progressX, 0);
        ctx.lineTo(progressX, height);
        ctx.stroke();
    }
    
    // Draw start handle
    ctx.fillStyle = '#00cf5d';
    ctx.fillRect(startX - 2, 0, 4, height);
    // Start handle grip
    ctx.fillStyle = '#00cf5d';
    ctx.beginPath();
    ctx.moveTo(startX - 8, 0);
    ctx.lineTo(startX + 2, 0);
    ctx.lineTo(startX + 2, 16);
    ctx.lineTo(startX - 8, 16);
    ctx.closePath();
    ctx.fill();
    
    // Draw end handle
    ctx.fillStyle = '#00cf5d';
    ctx.fillRect(endX - 2, 0, 4, height);
    // End handle grip
    ctx.beginPath();
    ctx.moveTo(endX - 2, 0);
    ctx.lineTo(endX + 8, 0);
    ctx.lineTo(endX + 8, 16);
    ctx.lineTo(endX - 2, 16);
    ctx.closePath();
    ctx.fill();
};

// Mouse/touch interaction for dragging handles
const handlePointerDown = (e) => {
    const canvas = waveformCanvas.value;
    if (!canvas || !audioBuffer.value) return;
    
    const rect = canvas.getBoundingClientRect();
    const x = (e.clientX || e.touches?.[0]?.clientX) - rect.left;
    const width = rect.width;
    
    const startX = (clipStart.value / totalDuration.value) * width;
    const endX = (clipEnd.value / totalDuration.value) * width;
    
    // Check if near start or end handle (within 12px)
    if (Math.abs(x - startX) < 12) {
        isDragging.value = 'start';
    } else if (Math.abs(x - endX) < 12) {
        isDragging.value = 'end';
    } else if (x > startX && x < endX) {
        // Click inside region = seek playback position
        isDragging.value = 'seek';
    }
    
    if (isDragging.value) {
        e.preventDefault();
    }
};

const handlePointerMove = (e) => {
    if (!isDragging.value) return;
    
    const canvas = waveformCanvas.value;
    const rect = canvas.getBoundingClientRect();
    const x = (e.clientX || e.touches?.[0]?.clientX) - rect.left;
    const width = rect.width;
    const time = Math.max(0, Math.min(totalDuration.value, (x / width) * totalDuration.value));
    
    if (isDragging.value === 'start') {
        clipStart.value = Math.min(time, clipEnd.value - 1);
    } else if (isDragging.value === 'end') {
        clipEnd.value = Math.max(time, clipStart.value + 1);
    }
    
    drawWaveform();
};

const handlePointerUp = () => {
    if (isDragging.value) {
        emitClip();
        isDragging.value = null;
    }
};

// Play/Pause selected clip
const togglePlay = () => {
    if (isPlaying.value) {
        stopPlayback();
    } else {
        playClip();
    }
};

const playClip = () => {
    if (!audioBuffer.value || !audioContext.value) return;
    
    stopPlayback();
    
    const duration = clipEnd.value - clipStart.value;
    
    if (hasStems.value) {
        // Play Stems
        const vSource = audioContext.value.createBufferSource();
        vSource.buffer = stemBuffers.value.vocals;
        vocalGainNode.value = audioContext.value.createGain();
        vocalGainNode.value.gain.value = vocalVolume.value;
        vSource.connect(vocalGainNode.value);
        vocalGainNode.value.connect(audioContext.value.destination);
        
        const bSource = audioContext.value.createBufferSource();
        bSource.buffer = stemBuffers.value.bass;
        const dSource = audioContext.value.createBufferSource();
        dSource.buffer = stemBuffers.value.drums;
        const oSource = audioContext.value.createBufferSource();
        oSource.buffer = stemBuffers.value.other;
        
        instGainNode.value = audioContext.value.createGain();
        instGainNode.value.gain.value = instVolume.value;
        
        bSource.connect(instGainNode.value);
        dSource.connect(instGainNode.value);
        oSource.connect(instGainNode.value);
        instGainNode.value.connect(audioContext.value.destination);
        
        vSource.start(0, clipStart.value, duration);
        bSource.start(0, clipStart.value, duration);
        dSource.start(0, clipStart.value, duration);
        oSource.start(0, clipStart.value, duration);
        
        activeSources.value = [vSource, bSource, dSource, oSource];
        
        // Attach onended to just one source
        vSource.onended = onPlaybackEnded;
    } else {
        // Play Original
        const source = audioContext.value.createBufferSource();
        source.buffer = audioBuffer.value;
        masterGainNode.value = audioContext.value.createGain();
        masterGainNode.value.gain.value = masterVolume.value;
        source.connect(masterGainNode.value);
        masterGainNode.value.connect(audioContext.value.destination);
        
        source.start(0, clipStart.value, duration);
        activeSources.value = [source];
        source.onended = onPlaybackEnded;
    }
    
    isPlaying.value = true;
    playStartedAt = audioContext.value.currentTime;
    playOffset = clipStart.value;
    
    // Animate progress
    const animate = () => {
        const elapsed = audioContext.value.currentTime - playStartedAt;
        playbackProgress.value = playOffset + elapsed;
        
        if (playbackProgress.value >= clipEnd.value) {
            stopPlayback();
            return;
        }
        
        drawWaveform();
        animationFrame = requestAnimationFrame(animate);
    };
    animationFrame = requestAnimationFrame(animate);
};

const onPlaybackEnded = () => {
    if (!isPlaying.value) return; // Prevent double trigger if manually stopped
    isPlaying.value = false;
    playbackProgress.value = 0;
    if (animationFrame) cancelAnimationFrame(animationFrame);
    drawWaveform();
};

const stopPlayback = () => {
    activeSources.value.forEach(source => {
        try { source.stop(); } catch(e) {}
    });
    activeSources.value = [];
    isPlaying.value = false;
    playbackProgress.value = 0;
    if (animationFrame) {
        cancelAnimationFrame(animationFrame);
        animationFrame = null;
    }
    drawWaveform();
};

const emitClip = () => {
    emit('clip-ready', {
        buffer: audioBuffer.value,
        hasStems: hasStems.value,
        stemBuffers: stemBuffers.value,
        volumes: {
            master: masterVolume.value,
            vocal: vocalVolume.value,
            instrumental: instVolume.value
        },
        start: clipStart.value,
        end: clipEnd.value,
        duration: clipEnd.value - clipStart.value,
        context: audioContext.value,
    });
};

// Also emit on volume change so export uses the latest volumes
watch([masterVolume, vocalVolume, instVolume], () => {
    if (audioBuffer.value) emitClip();
});

// Remove loaded audio
const removeAudio = () => {
    stopPlayback();
    audioBuffer.value = null;
    audioFileName.value = '';
    totalDuration.value = 0;
    clipStart.value = 0;
    clipEnd.value = 30;
    error.value = '';
    emit('clip-ready', null);
    
    const canvas = waveformCanvas.value;
    if (canvas) {
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
    }
};

// Watchers
watch(() => props.previewUrl, (newUrl) => {
    if (newUrl && !audioBuffer.value) {
        // Auto-load preview if no audio loaded yet
    }
});

// Cleanup
onBeforeUnmount(() => {
    stopPlayback();
    if (audioContext.value) {
        audioContext.value.close();
    }
});

// Add global listeners for drag
if (typeof window !== 'undefined') {
    window.addEventListener('mousemove', handlePointerMove);
    window.addEventListener('mouseup', handlePointerUp);
    window.addEventListener('touchmove', handlePointerMove);
    window.addEventListener('touchend', handlePointerUp);
}

onBeforeUnmount(() => {
    window.removeEventListener('mousemove', handlePointerMove);
    window.removeEventListener('mouseup', handlePointerUp);
    window.removeEventListener('touchmove', handlePointerMove);
    window.removeEventListener('touchend', handlePointerUp);
});
</script>

<template>
    <div class="mb-6">
        <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-3">
            🎵 Audio Clip Editor
        </label>
        
        <!-- No audio loaded state -->
        <div v-if="!audioBuffer && !isLoading" class="space-y-3">
            <!-- Upload button -->
            <label class="flex flex-col items-center justify-center gap-1 w-full py-4 px-4 bg-brand/10 hover:bg-brand/20 text-brand font-semibold rounded-xl cursor-pointer transition-colors border-2 border-dashed border-brand/30 hover:border-brand/50">
                <div class="flex items-center gap-2 text-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                    </svg>
                    Upload Full Song (MP3/WAV)
                </div>
                <span class="text-[10px] font-normal opacity-80 text-center">Bypass the 30-second API limit to choose any verse</span>
                <input 
                    type="file" 
                    accept="audio/*" 
                    class="hidden" 
                    @change="handleFileUpload" 
                />
            </label>
            
            <!-- Use preview URL -->
            <button 
                v-if="previewUrl"
                @click="loadFromPreview"
                class="flex items-center justify-center gap-2 w-full py-3 px-4 bg-gray-100 dark:bg-forest-dark hover:bg-gray-200 dark:hover:bg-forest-border text-gray-700 dark:text-gray-300 font-semibold text-sm rounded-xl transition-colors border border-gray-200 dark:border-forest-border"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z" clip-rule="evenodd" />
                </svg>
                Use Spotify's 30s Preview Instead
            </button>
        </div>
        
        <!-- Loading state -->
        <div v-if="isLoading" class="text-center py-6">
            <div class="text-2xl animate-bounce mb-2">🎶</div>
            <p class="text-sm text-gray-500 dark:text-gray-400">Loading audio waveform...</p>
        </div>
        
        <!-- Error state -->
        <div v-if="error" class="text-red-500 text-sm mt-2">{{ error }}</div>
        
        <!-- Waveform Editor (when audio is loaded) -->
        <div v-if="audioBuffer && !isLoading" class="space-y-3">
            <!-- File name and remove button -->
            <div class="flex items-center justify-between">
                <span class="text-xs text-gray-500 dark:text-gray-400 truncate flex-1">
                    📎 {{ audioFileName }}
                </span>
                <button 
                    @click="removeAudio" 
                    class="text-xs text-red-500 hover:text-red-400 font-semibold ml-2"
                >
                    ✕ Remove
                </button>
            </div>
            
            <!-- Waveform Canvas -->
            <div 
                class="relative bg-gray-900 dark:bg-forest-dark rounded-xl overflow-hidden cursor-col-resize border border-gray-700 dark:border-forest-border"
                style="height: 80px;"
            >
                <canvas 
                    ref="waveformCanvas" 
                    class="w-full h-full"
                    @mousedown="handlePointerDown"
                    @touchstart="handlePointerDown"
                ></canvas>
            </div>
            
            <!-- Controls Row -->
            <div class="flex items-center gap-3">
                <!-- Play/Pause Button -->
                <button 
                    @click="togglePlay"
                    class="flex items-center justify-center w-10 h-10 bg-brand hover:bg-brand/80 text-white rounded-full transition-colors shadow-md flex-shrink-0"
                >
                    <svg v-if="!isPlaying" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 ml-0.5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z" clip-rule="evenodd" />
                    </svg>
                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zM7 8a1 1 0 012 0v4a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v4a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                    </svg>
                </button>
                
                <!-- Clip Time Info -->
                <div class="flex-1 flex items-center gap-2">
                    <span class="text-xs font-mono text-brand">{{ formatTime(clipStart) }}</span>
                    <div class="flex-1 h-px bg-gray-600 dark:bg-forest-border"></div>
                    <span class="text-xs font-mono text-brand">{{ formatTime(clipEnd) }}</span>
                </div>
                
                <!-- Duration Badge -->
                <span class="text-xs font-bold bg-brand/10 text-brand py-1 px-2.5 rounded-full">
                    {{ clipDuration.toFixed(1) }}s
                </span>
            </div>

            <!-- Volume & Stem Controls -->
            <div class="bg-gray-100 dark:bg-forest-dark p-3 rounded-xl border border-gray-200 dark:border-forest-border space-y-4">
                
                <!-- Basic Volume (If no stems) -->
                <div v-if="!hasStems" class="flex items-center gap-3">
                    <label class="text-xs font-bold text-gray-500 uppercase tracking-widest w-16">Volume</label>
                    <input type="range" v-model.number="masterVolume" min="0" max="2" step="0.05" class="flex-1 h-1.5 bg-gray-300 dark:bg-gray-700 rounded-lg appearance-none cursor-pointer accent-brand">
                    
                    <Link
                        v-if="stemLocked"
                        :href="route('user.upgrade')"
                        class="text-xs font-bold bg-amber-500/20 text-amber-800 dark:text-amber-200 border border-amber-500/40 hover:bg-amber-500/30 py-1.5 px-3 rounded-lg transition-colors flex items-center gap-1"
                        title="AI stem splitting requires Premium"
                    >
                        🔒 AI Split (Premium)
                    </Link>
                    <button 
                        v-else
                        @click="splitStems" 
                        :disabled="isSplitting"
                        class="text-xs font-bold bg-purple-500 hover:bg-purple-600 text-white py-1.5 px-3 rounded-lg shadow-sm transition-colors disabled:opacity-50 flex items-center gap-1"
                        title="Isolate Vocals and Instruments (Requires API Key)"
                    >
                        <span v-if="isSplitting" class="animate-spin">⏳</span>
                        <span v-else>✨</span>
                        {{ isSplitting ? 'Splitting...' : 'AI Split' }}
                    </button>
                </div>
                
                <!-- Stem error -->
                <div v-if="splitError" class="text-red-500 text-xs font-medium">{{ splitError }}</div>
                
                <!-- Stem Volumes (If stems exist) -->
                <div v-if="hasStems" class="space-y-3">
                    <div class="flex justify-between items-center mb-1">
                        <span class="text-xs font-bold text-purple-500 uppercase tracking-widest flex items-center gap-1">
                            <span>✨</span> AI Multi-Track Enabled
                        </span>
                    </div>
                    
                    <!-- Vocals Volume -->
                    <div class="flex items-center gap-3">
                        <label class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest w-16">Vocals</label>
                        <input type="range" v-model.number="vocalVolume" min="0" max="2" step="0.05" class="flex-1 h-1.5 bg-gray-300 dark:bg-gray-700 rounded-lg appearance-none cursor-pointer accent-purple-500">
                    </div>
                    
                    <!-- Instrumental Volume -->
                    <div class="flex items-center gap-3">
                        <label class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest w-16">Music</label>
                        <input type="range" v-model.number="instVolume" min="0" max="2" step="0.05" class="flex-1 h-1.5 bg-gray-300 dark:bg-gray-700 rounded-lg appearance-none cursor-pointer accent-purple-500">
                    </div>
                </div>
                
            </div>
            
            <!-- Hint -->
            <p class="text-[10px] text-gray-500 dark:text-gray-400 text-center uppercase tracking-wide font-medium">
                Drag the green handles to trim the audio clip.
            </p>
        </div>
    </div>
</template>
