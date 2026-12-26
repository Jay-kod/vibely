<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PremiumLockNotice from '@/Components/PremiumLockNotice.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref, watch } from 'vue';
import { confirmAction } from '@/Composables/useActionAlerts';

const props = defineProps({
    connection: Object,
    profile: Object,
    playlists: Array,
    shared_workspaces: Array,
    album_aliases: Object,
});

const page = usePage();
const bulkLocked = computed(() => page.props.auth?.entitlement?.features?.spotify_bulk === false);

const form = useForm({
    name: '',
    description: '',
    public: false,
    approved: false,
});

const createPlaylist = () => form.post(route('user.spotify.playlists.store'), {
    preserveScroll: true,
    onSuccess: () => form.reset(),
});

const queueCreatePlaylist = () => {
    if (!form.name.trim() || !form.approved) return;
    queueSpotifyOperation('playlist.create', {
        name: form.name,
        description: form.description,
        public: form.public,
    });
};

const queueCreateFromSource = () => {
    if (!generatedPlaylist.value.name.trim() || !generatedPlaylist.value.approved) return;
    queueSpotifyOperation('playlist.create_from_source', {
        name: generatedPlaylist.value.name.trim(),
        source: generatedPlaylist.value.source,
        time_range: generatedPlaylist.value.time_range,
        public: generatedPlaylist.value.public,
    });
};

const selectedPlaylist = ref(null);
const likedSongsSelected = ref(false);
const playlistDetail = ref(null);
const detailLoading = ref(false);
const trackFilterText = ref('');
const trackFilterArtist = ref('');
const trackFilterAlbum = ref('');
const trackFilterGenre = ref('');
const selectedTrackPositions = ref([]);
const editForm = useForm({
    name: '',
    description: '',
    public: false,
    approved: false,
});
const trackQuery = ref('');
const trackResults = ref([]);
const trackSearchLoading = ref(false);
const duplicateResult = ref(null);
const duplicateLoading = ref(false);
const duplicateApproved = ref(false);
const duplicateForm = useForm({
    name: '',
    approved: false,
});
const spotifyQueueLoading = ref(false);
const spotifyQueueRequestId = ref('');
const spotifyQueueStatus = ref('');
const spotifyQueueError = ref('');
const spotifyQueueResourceId = ref('');
const spotifyQueueVisible = ref(false);
const spotifyQueueOperation = ref('');
const spotifyQueuePlaylistName = ref('');
const spotifyQueueTrackCount = ref(0);
const spotifyQueueResult = ref(null);
const spotifyQueueIsPlaylistCreation = computed(() => spotifyQueueOperation.value.startsWith('playlist.create'));
const spotifyQueueProgress = computed(() => {
    if (spotifyQueueStatus.value === 'completed') return 100;
    const progress = Number(spotifyQueueResult.value?.progress);
    return Number.isFinite(progress) ? Math.min(100, Math.max(0, progress)) : null;
});
const spotifyQueuePlaylistUrl = computed(() => spotifyQueueResourceId.value
    ? `https://open.spotify.com/playlist/${encodeURIComponent(spotifyQueueResourceId.value)}`
    : '');
const spotifyQueueIsActive = computed(() => ['starting', 'queued', 'processing'].includes(spotifyQueueStatus.value));
const spotifyQueueTitle = computed(() => {
    const subject = spotifyQueueIsPlaylistCreation.value ? 'playlist' : 'playlist update';
    if (spotifyQueueStatus.value === 'completed') return spotifyQueueIsPlaylistCreation.value ? 'Playlist created' : 'Playlist update complete';
    if (spotifyQueueStatus.value === 'failed') return `${subject.charAt(0).toUpperCase()}${subject.slice(1)} failed`;
    if (spotifyQueueStatus.value === 'starting') return `Starting ${subject}`;
    if (spotifyQueueStatus.value === 'queued') return `${subject.charAt(0).toUpperCase()}${subject.slice(1)} started`;
    return spotifyQueueIsPlaylistCreation.value ? 'Creating your Spotify playlist' : 'Updating your Spotify playlist';
});
const spotifyQueueMessage = computed(() => {
    if (spotifyQueueStatus.value === 'failed') return spotifyQueueError.value;
    if (spotifyQueueStatus.value === 'completed') {
        if (!spotifyQueueIsPlaylistCreation.value) return 'Your Spotify playlist has been updated.';
        const trackCount = spotifyQueueResult.value?.track_count ?? spotifyQueueTrackCount.value;
        return trackCount
            ? `Your playlist is ready with ${trackCount} song${trackCount === 1 ? '' : 's'}.`
            : 'Your playlist is ready in Spotify.';
    }
    if (spotifyQueueStatus.value === 'starting') return 'Sending your request to Spotify…';
    if (spotifyQueueStatus.value === 'queued') return 'Your request has started and is waiting for Spotify to process it.';
    return spotifyQueueResult.value?.progress_message || 'Spotify is working on your playlist now.';
});
const likedTracks = ref([]);
const likedTracksOffset = ref(0);
const likedTracksTotal = ref(null);
const likedTracksLoading = ref(false);
const likedTracksError = ref('');
const likedTrackSearch = ref('');
const likedTrackSort = ref('date_desc');
const selectedLikedTrackUris = ref([]);
const showLikedPlaylistForm = ref(false);
const likedPlaylistName = ref('Liked Songs Mix');
const likedPlaylistPublic = ref(false);
const likedPlaylistApproved = ref(false);
const generatedPlaylist = ref({
    name: 'Top Tracks Mix',
    source: 'top_tracks',
    time_range: 'medium_term',
    public: false,
    approved: false,
});
const albumAliases = ref({ ...props.album_aliases });
const selectedAlbumId = ref('');
const albumAliasDraft = ref('');
const aliasSaving = ref(false);
const aliasError = ref('');

const playlistItems = computed(() => playlistDetail.value?.tracks?.items || []);
const filteredPlaylistItems = computed(() => {
    const query = trackFilterText.value.trim().toLowerCase();

    return playlistItems.value
        .map((item, index) => ({ item, index }))
        .filter(({ item }) => {
            const track = item.track || {};
            const artists = (track.artists || []).map((artist) => artist.name).join(', ');
            const album = track.album?.name || '';
            const genres = (track.genres || []).join(' ');
            const searchable = `${track.name || ''} ${artists} ${album} ${albumName(track.album)} ${genres}`.toLowerCase();

            return (!query || searchable.includes(query))
                && (!trackFilterArtist.value || (track.artists || []).some((artist) => artist.name === trackFilterArtist.value))
                && (!trackFilterAlbum.value || item.track?.album?.id === trackFilterAlbum.value)
                && (!trackFilterGenre.value || (track.genres || []).includes(trackFilterGenre.value));
        });
});
const filteredLikedTracks = computed(() => {
    const query = likedTrackSearch.value.trim().toLowerCase();
    const tracks = likedTracks.value.filter((track) => {
        if (!query) return true;
        const searchable = `${track.name || ''} ${(track.artists || []).map((artist) => artist.name).join(' ')} ${track.album?.name || ''}`.toLowerCase();
        return searchable.includes(query);
    });

    return tracks.sort((a, b) => {
        if (likedTrackSort.value === 'artist_asc' || likedTrackSort.value === 'artist_desc') {
            const artistA = a.artists?.[0]?.name || '';
            const artistB = b.artists?.[0]?.name || '';
            const artistOrder = artistA.localeCompare(artistB, undefined, { sensitivity: 'base' });
            if (artistOrder) return likedTrackSort.value === 'artist_asc' ? artistOrder : -artistOrder;
        }

        const dateA = Date.parse(a.added_at || '');
        const dateB = Date.parse(b.added_at || '');
        const hasDateA = Number.isFinite(dateA);
        const hasDateB = Number.isFinite(dateB);
        if (hasDateA !== hasDateB) return hasDateA ? -1 : 1;
        if (!hasDateA) return 0;

        const dateDirection = likedTrackSort.value === 'date_asc' ? 1 : -1;
        return (dateA - dateB) * dateDirection;
    });
});
const canSelectAllFilteredLikedTracks = computed(() => filteredLikedTracks.value.length <= 10000);
const trackArtists = computed(() => [...new Set(
    playlistItems.value.flatMap((item) => (item.track?.artists || []).map((artist) => artist.name).filter(Boolean))
)].sort((a, b) => a.localeCompare(b)));
const trackAlbums = computed(() => {
    const albums = new Map();
    playlistItems.value.forEach((item) => {
        const album = item.track?.album;
        if (album?.id && album.name) albums.set(album.id, album);
    });
    return [...albums.values()].sort((a, b) => a.name.localeCompare(b.name));
});
const trackGenres = computed(() => [...new Set(
    playlistItems.value.flatMap((item) => item.track?.genres || [])
)].sort((a, b) => a.localeCompare(b)));

watch(selectedAlbumId, (albumId) => {
    albumAliasDraft.value = albumAliases.value[albumId] || '';
    aliasError.value = '';
});

const albumName = (album) => {
    if (!album) return '';
    return albumAliases.value[album.id] || album.name || '';
};

const saveAlbumAlias = async () => {
    const album = trackAlbums.value.find((entry) => entry.id === selectedAlbumId.value);
    if (!album || !albumAliasDraft.value.trim()) return;

    aliasSaving.value = true;
    aliasError.value = '';
    try {
        const response = await axios.put(route('user.spotify.albums.alias.update', album.id), {
            album_name: album.name,
            alias_name: albumAliasDraft.value.trim(),
        });
        albumAliases.value = {
            ...albumAliases.value,
            [album.id]: response.data.alias_name,
        };
    } catch (error) {
        aliasError.value = error.response?.data?.message || 'Could not save this private album name.';
    } finally {
        aliasSaving.value = false;
    }
};

const clearAlbumAlias = async () => {
    if (!selectedAlbumId.value || !albumAliases.value[selectedAlbumId.value]) return;

    aliasSaving.value = true;
    aliasError.value = '';
    try {
        await axios.delete(route('user.spotify.albums.alias.destroy', selectedAlbumId.value));
        const updatedAliases = { ...albumAliases.value };
        delete updatedAliases[selectedAlbumId.value];
        albumAliases.value = updatedAliases;
        albumAliasDraft.value = '';
    } catch (error) {
        aliasError.value = error.response?.data?.message || 'Could not restore the Spotify album name.';
    } finally {
        aliasSaving.value = false;
    }
};

const disconnectSpotify = async () => {
    const confirmed = await confirmAction({
        title: 'Disconnect Spotify account?',
        message: 'This removes the local connection and revokes all workspace sharing associations. Spotify operations will stop until a new account is connected.',
        confirmLabel: 'Disconnect Spotify',
    });
    if (!confirmed) return;

    router.post(route('user.spotify.disconnect'), {
        confirmed: true,
    }, {
        preserveScroll: true,
    });
};

const pollSpotifyQueue = async (requestId, onCompleted = null) => {
    if (!requestId) return;
    try {
        const response = await axios.get(route('user.spotify.request-status', requestId));
        spotifyQueueStatus.value = response.data.status;
        spotifyQueueResourceId.value = response.data.spotify_resource_id || '';
        spotifyQueueError.value = response.data.error || '';
        spotifyQueueResult.value = response.data.result || null;

        if (response.data.status === 'queued' || response.data.status === 'processing') {
            window.setTimeout(() => pollSpotifyQueue(requestId, onCompleted), 1500);
            return;
        }

        spotifyQueueLoading.value = false;
        if (response.data.status === 'completed') {
            if (onCompleted) {
                onCompleted();
            } else {
                router.reload();
            }
        }
    } catch (error) {
        spotifyQueueLoading.value = false;
        spotifyQueueStatus.value = 'failed';
        spotifyQueueError.value = error.response?.data?.error || 'Could not read the queued Spotify operation.';
    }
};

const queueSpotifyOperation = async (operation, payload, spotifyResourceId = null, onCompleted = null) => {
    spotifyQueueVisible.value = true;
    spotifyQueueLoading.value = true;
    spotifyQueueStatus.value = 'starting';
    spotifyQueueOperation.value = operation;
    spotifyQueuePlaylistName.value = payload.name || '';
    spotifyQueueTrackCount.value = payload.selected_uris?.length || payload.uris?.length || 0;
    spotifyQueueResult.value = null;
    spotifyQueueRequestId.value = '';
    spotifyQueueError.value = '';
    spotifyQueueResourceId.value = '';
    try {
        const response = await axios.post(route('user.spotify.queue'), {
            operation,
            payload,
            spotify_resource_id: spotifyResourceId,
            workspace_id: null,
            approved: true,
        });
        spotifyQueueRequestId.value = response.data.request_id;
        spotifyQueueStatus.value = response.data.status || 'queued';
        pollSpotifyQueue(response.data.request_id, onCompleted);
    } catch (error) {
        spotifyQueueLoading.value = false;
        spotifyQueueStatus.value = 'failed';
        spotifyQueueError.value = error.response?.data?.error
            || error.response?.data?.message
            || 'Could not queue the Spotify operation.';
    }
};

const loadLikedTracks = async (reset = false, loadAll = false) => {
    if (likedTracksLoading.value || (!reset && likedTracksOffset.value === null)) return;

    const pageSize = 50;
    const concurrentPages = 4;
    const requestPage = (offset) => axios.get(route('user.spotify.liked-tracks'), {
        params: { limit: pageSize, offset },
    });
    const appendPage = (response) => {
        const tracks = (response.data.items || [])
            .map((item) => item.track ? { ...item.track, added_at: item.added_at } : null)
            .filter((track) => track?.uri);
        const knownUris = new Set(likedTracks.value.map((track) => track.uri));
        likedTracks.value = [
            ...likedTracks.value,
            ...tracks.filter((track) => !knownUris.has(track.uri)),
        ];
        likedTracksTotal.value = Number(response.data.total || 0);
        return response.data.next_offset ?? null;
    };

    const offset = reset ? 0 : likedTracksOffset.value;
    likedTracksLoading.value = true;
    likedTracksError.value = '';
    if (reset) {
        likedTracks.value = [];
        likedTracksOffset.value = 0;
        likedTracksTotal.value = null;
        selectedLikedTrackUris.value = [];
    }

    try {
        let nextOffset = appendPage(await requestPage(offset));
        if (loadAll && nextOffset !== null && nextOffset <= offset) {
            throw new Error('Spotify returned an invalid page while loading your saved songs.');
        }
        likedTracksOffset.value = nextOffset;

        while (loadAll && nextOffset !== null) {
            const pageOffsets = [];
            for (let index = 0; index < concurrentPages; index++) {
                const pageOffset = nextOffset + index * pageSize;
                if (pageOffset >= likedTracksTotal.value) break;
                pageOffsets.push(pageOffset);
            }
            if (!pageOffsets.length) {
                likedTracksOffset.value = null;
                break;
            }

            const pages = await Promise.all(pageOffsets.map(requestPage));
            for (let index = 0; index < pages.length; index++) {
                const pageNextOffset = appendPage(pages[index]);
                if (pageNextOffset !== null && pageNextOffset <= pageOffsets[index]) {
                    throw new Error('Spotify returned an invalid page while loading your saved songs.');
                }

                likedTracksOffset.value = pageNextOffset;
                nextOffset = pageNextOffset;
                if (pageNextOffset === null) break;
                if (index < pageOffsets.length - 1 && pageNextOffset !== pageOffsets[index + 1]) break;
            }
        }
    } catch (error) {
        likedTracksError.value = error.response?.data?.error
            || error.message
            || 'Could not load your Spotify Liked Songs.';
    } finally {
        likedTracksLoading.value = false;
    }
};

const openLikedSongs = async () => {
    likedSongsSelected.value = true;
    if (!likedTracksLoading.value && likedTracksOffset.value !== null) {
        await loadLikedTracks(likedTracks.value.length === 0, true);
    }
};

const selectAllFilteredLikedTracks = () => {
    if (likedTracksLoading.value || !canSelectAllFilteredLikedTracks.value) return;
    selectedLikedTrackUris.value = filteredLikedTracks.value.map((track) => track.uri);
};

const openPlaylist = async (playlist) => {
    likedSongsSelected.value = false;
    selectedPlaylist.value = playlist;
    detailLoading.value = true;
    selectedTrackPositions.value = [];
    trackFilterText.value = '';
    trackFilterArtist.value = '';
    trackFilterAlbum.value = '';
    trackFilterGenre.value = '';
    selectedAlbumId.value = '';
    try {
        const response = await axios.get(route('user.spotify.playlists.show', playlist.id));
        playlistDetail.value = response.data;
        editForm.name = response.data.name || playlist.name;
        editForm.description = response.data.description || '';
        editForm.public = Boolean(response.data.public);
        editForm.approved = false;
        duplicateForm.name = `${playlist.name} (Copy)`.slice(0, 100);
        duplicateForm.approved = false;
        if (!bulkLocked.value) {
            await detectDuplicates(playlist.id);
        } else {
            duplicateResult.value = null;
        }
    } catch (error) {
        playlistDetail.value = null;
    } finally {
        detailLoading.value = false;
    }
};

const updatePlaylist = () => {
    if (!selectedPlaylist.value) return;
    editForm.put(route('user.spotify.playlists.update', selectedPlaylist.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editForm.approved = false;
            openPlaylist(selectedPlaylist.value);
        },
    });
};

const queueUpdatePlaylist = () => {
    if (!selectedPlaylist.value || !editForm.approved) return;
    queueSpotifyOperation('playlist.update', {
        name: editForm.name,
        description: editForm.description,
        public: editForm.public,
    }, selectedPlaylist.value.id);
};

const searchTracks = async () => {
    if (trackQuery.value.trim().length < 2) {
        trackResults.value = [];
        return;
    }

    trackSearchLoading.value = true;
    try {
        const response = await axios.get(route('user.search.query'), {
            params: { q: trackQuery.value },
        });
        trackResults.value = (response.data.results || []).filter((track) => track.spotify_id);
    } catch (error) {
        trackResults.value = [];
    } finally {
        trackSearchLoading.value = false;
    }
};

const addTrack = async (track) => {
    if (!selectedPlaylist.value) return;
    const confirmed = await confirmAction({
        title: 'Add track to playlist?',
        message: `Add "${track.title}" to ${selectedPlaylist.value.name}?`,
        confirmLabel: 'Add track',
        tone: 'primary',
    });
    if (!confirmed) return;

    router.post(route('user.spotify.playlists.tracks.store', selectedPlaylist.value.id), {
        uris: [`spotify:track:${track.spotify_id}`],
        approved: true,
    }, {
        preserveScroll: true,
        onSuccess: () => openPlaylist(selectedPlaylist.value),
    });
};

const queueAddTrack = async (track) => {
    if (!selectedPlaylist.value) return;
    const confirmed = await confirmAction({
        title: 'Queue track addition?',
        message: `Queue "${track.title}" to be added to ${selectedPlaylist.value.name}?`,
        confirmLabel: 'Queue addition',
        tone: 'primary',
    });
    if (!confirmed) return;

    queueSpotifyOperation(
        'playlist.tracks.add',
        { uris: [`spotify:track:${track.spotify_id}`] },
        selectedPlaylist.value.id
    );
};

const isLikedTrackSelected = (track) => selectedLikedTrackUris.value.includes(track.uri);

const toggleLikedTrackSelection = (track) => {
    selectedLikedTrackUris.value = isLikedTrackSelected(track)
        ? selectedLikedTrackUris.value.filter((uri) => uri !== track.uri)
        : [...selectedLikedTrackUris.value, track.uri];
};

const refreshSelectedPlaylist = () => {
    const playlist = selectedPlaylist.value;
    router.reload({
        onSuccess: () => {
            if (playlist) openPlaylist(playlist);
        },
    });
};

const addLikedTrackToPlaylist = async (track) => {
    if (!selectedPlaylist.value) return;
    const confirmed = await confirmAction({
        title: 'Add liked song to playlist?',
        message: `Add "${track.name}" to ${selectedPlaylist.value.name}?`,
        confirmLabel: 'Add song',
        tone: 'primary',
    });
    if (!confirmed) return;

    router.post(route('user.spotify.playlists.tracks.store', selectedPlaylist.value.id), {
        uris: [track.uri],
        approved: true,
    }, {
        preserveScroll: true,
        onSuccess: () => openPlaylist(selectedPlaylist.value),
    });
};

const addSelectedLikedTracksToPlaylist = async () => {
    if (!selectedPlaylist.value || selectedLikedTrackUris.value.length === 0 || selectedLikedTrackUris.value.length > 100) return;
    const count = selectedLikedTrackUris.value.length;
    const confirmed = await confirmAction({
        title: 'Add selected liked songs?',
        message: `Add ${count} selected song${count === 1 ? '' : 's'} to ${selectedPlaylist.value.name}?`,
        confirmLabel: 'Add selected',
        tone: 'primary',
    });
    if (!confirmed) return;

    queueSpotifyOperation(
        'playlist.tracks.add',
        { uris: selectedLikedTrackUris.value },
        selectedPlaylist.value.id,
        refreshSelectedPlaylist
    );
};

const createPlaylistFromLikedTracks = async () => {
    const name = likedPlaylistName.value.trim();
    if (!name || selectedLikedTrackUris.value.length === 0 || !likedPlaylistApproved.value) return;
    const confirmed = await confirmAction({
        title: 'Create playlist from selected liked songs?',
        message: `Create "${name}" with ${selectedLikedTrackUris.value.length} selected song${selectedLikedTrackUris.value.length === 1 ? '' : 's'} in Spotify?`,
        confirmLabel: 'Create playlist',
        tone: 'primary',
    });
    if (!confirmed) return;

    showLikedPlaylistForm.value = false;
    queueSpotifyOperation('playlist.create_from_selection', {
        name,
        public: likedPlaylistPublic.value,
        selected_uris: selectedLikedTrackUris.value,
    }, null, () => {
        likedPlaylistApproved.value = false;
        selectedLikedTrackUris.value = [];
        router.reload();
    });
};

const removeTrack = async (item, position) => {
    if (!selectedPlaylist.value) return;
    const uri = item.track?.uri;
    const title = item.track?.name || 'this track';
    if (!uri) return;
    const confirmed = await confirmAction({
        title: 'Remove track from playlist?',
        message: `Remove "${title}" from ${selectedPlaylist.value.name}?`,
        confirmLabel: 'Remove track',
    });
    if (!confirmed) return;

    router.delete(route('user.spotify.playlists.tracks.destroy', selectedPlaylist.value.id), {
        data: {
            tracks: [{ uri, positions: [position] }],
            approved: true,
        },
        preserveScroll: true,
        onSuccess: () => openPlaylist(selectedPlaylist.value),
    });
};

const toggleTrackSelection = (position) => {
    selectedTrackPositions.value = selectedTrackPositions.value.includes(position)
        ? selectedTrackPositions.value.filter((selected) => selected !== position)
        : [...selectedTrackPositions.value, position];
};

const toggleVisibleTrackSelection = () => {
    const visiblePositions = filteredPlaylistItems.value.map(({ index }) => index);
    const allVisibleSelected = visiblePositions.length > 0
        && visiblePositions.every((position) => selectedTrackPositions.value.includes(position));

    selectedTrackPositions.value = allVisibleSelected
        ? selectedTrackPositions.value.filter((position) => !visiblePositions.includes(position))
        : [...new Set([...selectedTrackPositions.value, ...visiblePositions])];
};

const removeSelectedTracks = async () => {
    if (!selectedPlaylist.value || selectedTrackPositions.value.length === 0) return;

    const tracksByUri = new Map();
    selectedTrackPositions.value.forEach((position) => {
        const uri = playlistItems.value[position]?.track?.uri;
        if (!uri) return;
        if (!tracksByUri.has(uri)) tracksByUri.set(uri, []);
        tracksByUri.get(uri).push(position);
    });
    const tracks = [...tracksByUri.entries()].map(([uri, positions]) => ({ uri, positions }));
    if (!tracks.length) return;

    const confirmed = await confirmAction({
        title: 'Remove selected tracks?',
        message: `Remove ${selectedTrackPositions.value.length} selected track ${selectedTrackPositions.value.length === 1 ? 'entry' : 'entries'} from ${selectedPlaylist.value.name}?`,
        confirmLabel: 'Remove selected',
    });
    if (!confirmed) return;

    router.delete(route('user.spotify.playlists.tracks.destroy', selectedPlaylist.value.id), {
        data: { tracks, approved: true },
        preserveScroll: true,
        onSuccess: () => {
            selectedTrackPositions.value = [];
            openPlaylist(selectedPlaylist.value);
        },
    });
};

const queueRemoveTrack = async (item, position) => {
    if (!selectedPlaylist.value) return;
    const uri = item.track?.uri;
    const title = item.track?.name || 'this track';
    if (!uri) return;
    const confirmed = await confirmAction({
        title: 'Queue track removal?',
        message: `Queue "${title}" to be removed from ${selectedPlaylist.value.name}?`,
        confirmLabel: 'Queue removal',
    });
    if (!confirmed) return;

    queueSpotifyOperation(
        'playlist.tracks.remove',
        { tracks: [{ uri, positions: [position] }] },
        selectedPlaylist.value.id
    );
};

const reorderTrack = async (index, direction) => {
    if (!selectedPlaylist.value) return;
    const targetIndex = index + direction;
    const items = playlistDetail.value?.tracks?.items || [];
    if (targetIndex < 0 || targetIndex >= items.length) return;

    const title = items[index]?.track?.name || 'this track';
    const confirmed = await confirmAction({
        title: 'Change playlist track order?',
        message: `Move "${title}" ${direction < 0 ? 'up' : 'down'} in ${selectedPlaylist.value.name}?`,
        confirmLabel: 'Change order',
        tone: 'primary',
    });
    if (!confirmed) return;

    const insertBefore = direction < 0 ? targetIndex : targetIndex + 1;
    router.put(route('user.spotify.playlists.tracks.reorder', selectedPlaylist.value.id), {
        range_start: index,
        insert_before: insertBefore,
        approved: true,
    }, {
        preserveScroll: true,
        onSuccess: () => openPlaylist(selectedPlaylist.value),
    });
};

const detectDuplicates = async (playlistId = selectedPlaylist.value?.id) => {
    if (!playlistId) return;
    duplicateLoading.value = true;
    duplicateResult.value = null;
    duplicateApproved.value = false;
    try {
        const response = await axios.get(route('user.spotify.playlists.duplicates.show', playlistId));
        duplicateResult.value = response.data;
    } catch (error) {
        duplicateResult.value = { count: 0, duplicates: [], error: 'Duplicate detection is unavailable.' };
    } finally {
        duplicateLoading.value = false;
    }
};

const removeDuplicates = async () => {
    if (!selectedPlaylist.value || !duplicateApproved.value) return;
    const confirmed = await confirmAction({
        title: 'Remove duplicate tracks?',
        message: `This will remove ${duplicateResult.value?.count || 'all detected'} duplicate tracks from ${selectedPlaylist.value.name}.`,
        confirmLabel: 'Remove duplicates',
    });
    if (!confirmed) return;

    router.delete(route('user.spotify.playlists.duplicates.destroy', selectedPlaylist.value.id), {
        data: {
            approved: true,
        },
        preserveScroll: true,
        onSuccess: () => openPlaylist(selectedPlaylist.value),
    });
};

const duplicatePlaylist = () => {
    if (!selectedPlaylist.value || !duplicateForm.approved) return;
    duplicateForm.post(route('user.spotify.playlists.duplicate', selectedPlaylist.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            duplicateForm.reset();
            router.reload();
        },
    });
};
</script>

<template>
    <Head title="Spotify Studio" />
    <AuthenticatedLayout>
        <template #header>Spotify Studio</template>

        <div class="mx-auto max-w-7xl space-y-4 pb-8">
            <section class="vibely-panel p-4 sm:p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--vibely-primary)]">Connected account</p>
                        <h2 class="mt-1 text-lg font-black text-[var(--vibely-text)]">
                            {{ connection?.display_name || 'No Spotify account connected' }}
                        </h2>
                        <p v-if="connection" class="mt-1 text-xs text-[var(--vibely-text-muted)]">
                            {{ connection.product || 'Spotify account' }} · {{ connection.country || 'Country unavailable' }}
                        </p>
                        <p v-else class="mt-1 text-xs text-[var(--vibely-text-muted)]">
                            Connect one Spotify account to manage authorised playlists.
                        </p>
                    </div>
                    <div class="flex shrink-0 gap-2">
                        <a v-if="!connection" :href="route('user.spotify.connect')" class="vibely-primary-button min-h-9 px-3 py-1.5 text-xs">Connect Spotify</a>
                        <template v-else>
                            <button type="button" @click="router.post(route('user.spotify.refresh'))" class="rounded-lg border border-[var(--vibely-border)] px-3 py-1.5 text-xs font-bold">Refresh</button>
                            <button type="button" @click="disconnectSpotify" class="rounded-lg border border-red-400/60 px-3 py-1.5 text-xs font-bold text-red-500">Disconnect</button>
                        </template>
                    </div>
                </div>
            </section>

            <Transition name="spotify-queue-card">
                <section
                    v-if="spotifyQueueVisible"
                    role="status"
                    aria-live="polite"
                    class="vibely-panel fixed left-4 right-4 top-20 z-50 mx-auto w-auto max-w-md overflow-hidden rounded-2xl border p-0 shadow-2xl sm:left-auto sm:right-6 sm:top-24 sm:w-[26rem]"
                    :class="spotifyQueueStatus === 'completed'
                        ? 'border-emerald-500/30'
                        : spotifyQueueStatus === 'failed'
                            ? 'border-red-500/30'
                            : 'border-[var(--vibely-primary)]/30'"
                >
                    <div
                        class="flex items-start gap-3 border-b border-[var(--vibely-border)] px-4 py-4 sm:px-5"
                        :class="spotifyQueueStatus === 'completed'
                            ? 'bg-emerald-500/5'
                            : spotifyQueueStatus === 'failed'
                                ? 'bg-red-500/5'
                                : 'bg-[var(--vibely-primary)]/5'"
                    >
                        <div
                            class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
                            :class="spotifyQueueStatus === 'completed'
                                ? 'bg-emerald-500/10 text-emerald-500'
                                : spotifyQueueStatus === 'failed'
                                    ? 'bg-red-500/10 text-red-500'
                                    : 'bg-[var(--vibely-primary)]/10 text-[var(--vibely-primary)]'"
                        >
                            <span
                                v-if="spotifyQueueIsActive"
                                class="motion-safe:animate-spin h-4 w-4 rounded-full border-2 border-current border-t-transparent"
                                aria-hidden="true"
                            ></span>
                            <svg v-else-if="spotifyQueueStatus === 'completed'" class="h-5 w-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path d="m5 10 3.2 3.2L15.5 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <svg v-else-if="spotifyQueueStatus === 'failed'" class="h-5 w-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path d="M10 6v4m0 4h.01M17.3 10a7.3 7.3 0 1 1-14.6 0 7.3 7.3 0 0 1 14.6 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                            </svg>
                            <span v-else class="h-2 w-2 rounded-full bg-current" aria-hidden="true"></span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-black text-[var(--vibely-text)]">{{ spotifyQueueTitle }}</p>
                                <span
                                    class="rounded-full px-2 py-0.5 text-[9px] font-black uppercase tracking-wider"
                                    :class="spotifyQueueStatus === 'completed'
                                        ? 'bg-emerald-500/10 text-emerald-600'
                                        : spotifyQueueStatus === 'failed'
                                            ? 'bg-red-500/10 text-red-500'
                                            : 'bg-[var(--vibely-primary)]/10 text-[var(--vibely-primary)]'"
                                >
                                    {{ spotifyQueueStatus }}
                                </span>
                            </div>
                            <p v-if="spotifyQueuePlaylistName" class="mt-1 truncate text-xs font-semibold text-[var(--vibely-text-muted)]">
                                {{ spotifyQueuePlaylistName }}<span v-if="spotifyQueueTrackCount"> · {{ spotifyQueueTrackCount }} songs</span>
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="spotifyQueueVisible = false"
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[var(--vibely-text-muted)] transition hover:bg-[var(--vibely-surface-alt)] hover:text-[var(--vibely-text)]"
                            aria-label="Dismiss Spotify playlist status"
                            title="Dismiss"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path d="m5 5 10 10M15 5 5 15" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                            </svg>
                        </button>
                    </div>
                    <div class="px-4 py-3.5 sm:px-5">
                        <p class="text-xs leading-relaxed text-[var(--vibely-text-muted)]">{{ spotifyQueueMessage }}</p>
                        <div v-if="spotifyQueueIsActive" class="mt-3">
                            <div class="h-2 overflow-hidden rounded-full bg-[var(--vibely-border)]/60" role="progressbar" aria-label="Playlist creation progress" :aria-valuenow="spotifyQueueProgress" aria-valuemin="0" aria-valuemax="100">
                                <div
                                    v-if="spotifyQueueProgress !== null"
                                    class="h-full rounded-full bg-[var(--vibely-primary)] transition-[width] duration-500"
                                    :style="{ width: `${spotifyQueueProgress}%` }"
                                ></div>
                                <div v-else class="spotify-progress-indeterminate h-full rounded-full bg-[var(--vibely-primary)]"></div>
                            </div>
                            <p v-if="spotifyQueueProgress !== null" class="mt-1.5 text-right text-[10px] font-bold tabular-nums text-[var(--vibely-text-muted)]">
                                {{ spotifyQueueProgress }}% complete
                            </p>
                        </div>
                        <div v-if="spotifyQueuePlaylistUrl" class="mt-3 flex items-center justify-between gap-3">
                            <span v-if="spotifyQueueStatus === 'completed'" class="text-[11px] font-semibold text-emerald-600">Ready to listen</span>
                            <span v-else class="text-[11px] text-[var(--vibely-text-muted)]">Playlist created; review its contents</span>
                            <a
                                :href="spotifyQueuePlaylistUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-9 shrink-0 items-center gap-2 rounded-lg border border-[var(--vibely-border)] px-3 py-1.5 text-xs font-bold text-[var(--vibely-text)] transition hover:border-[var(--vibely-primary)] hover:text-[var(--vibely-primary)]"
                            >
                                Open in Spotify
                                <svg class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                    <path d="M9 2h5v5M14 2 7 9M12 9v4a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </section>
            </Transition>

            <div class="grid gap-4 md:grid-cols-[minmax(13rem,0.6fr)_minmax(0,2.4fr)]">
                <div class="grid gap-4 md:col-start-1 md:row-start-1 md:grid-cols-1">
                <section class="vibely-panel p-4 sm:p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-base font-black text-[var(--vibely-text)]">Your playlists</h3>
                            <p class="mt-0.5 text-xs text-[var(--vibely-text-muted)]">Select a playlist to manage it.</p>
                        </div>
                        <span class="rounded-full border border-[var(--vibely-border)] px-2.5 py-1 text-[11px] font-semibold tabular-nums text-[var(--vibely-text-muted)]">
                            {{ playlists.length }}
                        </span>
                    </div>
                    <div class="mt-3 space-y-2">
                        <a
                            v-if="!connection"
                            :href="route('user.spotify.connect')"
                            class="block w-full min-w-0 rounded-lg border border-[var(--vibely-primary)] bg-[var(--vibely-surface-alt)] px-3 py-2.5 text-left transition-colors hover:bg-[var(--vibely-surface)]"
                        >
                            <p class="truncate text-sm font-bold text-[var(--vibely-text)]">Liked Songs</p>
                            <p class="mt-1 text-[11px] text-[var(--vibely-text-muted)]">Connect Spotify to browse your saved songs</p>
                        </a>
                        <button
                            v-else
                            type="button"
                            @click="openLikedSongs"
                            class="block w-full min-w-0 rounded-lg border border-[var(--vibely-primary)] bg-[var(--vibely-surface-alt)] px-3 py-2.5 text-left transition-colors hover:bg-[var(--vibely-surface)]"
                        >
                            <p class="truncate text-sm font-bold text-[var(--vibely-text)]">Liked Songs</p>
                            <p class="mt-1 text-[11px] text-[var(--vibely-text-muted)]">
                                {{ likedTracksTotal !== null ? `${likedTracksTotal} songs · Spotify library` : 'Search and build from your saved songs' }}
                            </p>
                        </button>
                        <button
                            v-for="playlist in playlists"
                            :key="playlist.id"
                            type="button"
                            @click="openPlaylist(playlist)"
                            class="block w-full min-w-0 rounded-lg border px-3 py-2.5 text-left transition-colors hover:border-[var(--vibely-primary)] hover:bg-[var(--vibely-surface-alt)]"
                            :class="selectedPlaylist?.id === playlist.id ? 'border-[var(--vibely-primary)] bg-[var(--vibely-surface-alt)]' : 'border-[var(--vibely-border)]'"
                        >
                            <p class="truncate text-sm font-bold text-[var(--vibely-text)]">{{ playlist.name }}</p>
                            <p class="mt-1 text-[11px] text-[var(--vibely-text-muted)]">{{ playlist.tracks?.total ?? 0 }} tracks · {{ playlist.public ? 'Public' : 'Private' }}</p>
                        </button>
                        <p v-if="!playlists.length" class="rounded-lg border border-dashed border-[var(--vibely-border)] px-3 py-4 text-center text-xs text-[var(--vibely-text-muted)]">
                            No Spotify playlists are available yet.
                        </p>
                    </div>
                </section>

                <section class="vibely-panel p-4 sm:p-5">
                    <h3 class="text-base font-black text-[var(--vibely-text)]">Create playlist</h3>
                    <form class="mt-3 space-y-2.5" @submit.prevent="createPlaylist">
                        <input v-model="form.name" placeholder="Playlist name" required class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-sm text-[var(--vibely-text)]" />
                        <textarea v-model="form.description" rows="2" placeholder="Description" class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-sm text-[var(--vibely-text)]"></textarea>
                        <label class="flex items-center gap-2 text-xs text-[var(--vibely-text-muted)]">
                            <input v-model="form.public" type="checkbox" /> Public playlist
                        </label>
                        <label class="flex items-center gap-2 text-xs text-[var(--vibely-text-muted)]">
                            <input v-model="form.approved" type="checkbox" required /> I approve this Spotify playlist modification
                        </label>
                        <button :disabled="form.processing" class="vibely-primary-button min-h-10 w-full py-2 text-sm">Create in Spotify</button>
                        <button type="button" :disabled="bulkLocked || spotifyQueueLoading || !form.name || !form.approved" @click="queueCreatePlaylist" class="w-full rounded-lg border border-[var(--vibely-border)] py-2 text-xs font-bold text-[var(--vibely-text)] disabled:opacity-50">
                            {{ bulkLocked ? '🔒 Queue create operation (Premium)' : 'Queue create operation' }}
                        </button>
                    </form>
                </section>
            </div>

            <section v-if="connection" class="vibely-panel p-4 sm:p-5 row-start-3 md:col-span-2 md:row-start-2">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                    <div class="max-w-2xl">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--vibely-primary)]">Personal playlist builder</p>
                        <h3 class="mt-1 text-base font-black text-[var(--vibely-text)]">Build a Spotify playlist from your listening</h3>
                        <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">
                            Top Tracks are Spotify’s affinity ranking, not lifetime play counts. Liked Songs uses your Spotify library.
                            New access may require reconnecting Spotify.
                        </p>
                    </div>
                    <a :href="route('user.spotify.connect')" class="shrink-0 rounded-lg border border-[var(--vibely-border)] px-3 py-1.5 text-xs font-bold text-[var(--vibely-text)]">
                        Reconnect for library access
                    </a>
                </div>
                <PremiumLockNotice
                    v-if="bulkLocked"
                    class="mt-4"
                    title="Bulk playlist builder requires Premium"
                    description="Upgrade to Premium to generate playlists in bulk from Top Tracks or Liked Songs."
                />
                <form class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-5" @submit.prevent="queueCreateFromSource">
                    <input
                        v-model="generatedPlaylist.name"
                        required
                        maxlength="100"
                        placeholder="New playlist name"
                        class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-sm text-[var(--vibely-text)]"
                    />
                    <select v-model="generatedPlaylist.source" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-sm text-[var(--vibely-text)]">
                        <option value="top_tracks">My Top Tracks</option>
                        <option value="liked_tracks">My Liked Songs</option>
                    </select>
                    <select v-model="generatedPlaylist.time_range" :disabled="generatedPlaylist.source !== 'top_tracks'" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-sm text-[var(--vibely-text)] disabled:opacity-50">
                        <option value="short_term">About 4 weeks</option>
                        <option value="medium_term">About 6 months</option>
                        <option value="long_term">Long-term ranking</option>
                    </select>
                    <label class="flex items-center gap-2 rounded-lg border border-[var(--vibely-border)] px-3 py-2 text-xs text-[var(--vibely-text-muted)]">
                        <input v-model="generatedPlaylist.public" type="checkbox" /> Public playlist
                    </label>
                    <button
                        type="submit"
                        :disabled="spotifyQueueLoading || !generatedPlaylist.name.trim() || !generatedPlaylist.approved"
                        class="vibely-primary-button min-h-10 py-2 text-sm disabled:opacity-50"
                    >
                        Create in Spotify
                    </button>
                    <label class="flex items-center gap-2 text-xs text-[var(--vibely-text-muted)] sm:col-span-2 lg:col-span-5">
                        <input v-model="generatedPlaylist.approved" type="checkbox" required />
                        I approve creating this playlist and adding the selected Spotify tracks.
                    </label>
                </form>
            </section>

            <section v-if="connection && likedSongsSelected" class="vibely-panel min-w-0 p-4 sm:p-5 row-start-2 md:col-start-2 md:row-start-1">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="text-base font-black text-[var(--vibely-text)]">Your Liked Songs</h3>
                        <p v-if="likedTracksTotal !== null" class="mt-1 text-[11px] text-[var(--vibely-text-muted)]">
                            {{ likedTracksLoading ? 'Loading' : 'Loaded' }} {{ likedTracks.length }} of {{ likedTracksTotal }} saved songs.
                        </p>
                        <p v-else-if="likedTracksLoading" class="mt-1 text-[11px] text-[var(--vibely-text-muted)]">
                            Loading your saved songs...
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="loadLikedTracks(true, true)"
                        :disabled="likedTracksLoading"
                        class="self-start shrink-0 rounded-lg border border-[var(--vibely-border)] px-3 py-1.5 text-xs font-bold disabled:opacity-50"
                    >
                        {{ likedTracksLoading ? 'Loading…' : likedTracks.length ? 'Refresh songs' : 'Load liked songs' }}
                    </button>
                </div>

                <p v-if="likedTracksError" class="mt-3 text-xs text-red-500">
                    {{ likedTracksError }}
                    <a :href="route('user.spotify.connect')" class="ml-1 font-bold underline">Reconnect Spotify</a>
                </p>

                <p v-if="likedTracksLoading" class="mt-3 text-xs text-[var(--vibely-text-muted)]">
                    Loading your full saved library. Search and playlist actions will be available when loading finishes.
                </p>

                <div v-if="likedTracks.length && likedTracksOffset === null" class="mt-3 grid gap-2">
                    <input
                        v-model="likedTrackSearch"
                        type="search"
                        placeholder="Search all saved songs by title, artist or album"
                        class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-sm text-[var(--vibely-text)]"
                    />
                    <p v-if="selectedPlaylist" class="text-xs text-[var(--vibely-text-muted)]">
                        Adding to {{ selectedPlaylist.name }}
                    </p>
                    <label class="flex items-center gap-2 text-xs text-[var(--vibely-text-muted)]">
                        <span class="shrink-0">Sort by</span>
                        <select
                            v-model="likedTrackSort"
                            aria-label="Sort loaded liked songs"
                            class="min-w-0 flex-1 rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-sm text-[var(--vibely-text)]"
                        >
                            <option value="date_desc">Date added (newest first)</option>
                            <option value="date_asc">Date added (oldest first)</option>
                            <option value="artist_asc">Artist (A-Z)</option>
                            <option value="artist_desc">Artist (Z-A)</option>
                        </select>
                    </label>
                </div>

                <div v-if="likedTracks.length && likedTracksOffset === null" class="mt-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs text-[var(--vibely-text-muted)]">
                            {{ filteredLikedTracks.length }} {{ likedTrackSearch.trim() ? 'matching songs' : 'songs shown' }}
                        </p>
                        <button
                            type="button"
                            @click="selectAllFilteredLikedTracks"
                            :disabled="likedTracksLoading || !filteredLikedTracks.length || !canSelectAllFilteredLikedTracks"
                            class="rounded-lg border border-[var(--vibely-border)] px-2.5 py-1.5 text-xs font-bold disabled:opacity-50"
                        >
                            {{ likedTrackSearch.trim() ? 'Select all matches' : 'Select all loaded songs' }}
                        </button>
                    </div>
                    <div v-if="selectedLikedTrackUris.length" class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-bold text-[var(--vibely-text)]">{{ selectedLikedTrackUris.length }} selected</p>
                        <div class="flex flex-wrap gap-2">
                            <button
                                type="button"
                                @click="selectedLikedTrackUris = []; showLikedPlaylistForm = false"
                                :disabled="likedTracksLoading || !selectedLikedTrackUris.length"
                                class="rounded-lg border border-[var(--vibely-border)] px-2.5 py-1.5 text-xs font-bold disabled:opacity-50"
                            >
                                Clear selection
                            </button>
                            <button
                                type="button"
                                @click="showLikedPlaylistForm = !showLikedPlaylistForm"
                                :disabled="bulkLocked || spotifyQueueLoading || selectedLikedTrackUris.length > 10000"
                                :aria-expanded="showLikedPlaylistForm"
                                class="vibely-primary-button min-h-8 px-3 py-1.5 text-xs disabled:opacity-50"
                            >
                                {{ bulkLocked ? '🔒 Bulk playlist (Premium)' : (showLikedPlaylistForm ? 'Cancel playlist setup' : 'Create playlist from selection') }}
                            </button>
                            <button
                                type="button"
                                @click="addSelectedLikedTracksToPlaylist"
                                :disabled="bulkLocked || likedTracksLoading || !selectedPlaylist || !selectedLikedTrackUris.length || selectedLikedTrackUris.length > 100 || spotifyQueueLoading"
                                class="rounded-lg border border-[var(--vibely-border)] px-2.5 py-1.5 text-xs font-bold disabled:opacity-50"
                            >
                                {{ bulkLocked ? '🔒 Bulk add (Premium)' : 'Add selected to playlist' }}
                            </button>
                        </div>
                    </div>
                    <p v-if="selectedLikedTrackUris.length > 100" class="mt-2 text-xs text-amber-600">
                        Select 100 or fewer songs to add them to an existing playlist at once. You can still create a new playlist from the full selection.
                    </p>

                    <form
                        v-if="showLikedPlaylistForm && selectedLikedTrackUris.length"
                        class="mt-4 rounded-2xl border border-[var(--vibely-primary)]/25 bg-[var(--vibely-surface)] p-4 shadow-sm sm:p-5"
                        @submit.prevent="createPlaylistFromLikedTracks"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h4 class="text-sm font-black text-[var(--vibely-text)]">Create a new playlist</h4>
                                <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">
                                    Add all {{ selectedLikedTrackUris.length }} selected song{{ selectedLikedTrackUris.length === 1 ? '' : 's' }} to this playlist.
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full border border-[var(--vibely-border)] px-2.5 py-1 text-[11px] font-bold text-[var(--vibely-primary)]">
                                {{ selectedLikedTrackUris.length }} songs
                            </span>
                        </div>
                        <div class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(13rem,0.42fr)] sm:items-end">
                            <label class="block min-w-0">
                                <span class="mb-1.5 block text-[11px] font-bold uppercase tracking-wide text-[var(--vibely-text-muted)]">Playlist name</span>
                                <input
                                    v-model="likedPlaylistName"
                                    required
                                    maxlength="100"
                                    placeholder="New playlist name"
                                    class="w-full rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2.5 text-sm text-[var(--vibely-text)] placeholder:text-[var(--vibely-text-muted)]"
                                />
                            </label>
                            <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-[var(--vibely-border)] px-3 py-2.5 text-sm text-[var(--vibely-text)]">
                                <input v-model="likedPlaylistPublic" type="checkbox" class="h-4 w-4 accent-[var(--vibely-primary)]" />
                                <span>
                                    <span class="block font-bold">Public playlist</span>
                                    <span class="mt-0.5 block text-[11px] text-[var(--vibely-text-muted)]">Visible to everyone on Spotify</span>
                                </span>
                            </label>
                        </div>
                        <label class="mt-3 flex cursor-pointer items-start gap-3 rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] px-3 py-3">
                            <input v-model="likedPlaylistApproved" type="checkbox" required class="mt-0.5 h-4 w-4 shrink-0 accent-[var(--vibely-primary)]" />
                            <span>
                                <span class="block text-xs font-bold text-[var(--vibely-text)]">I approve creating this Spotify playlist</span>
                                <span class="mt-1 block text-[11px] leading-relaxed text-[var(--vibely-text-muted)]">
                                    Vibely will create a new playlist containing all {{ selectedLikedTrackUris.length }} selected songs.
                                </span>
                            </span>
                        </label>
                        <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                @click="showLikedPlaylistForm = false"
                                class="min-h-10 rounded-xl border border-[var(--vibely-border)] px-4 py-2 text-sm font-bold text-[var(--vibely-text-muted)] transition hover:text-[var(--vibely-text)]"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="likedTracksLoading || !selectedLikedTrackUris.length || selectedLikedTrackUris.length > 10000 || spotifyQueueLoading"
                                class="vibely-primary-button min-h-10 px-5 py-2 text-sm disabled:opacity-50"
                            >
                                Create playlist
                            </button>
                        </div>
                    </form>

                    <div v-if="filteredLikedTracks.length" class="mt-3 divide-y divide-[var(--vibely-border)] rounded-xl border border-[var(--vibely-border)]">
                        <article v-for="track in filteredLikedTracks" :key="track.uri" class="flex items-center gap-2 p-2">
                            <input
                                type="checkbox"
                                :checked="isLikedTrackSelected(track)"
                                @change="toggleLikedTrackSelection(track)"
                                :disabled="likedTracksLoading"
                                :aria-label="`Select ${track.name}`"
                            />
                            <img
                                v-if="track.album?.images?.length"
                                :src="track.album.images[track.album.images.length - 1].url"
                                loading="lazy"
                                class="h-9 w-9 shrink-0 rounded object-cover"
                                alt=""
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-bold text-[var(--vibely-text)]">{{ track.name }}</p>
                                <p class="truncate text-[11px] text-[var(--vibely-text-muted)]">
                                    {{ track.artists?.map((artist) => artist.name).join(', ') || 'Unknown artist' }}
                                    <span v-if="track.album?.name"> · {{ track.album.name }}</span>
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="addLikedTrackToPlaylist(track)"
                                :disabled="likedTracksLoading || !selectedPlaylist || spotifyQueueLoading"
                                class="shrink-0 rounded-lg border border-[var(--vibely-border)] px-2.5 py-1.5 text-xs font-bold disabled:opacity-50"
                            >
                                Add
                            </button>
                        </article>
                    </div>
                    <p v-else-if="likedTrackSearch" class="mt-3 text-xs text-[var(--vibely-text-muted)]">
                        No saved songs match that search.
                    </p>

                </div>

                <button
                    v-if="likedTracksOffset !== null && !likedTracksLoading"
                    type="button"
                    @click="loadLikedTracks(likedTracks.length === 0, true)"
                    class="mt-3 w-full rounded-lg border border-[var(--vibely-border)] py-2 text-xs font-bold"
                >
                    {{ likedTracksError ? 'Retry loading remaining songs' : 'Load remaining liked songs' }}
                </button>
                <p v-else-if="likedTracksOffset === null && !likedTracks.length && !likedTracksLoading && !likedTracksError" class="mt-3 text-xs text-[var(--vibely-text-muted)]">
                    No saved songs were found on this Spotify account.
                </p>
            </section>

            <section v-if="shared_workspaces.length" class="vibely-panel p-4 sm:p-5 row-start-5 md:col-span-2 md:row-start-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-black text-[var(--vibely-text)]">Workspace sharing</h3>
                    <div class="flex flex-wrap gap-2">
                        <span v-for="workspace in shared_workspaces" :key="workspace.id" class="rounded-full border border-[var(--vibely-border)] px-2.5 py-1 text-[11px] font-semibold" :class="workspace.shared ? 'text-[var(--vibely-primary)]' : 'text-[var(--vibely-text-muted)]'">
                        {{ workspace.name }} · {{ workspace.shared ? 'Shared' : 'Private' }}
                        </span>
                    </div>
                </div>
            </section>

            <section v-if="selectedPlaylist && !likedSongsSelected" class="vibely-panel p-4 sm:p-5 row-start-2 md:col-start-2 md:row-start-1">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--vibely-primary)]">Playlist details</p>
                        <h3 class="mt-0.5 text-lg font-black text-[var(--vibely-text)]">{{ selectedPlaylist.name }}</h3>
                    </div>
                    <button type="button" @click="selectedPlaylist = null; playlistDetail = null" class="rounded-lg border border-[var(--vibely-border)] px-2.5 py-1.5 text-xs font-bold text-[var(--vibely-text-muted)]">Close</button>
                </div>

                <div v-if="detailLoading" class="mt-4 text-sm text-[var(--vibely-text-muted)]">Loading playlist details…</div>

                <div v-else-if="playlistDetail" class="mt-4 grid gap-3 lg:grid-cols-2">
                    <form class="space-y-2.5 rounded-xl border border-[var(--vibely-border)] p-3 sm:p-4" @submit.prevent="updatePlaylist">
                        <h4 class="text-sm font-black text-[var(--vibely-text)]">Edit playlist</h4>
                        <input v-model="editForm.name" required maxlength="100" placeholder="Playlist name" class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-sm text-[var(--vibely-text)]" />
                        <textarea v-model="editForm.description" rows="2" maxlength="300" placeholder="Description" class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-sm text-[var(--vibely-text)]"></textarea>
                        <label class="flex items-center gap-2 text-xs text-[var(--vibely-text-muted)]">
                            <input v-model="editForm.public" type="checkbox" /> Public playlist
                        </label>
                        <label class="flex items-center gap-2 text-xs text-[var(--vibely-text-muted)]">
                            <input v-model="editForm.approved" type="checkbox" required /> I approve these Spotify changes
                        </label>
                        <button :disabled="editForm.processing" class="vibely-primary-button min-h-9 w-full py-1.5 text-sm">Save changes</button>
                        <button type="button" :disabled="bulkLocked || spotifyQueueLoading || !editForm.approved" @click="queueUpdatePlaylist" class="w-full rounded-lg border border-[var(--vibely-border)] py-1.5 text-xs font-bold text-[var(--vibely-text)] disabled:opacity-50">
                            {{ bulkLocked ? '🔒 Queue update (Premium)' : 'Queue update' }}
                        </button>
                    </form>

                    <div class="rounded-xl border border-[var(--vibely-border)] p-3 sm:p-4">
                        <h4 class="text-sm font-black text-[var(--vibely-text)]">Add tracks</h4>
                        <div class="mt-2">
                            <input v-model="trackQuery" @input="searchTracks" placeholder="Search for a track" class="w-full min-w-0 rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-sm text-[var(--vibely-text)]" />
                        </div>
                        <p v-if="trackSearchLoading" class="mt-2 text-xs text-[var(--vibely-text-muted)]">Searching…</p>
                        <div v-else-if="trackResults.length" class="mt-2 max-h-48 space-y-1.5 overflow-y-auto">
                            <div v-for="track in trackResults" :key="track.spotify_id" class="flex items-center gap-2 rounded-lg border border-[var(--vibely-border)] p-1.5">
                                <button type="button" @click="addTrack(track)" class="flex min-w-0 flex-1 items-center gap-3 text-left">
                                    <img v-if="track.album_art" :src="track.album_art" class="h-8 w-8 rounded object-cover" alt="" />
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-bold text-[var(--vibely-text)]">{{ track.title }}</p>
                                        <p class="truncate text-[11px] text-[var(--vibely-text-muted)]">{{ track.artist }}</p>
                                    </div>
                                </button>
                                <button type="button" :disabled="bulkLocked || spotifyQueueLoading" @click="queueAddTrack(track)" class="shrink-0 rounded-lg border border-[var(--vibely-border)] px-2 py-1 text-[11px] font-bold disabled:opacity-50">{{ bulkLocked ? '🔒' : 'Queue' }}</button>
                            </div>
                        </div>
                        <p v-else-if="trackQuery.length >= 2" class="mt-3 text-xs text-[var(--vibely-text-muted)]">No Spotify tracks found.</p>
                    </div>
                </div>

                <div v-if="playlistDetail" class="mt-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="text-sm font-black text-[var(--vibely-text)]">Playlist organizer</h4>
                            <p class="text-[11px] text-[var(--vibely-text-muted)]">
                                {{ filteredPlaylistItems.length }} of {{ playlistItems.length }} tracks match · {{ selectedTrackPositions.length }} selected
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="toggleVisibleTrackSelection" :disabled="!filteredPlaylistItems.length" class="rounded-lg border border-[var(--vibely-border)] px-2.5 py-1.5 text-xs font-bold disabled:opacity-50">
                                Select visible
                            </button>
                            <button type="button" @click="selectedTrackPositions = []" :disabled="!selectedTrackPositions.length" class="rounded-lg border border-[var(--vibely-border)] px-2.5 py-1.5 text-xs font-bold disabled:opacity-50">
                                Clear selection
                            </button>
                            <button type="button" @click="removeSelectedTracks" :disabled="!selectedTrackPositions.length" class="rounded-lg border border-red-400/50 px-2.5 py-1.5 text-xs font-bold text-red-500 disabled:opacity-50">
                                Remove selected
                            </button>
                        </div>
                    </div>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                        <input v-model="trackFilterText" placeholder="Search title, artist, album or genre" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-xs text-[var(--vibely-text)]" />
                        <select v-model="trackFilterArtist" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-xs text-[var(--vibely-text)]">
                            <option value="">All artists</option>
                            <option v-for="artist in trackArtists" :key="artist" :value="artist">{{ artist }}</option>
                        </select>
                        <select v-model="trackFilterAlbum" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-xs text-[var(--vibely-text)]">
                            <option value="">All albums</option>
                            <option v-for="album in trackAlbums" :key="album.id" :value="album.id">{{ albumName(album) }}</option>
                        </select>
                        <select v-model="trackFilterGenre" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-xs text-[var(--vibely-text)]">
                            <option value="">All genres</option>
                            <option v-for="genre in trackGenres" :key="genre" :value="genre">{{ genre }}</option>
                        </select>
                    </div>
                    <p v-if="!playlistDetail.genre_data_available" class="mt-2 text-[11px] text-amber-600">
                        Spotify did not provide genre tags for some artists. Search and artist/album filters are still available.
                    </p>
                    <div v-if="filteredPlaylistItems.length" class="mt-2 max-h-96 divide-y divide-[var(--vibely-border)] overflow-y-auto rounded-xl border border-[var(--vibely-border)]">
                        <article v-for="entry in filteredPlaylistItems" :key="`${entry.item.track?.id || 'unavailable'}-${entry.index}`" class="flex items-center justify-between gap-2 p-2">
                            <div class="flex min-w-0 items-center gap-2">
                                <input
                                    type="checkbox"
                                    :checked="selectedTrackPositions.includes(entry.index)"
                                    :disabled="!entry.item.track?.uri"
                                    @change="toggleTrackSelection(entry.index)"
                                    :aria-label="`Select ${entry.item.track?.name || 'track'}`"
                                />
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-bold text-[var(--vibely-text)]">{{ entry.item.track?.name || 'Unavailable track' }}</p>
                                    <p class="truncate text-[11px] text-[var(--vibely-text-muted)]">
                                        {{ entry.item.track?.artists?.map((artist) => artist.name).join(', ') || 'Unknown artist' }}
                                        <span v-if="entry.item.track?.album?.name"> · {{ albumName(entry.item.track.album) }}</span>
                                    </p>
                                    <p v-if="entry.item.track?.genres?.length" class="truncate text-[10px] text-[var(--vibely-text-muted)]">{{ entry.item.track.genres.slice(0, 3).join(' · ') }}</p>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                <button type="button" @click="reorderTrack(entry.index, -1)" :disabled="entry.index === 0" class="rounded-md border border-[var(--vibely-border)] px-1.5 py-1 text-xs font-bold disabled:opacity-30" title="Move up" :aria-label="`Move ${entry.item.track?.name || 'track'} up`">↑</button>
                                <button type="button" @click="reorderTrack(entry.index, 1)" :disabled="entry.index === playlistItems.length - 1" class="rounded-md border border-[var(--vibely-border)] px-1.5 py-1 text-xs font-bold disabled:opacity-30" title="Move down" :aria-label="`Move ${entry.item.track?.name || 'track'} down`">↓</button>
                                <button type="button" @click="removeTrack(entry.item, entry.index)" class="rounded-md border border-red-400/50 px-2 py-1 text-[11px] font-bold text-red-500">Remove</button>
                                <button type="button" :disabled="bulkLocked || spotifyQueueLoading" @click="queueRemoveTrack(entry.item, entry.index)" class="rounded-md border border-[var(--vibely-border)] px-2 py-1 text-[11px] font-bold disabled:opacity-50">{{ bulkLocked ? '🔒' : 'Queue' }}</button>
                            </div>
                        </article>
                    </div>
                    <p v-else class="mt-2 rounded-lg border border-dashed border-[var(--vibely-border)] p-4 text-center text-xs text-[var(--vibely-text-muted)]">
                        {{ playlistItems.length ? 'No tracks match these filters.' : 'This playlist has no tracks.' }}
                    </p>
                </div>

                <section v-if="playlistDetail && trackAlbums.length" class="mt-4 rounded-xl border border-[var(--vibely-border)] p-3 sm:p-4">
                    <h4 class="text-sm font-black text-[var(--vibely-text)]">Private album names</h4>
                    <p class="mt-1 text-[11px] text-[var(--vibely-text-muted)]">These labels are private to your Vibely account. Spotify’s official album title will not change.</p>
                    <div class="mt-3 grid gap-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto_auto]">
                        <select v-model="selectedAlbumId" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-xs text-[var(--vibely-text)]">
                            <option value="">Choose an album</option>
                            <option v-for="album in trackAlbums" :key="album.id" :value="album.id">{{ album.name }}</option>
                        </select>
                        <input v-model="albumAliasDraft" :disabled="!selectedAlbumId" maxlength="255" placeholder="Your private album name" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-xs text-[var(--vibely-text)] disabled:opacity-50" />
                        <button type="button" @click="saveAlbumAlias" :disabled="aliasSaving || !selectedAlbumId || !albumAliasDraft.trim()" class="rounded-lg border border-[var(--vibely-border)] px-3 py-2 text-xs font-bold disabled:opacity-50">
                            {{ aliasSaving ? 'Saving…' : 'Save name' }}
                        </button>
                        <button type="button" @click="clearAlbumAlias" :disabled="aliasSaving || !albumAliases[selectedAlbumId]" class="rounded-lg border border-[var(--vibely-border)] px-3 py-2 text-xs font-bold disabled:opacity-50">
                            Restore
                        </button>
                    </div>
                    <p v-if="aliasError" class="mt-2 text-xs text-red-500">{{ aliasError }}</p>
                </section>
                <div v-if="playlistDetail" class="mt-4 grid gap-3 xl:grid-cols-2">
                    <section class="rounded-xl border border-[var(--vibely-border)] p-3 sm:p-4">
                        <h4 class="text-sm font-black text-[var(--vibely-text)]">Duplicate playlist</h4>
                        <p class="mt-1 text-[11px] text-[var(--vibely-text-muted)]">Create a private copy and keep the original.</p>
                        <PremiumLockNotice
                            v-if="bulkLocked"
                            class="mt-3"
                            compact
                            title="Premium bulk tool"
                            description="Upgrade to duplicate entire playlists."
                        />
                        <form v-else class="mt-3 space-y-2" @submit.prevent="duplicatePlaylist">
                            <input v-model="duplicateForm.name" required maxlength="100" placeholder="Copied playlist name" class="w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] px-3 py-2 text-sm text-[var(--vibely-text)]" />
                            <label class="flex items-center gap-2 text-xs text-[var(--vibely-text-muted)]">
                                <input v-model="duplicateForm.approved" type="checkbox" required /> I approve creating this copy in Spotify
                            </label>
                            <button :disabled="duplicateForm.processing" class="vibely-primary-button min-h-9 px-3 py-1.5 text-xs">Duplicate in Spotify</button>
                        </form>
                    </section>

                    <section class="rounded-xl border border-[var(--vibely-border)] p-3 sm:p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h4 class="text-sm font-black text-[var(--vibely-text)]">Duplicate-track detection</h4>
                                <p class="mt-1 text-[11px] text-[var(--vibely-text-muted)]">Keep the first occurrence and review later copies.</p>
                            </div>
                            <button v-if="!bulkLocked" type="button" @click="detectDuplicates()" :disabled="duplicateLoading" class="rounded-lg border border-[var(--vibely-border)] px-2.5 py-1.5 text-xs font-bold">
                                {{ duplicateLoading ? 'Checking…' : 'Check duplicates' }}
                            </button>
                        </div>
                        <PremiumLockNotice
                            v-if="bulkLocked"
                            class="mt-3"
                            compact
                            title="Premium bulk tool"
                            description="Upgrade to scan and remove duplicate tracks."
                        />
                        <div v-else-if="duplicateLoading" class="mt-3 text-xs text-[var(--vibely-text-muted)]">Scanning playlist tracks…</div>
                        <div v-else-if="duplicateResult?.error" class="mt-3 text-xs text-red-500">{{ duplicateResult.error }}</div>
                        <div v-else-if="duplicateResult" class="mt-3">
                            <p v-if="duplicateResult.count === 0" class="text-xs text-[var(--vibely-text-muted)]">No duplicate tracks found.</p>
                            <div v-else>
                                <p class="text-xs font-bold text-[var(--vibely-text)]">{{ duplicateResult.count }} duplicate track{{ duplicateResult.count === 1 ? '' : 's' }} found</p>
                                <ul class="mt-2 max-h-24 space-y-1 overflow-y-auto">
                                    <li v-for="duplicate in duplicateResult.duplicates" :key="`${duplicate.uri}-${duplicate.position}`" class="text-[11px] text-[var(--vibely-text-muted)]">
                                        {{ duplicate.name }} · position {{ duplicate.position + 1 }}
                                    </li>
                                </ul>
                                <label class="mt-3 flex items-center gap-2 text-xs text-[var(--vibely-text-muted)]">
                                    <input v-model="duplicateApproved" type="checkbox" /> I approve removing all detected duplicates
                                </label>
                                <button type="button" :disabled="!duplicateApproved" @click="removeDuplicates" class="vibely-primary-button mt-2 min-h-9 px-3 py-1.5 text-xs disabled:opacity-50">
                                    Remove duplicates
                                </button>
                            </div>
                        </div>
                    </section>
                </div>
            </section>
            <section v-else-if="!likedSongsSelected" class="vibely-panel flex min-h-48 items-center justify-center p-6 text-center row-start-2 md:col-start-2 md:row-start-1">
                <div>
                    <h3 class="text-base font-black text-[var(--vibely-text)]">Playlist details</h3>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">Choose a playlist from the list to view and manage its tracks.</p>
                </div>
            </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.spotify-queue-card-enter-active,
.spotify-queue-card-leave-active {
    transition: opacity 180ms ease, transform 180ms ease;
}

.spotify-queue-card-enter-from,
.spotify-queue-card-leave-to {
    opacity: 0;
    transform: translateY(-0.5rem);
}

@keyframes spotify-progress-slide {
    from {
        transform: translateX(-110%);
    }
    to {
        transform: translateX(300%);
    }
}

.spotify-progress-indeterminate {
    width: 35%;
    animation: spotify-progress-slide 1.25s ease-in-out infinite;
}

@media (prefers-reduced-motion: reduce) {
    .spotify-queue-card-enter-active,
    .spotify-queue-card-leave-active {
        transition: none;
    }

    .spotify-progress-indeterminate {
        animation: none;
    }
}
</style>
