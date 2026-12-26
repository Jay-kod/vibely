<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PremiumLockNotice from '@/Components/PremiumLockNotice.vue';
import { Head, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref } from 'vue';

defineProps({ workspaces: Array });

const page = usePage();
const aiLocked = computed(() => {
    const features = page.props.auth?.entitlement?.features;
    return features ? features.ai_assistant === false : false;
});

const message = ref('');
const workspaceId = ref('');
const response = ref('');
const loading = ref(false);
const proposalName = ref('');
const proposalDescription = ref('');
const proposalPublic = ref(false);
const proposalApproved = ref(false);
const proposalTheme = ref('');
const proposalMood = ref('');
const proposalGenre = ref('');
const proposalLoading = ref(false);
const proposalProvider = ref('');
const proposalReason = ref('');
const planningGoal = ref('');
const planningMood = ref('');
const planningGenre = ref('');
const planningTrackCount = ref(12);
const planningLoading = ref(false);
const planningProposal = ref(null);
const planningProvider = ref('');
const queuedRequestId = ref('');
const queuedStatus = ref('');
const queueLoading = ref(false);

const send = async () => {
    if (!message.value.trim()) return;
    loading.value = true;
    response.value = '';
    try {
        const result = await axios.post(route('user.ai.generate'), {
            message: message.value,
            workspace_id: workspaceId.value || null,
            feature: 'assistant',
        });
        response.value = result.data.text || result.data.error || 'No response was returned.';
    } catch (error) {
        response.value = error.response?.data?.message || 'The AI request failed.';
    } finally {
        loading.value = false;
    }
};

const queueRequest = async () => {
    if (!message.value.trim()) return;
    queueLoading.value = true;
    queuedStatus.value = 'queued';
    response.value = '';
    try {
        const result = await axios.post(route('user.ai.queue'), {
            prompt: message.value,
            workspace_id: workspaceId.value || null,
            feature: 'assistant',
        });
        queuedRequestId.value = result.data.request_id;

        const poll = async () => {
            if (!queuedRequestId.value) return;
            const statusResponse = await axios.get(route('user.ai.request-status', queuedRequestId.value));
            queuedStatus.value = statusResponse.data.status;
            if (statusResponse.data.status === 'completed') {
                response.value = statusResponse.data.result?.text || 'Queued AI request completed.';
                queueLoading.value = false;
                return;
            }
            if (statusResponse.data.status === 'failed') {
                response.value = statusResponse.data.error || 'Queued AI request failed.';
                queueLoading.value = false;
                return;
            }
            window.setTimeout(poll, 1500);
        };
        window.setTimeout(poll, 1500);
    } catch (error) {
        queuedStatus.value = 'failed';
        queueLoading.value = false;
        response.value = error.response?.data?.message || 'Could not queue the AI request.';
    }
};

const approvePlaylist = async () => {
    if (!proposalApproved.value || !proposalName.value.trim()) return;
    loading.value = true;
    try {
        await axios.post(route('user.spotify.playlists.store'), {
            name: proposalName.value,
            description: proposalDescription.value,
            public: proposalPublic.value,
            workspace_id: workspaceId.value || null,
            approved: true,
        });
        response.value = 'Approved playlist created successfully in Spotify.';
    } catch (error) {
        response.value = error.response?.data?.message || 'Spotify did not create the playlist.';
    } finally {
        loading.value = false;
    }
};

const generatePlaylistProposal = async () => {
    if (!proposalTheme.value.trim()) return;
    proposalLoading.value = true;
    proposalApproved.value = false;
    try {
        const result = await axios.post(route('user.ai.playlist-proposal'), {
            theme: proposalTheme.value,
            mood: proposalMood.value || null,
            genre: proposalGenre.value || null,
            workspace_id: workspaceId.value || null,
        });
        const proposal = result.data.proposal;
        proposalName.value = proposal.name;
        proposalDescription.value = proposal.description;
        proposalPublic.value = proposal.public;
        proposalProvider.value = result.data.provider || '';
        proposalReason.value = proposal.reason || '';
        response.value = 'AI playlist proposal generated. Review it before approving Spotify creation.';
    } catch (error) {
        proposalProvider.value = '';
        proposalReason.value = '';
        response.value = error.response?.data?.error || error.response?.data?.message || 'Could not generate a playlist proposal.';
    } finally {
        proposalLoading.value = false;
    }
};

const generateMoodGenreProposal = async () => {
    if (!planningGoal.value.trim() || !planningMood.value.trim() || !planningGenre.value.trim()) return;
    planningLoading.value = true;
    planningProposal.value = null;
    try {
        const result = await axios.post(route('user.ai.mood-genre-proposal'), {
            goal: planningGoal.value,
            mood: planningMood.value,
            genre: planningGenre.value,
            track_count: planningTrackCount.value,
            workspace_id: workspaceId.value || null,
        });
        planningProposal.value = result.data.proposal;
        planningProvider.value = result.data.provider || '';
        response.value = 'Mood and genre playlist plan generated. Track selection is proposed only.';
    } catch (error) {
        planningProvider.value = '';
        response.value = error.response?.data?.error || error.response?.data?.message || 'Could not generate the playlist plan.';
    } finally {
        planningLoading.value = false;
    }
};
</script>

<template>
    <Head title="AI Music Assistant" />
    <AuthenticatedLayout>
        <template #header>AI Music Assistant</template>

        <section class="vibely-panel mx-auto max-w-4xl p-6">
            <PremiumLockNotice
                v-if="aiLocked"
                class="mb-5"
                title="AI Music Assistant requires Premium"
                description="Upgrade to Premium to generate AI suggestions, background AI runs, and playlist proposals. Manual Spotify playlist creation below stays available."
            />
            <div class="flex flex-col sm:flex-row gap-3">
                <textarea v-model="message" :disabled="aiLocked" rows="4" placeholder="Plan a mood-based playlist, organise tracks, or ask a music question…" class="flex-1 rounded-xl border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)] disabled:opacity-60"></textarea>
            </div>
            <div class="mt-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <select v-model="workspaceId" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]">
                    <option value="">Personal context</option>
                    <option v-for="workspace in workspaces" :key="workspace.id" :value="workspace.id">{{ workspace.name }}</option>
                </select>
                <button :disabled="loading || aiLocked" @click="send" class="vibely-primary-button px-5 py-3 disabled:opacity-50">
                    {{ loading ? 'Thinking…' : (aiLocked ? '🔒 Generate suggestion' : 'Generate suggestion') }}
                </button>
                <button :disabled="queueLoading || aiLocked || !message.trim()" @click="queueRequest" class="rounded-lg border border-[var(--vibely-border)] px-5 py-3 text-sm font-bold text-[var(--vibely-text)] disabled:opacity-50">
                    {{ queueLoading ? `Queued (${queuedStatus})` : (aiLocked ? '🔒 Run in background' : 'Run in background') }}
                </button>
            </div>

            <article v-if="response" class="mt-6 whitespace-pre-wrap rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-5 text-[var(--vibely-text)]">
                {{ response }}
            </article>

            <section class="mt-6 rounded-xl border border-[var(--vibely-border)] p-5">
                <h3 class="font-black text-[var(--vibely-text)]">Mood and genre playlist planner</h3>
                <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">Generate a preview only. No tracks are added or removed automatically.</p>
                <div class="mt-4 grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <input v-model="planningGoal" placeholder="Goal, such as late-night focus" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    <input v-model="planningMood" placeholder="Mood" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    <input v-model="planningGenre" placeholder="Genre" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    <input v-model.number="planningTrackCount" type="number" min="3" max="30" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                </div>
                <button :disabled="planningLoading || aiLocked || !planningGoal.trim() || !planningMood.trim() || !planningGenre.trim()" @click="generateMoodGenreProposal" class="mt-3 rounded-lg border border-[var(--vibely-border)] px-4 py-2 text-sm font-bold disabled:opacity-50">
                    {{ planningLoading ? 'Planning…' : (aiLocked ? '🔒 Generate playlist plan' : 'Generate playlist plan') }}
                </button>

                <article v-if="planningProposal" class="mt-5 rounded-xl border border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-5">
                    <p v-if="planningProvider" class="text-xs text-[var(--vibely-text-muted)]">Generated with {{ planningProvider }}</p>
                    <h4 class="mt-1 text-lg font-black text-[var(--vibely-text)]">{{ planningProposal.name }}</h4>
                    <p class="mt-1 text-sm text-[var(--vibely-text-muted)]">{{ planningProposal.description }}</p>
                    <p v-if="planningProposal.organisation" class="mt-3 text-sm text-[var(--vibely-text)]">{{ planningProposal.organisation }}</p>
                    <div v-if="planningProposal.sequence?.length" class="mt-3 flex flex-wrap gap-2">
                        <span v-for="(stage, index) in planningProposal.sequence" :key="stage" class="rounded-full border border-[var(--vibely-border)] px-3 py-1 text-xs text-[var(--vibely-text-muted)]">
                            {{ index + 1 }}. {{ stage }}
                        </span>
                    </div>
                    <div v-if="planningProposal.tracks?.length" class="mt-4 divide-y divide-[var(--vibely-border)]">
                        <div v-for="(track, index) in planningProposal.tracks" :key="`${track.title}-${track.artist}`" class="py-3">
                            <p class="text-sm font-bold text-[var(--vibely-text)]">{{ index + 1 }}. {{ track.title }} — {{ track.artist }}</p>
                            <p v-if="track.reason" class="mt-1 text-xs text-[var(--vibely-text-muted)]">{{ track.reason }}</p>
                        </div>
                    </div>
                </article>
            </section>

            <section class="mt-6 rounded-xl border border-[var(--vibely-border)] p-5">
                <h3 class="font-black text-[var(--vibely-text)]">Spotify proposal preview</h3>
                <p class="mt-1 text-xs text-[var(--vibely-text-muted)]">AI suggestions never modify Spotify until you approve an explicit action.</p>
                <div class="mt-4 grid sm:grid-cols-3 gap-3">
                    <input v-model="proposalTheme" placeholder="Theme, such as midnight focus" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    <input v-model="proposalMood" placeholder="Mood" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    <input v-model="proposalGenre" placeholder="Genre" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                </div>
                <button :disabled="proposalLoading || aiLocked || !proposalTheme.trim()" @click="generatePlaylistProposal" class="mt-3 rounded-lg border border-[var(--vibely-border)] px-4 py-2 text-sm font-bold disabled:opacity-50">
                    {{ proposalLoading ? 'Generating…' : (aiLocked ? '🔒 Generate name and description' : 'Generate name and description') }}
                </button>
                <p v-if="proposalProvider" class="mt-3 text-xs text-[var(--vibely-text-muted)]">Generated with {{ proposalProvider }}{{ proposalReason ? ` · ${proposalReason}` : '' }}</p>
                <div class="mt-4 grid sm:grid-cols-2 gap-3">
                    <input v-model="proposalName" placeholder="Playlist name" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    <input v-model="proposalDescription" placeholder="Playlist description" class="rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                </div>
                <label class="mt-3 flex items-center gap-2 text-sm text-[var(--vibely-text-muted)]">
                    <input v-model="proposalPublic" type="checkbox" /> Public playlist
                </label>
                <label class="mt-3 flex items-center gap-2 text-sm text-[var(--vibely-text-muted)]">
                    <input v-model="proposalApproved" type="checkbox" /> I approve creating this playlist in Spotify
                </label>
                <button :disabled="loading || !proposalApproved || !proposalName.trim()" @click="approvePlaylist" class="vibely-primary-button mt-4 px-5 py-3 disabled:opacity-50">
                    Approve and create
                </button>
            </section>
        </section>
    </AuthenticatedLayout>
</template>
