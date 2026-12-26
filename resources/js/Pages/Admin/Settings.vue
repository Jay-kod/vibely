<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({ settings: Object });

const form = useForm({
    free_daily_card_limit: props.settings.free_daily_card_limit ?? '5',
    premium_daily_card_limit: props.settings.premium_daily_card_limit ?? '100',
    maintenance_mode: props.settings.maintenance_mode ?? 'false',
    ai_model: props.settings.ai_model ?? 'gpt-4o-mini',
    ai_primary_provider: props.settings.ai_primary_provider ?? 'gemini',
    ai_fallback_provider: props.settings.ai_fallback_provider ?? 'openai',
    gemini_model: props.settings.gemini_model ?? 'gemini-helium',
    openai_model: props.settings.openai_model ?? 'gpt-4o-mini',
    ai_assistant_enabled: props.settings.ai_assistant_enabled ?? 'true',
    ai_playlist_proposals_enabled: props.settings.ai_playlist_proposals_enabled ?? 'true',
    ai_songcard_enabled: props.settings.ai_songcard_enabled ?? 'true',
    ai_daily_request_limit: props.settings.ai_daily_request_limit ?? '50',
    watermark_enabled: props.settings.watermark_enabled ?? 'true',
    watermark_text: props.settings.watermark_text ?? 'Vibely',
});

const save = () => form.put(route('admin.settings.update'), { preserveScroll: true });
</script>

<template>
    <Head title="System Settings" />
    <AdminLayout>
        <template #header>System Settings</template>

        <form @submit.prevent="save" class="mx-auto max-w-4xl space-y-6">
            <section class="vibely-panel p-6">
                <h2 class="text-lg font-black text-[var(--vibely-text)]">AI providers</h2>
                <div class="mt-4 grid md:grid-cols-2 gap-4">
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Primary provider
                        <select v-model="form.ai_primary_provider" class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]">
                            <option value="gemini">Gemini</option>
                            <option value="openai">OpenAI</option>
                        </select>
                    </label>
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Fallback provider
                        <select v-model="form.ai_fallback_provider" class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]">
                            <option value="openai">OpenAI</option>
                            <option value="gemini">Gemini</option>
                        </select>
                    </label>
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Gemini model
                        <input v-model="form.gemini_model" class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    </label>
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        OpenAI model
                        <input v-model="form.openai_model" class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    </label>
                </div>
            </section>

            <section class="vibely-panel p-6">
                <h2 class="text-lg font-black text-[var(--vibely-text)]">AI feature availability</h2>
                <div class="mt-4 grid md:grid-cols-2 gap-4">
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        AI assistant
                        <select v-model="form.ai_assistant_enabled" class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]">
                            <option value="true">Enabled</option>
                            <option value="false">Disabled</option>
                        </select>
                    </label>
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Playlist proposals
                        <select v-model="form.ai_playlist_proposals_enabled" class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]">
                            <option value="true">Enabled</option>
                            <option value="false">Disabled</option>
                        </select>
                    </label>
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        SongCard captions
                        <select v-model="form.ai_songcard_enabled" class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]">
                            <option value="true">Enabled</option>
                            <option value="false">Disabled</option>
                        </select>
                    </label>
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Daily AI request limit
                        <input v-model="form.ai_daily_request_limit" type="number" min="1" max="1000" class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    </label>
                </div>
            </section>

            <section class="vibely-panel p-6">
                <h2 class="text-lg font-black text-[var(--vibely-text)]">Platform</h2>
                <div class="mt-4 grid md:grid-cols-2 gap-4">
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Free daily Card limit
                        <input v-model="form.free_daily_card_limit" type="number" min="1" max="100" class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    </label>
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Premium daily Card limit
                        <input v-model="form.premium_daily_card_limit" type="number" min="1" max="10000" class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    </label>
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Maintenance mode
                        <select v-model="form.maintenance_mode" class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]">
                            <option value="false">Disabled</option>
                            <option value="true">Enabled</option>
                        </select>
                    </label>
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Watermark
                        <select v-model="form.watermark_enabled" class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]">
                            <option value="true">Enabled</option>
                            <option value="false">Disabled</option>
                        </select>
                    </label>
                    <label class="text-sm font-bold text-[var(--vibely-text-muted)]">
                        Watermark text
                        <input v-model="form.watermark_text" maxlength="50" class="mt-1 w-full rounded-lg border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)]" />
                    </label>
                </div>
            </section>

            <input type="hidden" v-model="form.ai_model" />
            <button :disabled="form.processing" class="vibely-primary-button px-6 py-3">Save settings</button>
        </form>
    </AdminLayout>
</template>
