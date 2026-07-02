import { defineStore } from 'pinia';

export const useCardStore = defineStore('card', {
    state: () => ({
        // Song data from search
        song: {
            title: '',
            artist: '',
            album: '',
            albumArt: '',
            releaseYear: null,
            genre: '',
            duration: '',
            recordLabel: '',
            bpm: '',
            bpmEstimated: false,
            musicalKey: '',
            keyEstimated: false,
            streamCount: null,
            chartPosition: '',
            previewUrl: '',
            plainLyrics: null,
            syncedLyrics: null,
        },

        // Card design settings
        platform: 'tiktok',
        theme: 'dark_wave',
        caption: '',
        captionIsAi: false,
        statsVisible: true,
        showLyrics: false,
        accentColor: null,
        customImage: null,
        overlayOpacity: 50, // 0-100 percent

        // Search state
        searchQuery: '',
        searchResults: [],
        isSearching: false,
        recentSearches: [],

        // Export state
        isExporting: false,
    }),

    getters: {
        /**
         * Returns the correct pixel dimensions for the selected platform
         */
        platformDimensions: (state) => {
            const dimensions = {
                tiktok: { width: 1080, height: 1920, ratio: '9:16', label: 'TikTok' },
                instagram: { width: 1080, height: 1080, ratio: '1:1', label: 'Instagram' },
                youtube: { width: 1280, height: 720, ratio: '16:9', label: 'YouTube' },
                twitter: { width: 1280, height: 720, ratio: '16:9', label: 'X / Twitter' },
                whatsapp: { width: 1080, height: 1080, ratio: '1:1', label: 'WhatsApp' },
            };
            return dimensions[state.platform] || dimensions.tiktok;
        },

        /**
         * Returns the platform-specific accent colour
         */
        platformAccentColor: (state) => {
            if (state.accentColor) return state.accentColor;
            const colors = {
                tiktok: '#00f2ea',
                instagram: '#e1306c',
                youtube: '#ff0000',
                twitter: '#1da1f2',
                whatsapp: '#25d366',
            };
            return colors[state.platform] || '#00f2ea';
        },

        /**
         * Formats duration from ms to mm:ss
         */
        formattedDuration: (state) => {
            if (!state.song.duration) return '';
            const ms = parseInt(state.song.duration);
            if (isNaN(ms)) return state.song.duration;
            const minutes = Math.floor(ms / 60000);
            const seconds = Math.floor((ms % 60000) / 1000);
            return `${minutes}:${seconds.toString().padStart(2, '0')}`;
        },

        /**
         * Formats stream count with K/M suffix
         */
        formattedStreams: (state) => {
            const count = state.song.streamCount;
            if (!count) return '';
            if (count >= 1_000_000_000) return `${(count / 1_000_000_000).toFixed(1)}B`;
            if (count >= 1_000_000) return `${(count / 1_000_000).toFixed(1)}M`;
            if (count >= 1_000) return `${(count / 1_000).toFixed(1)}K`;
            return count.toString();
        },

        hasSong: (state) => !!state.song.title,
        
        displayImage: (state) => state.customImage || state.song.albumArt,
    },

    actions: {
        setSong(songData) {
            this.song = { ...this.song, ...songData };
            this.customImage = null; // Reset custom image on new song search
        },

        setPlatform(platform) {
            this.platform = platform;
        },

        setTheme(theme) {
            this.theme = theme;
        },

        setCaption(caption, isAi = false) {
            this.caption = caption;
            this.captionIsAi = isAi;
        },

        setCustomImage(base64Image) {
            this.customImage = base64Image;
        },

        toggleStats() {
            this.statsVisible = !this.statsVisible;
        },

        toggleLyrics() {
            this.showLyrics = !this.showLyrics;
        },

        setAccentColor(color) {
            this.accentColor = color;
        },

        addRecentSearch(query) {
            this.recentSearches = [
                query,
                ...this.recentSearches.filter((s) => s !== query),
            ].slice(0, 10);
        },

        resetCard() {
            this.song = {
                title: '',
                artist: '',
                album: '',
                albumArt: '',
                releaseYear: null,
                genre: '',
                duration: '',
                recordLabel: '',
                bpm: '',
                bpmEstimated: false,
                musicalKey: '',
                keyEstimated: false,
                streamCount: null,
                listenerCount: null,
                chartPosition: '',
                previewUrl: '',
                plainLyrics: null,
                syncedLyrics: null,
            };
            this.caption = '';
            this.captionIsAi = false;
            this.statsVisible = true;
            this.showLyrics = false;
            this.accentColor = null;
            this.overlayOpacity = 50;
        },
    },
});
