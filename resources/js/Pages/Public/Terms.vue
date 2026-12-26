<script setup>
import { Head } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
</script>

<template>
    <Head title="Terms of Service" />
    <PublicLayout>
        <article class="mx-auto max-w-3xl px-6 py-16">
            <h1 class="text-4xl font-black text-[var(--vibely-text)]">Terms of Service</h1>
            <p class="mt-3 text-sm text-[var(--vibely-text-muted)]">Use of Vibely features is subject to these general application terms.</p>

            <div class="mt-8 space-y-6 text-[var(--vibely-text-muted)] leading-relaxed">
                <section class="vibely-panel p-6">
                    <h2 class="text-xl font-bold text-[var(--vibely-text)]">Permitted use</h2>
                    <p class="mt-2">Use Vibely only for lawful music discovery, creative production, workspace collaboration, and permitted Spotify operations.</p>
                </section>

                <section class="vibely-panel p-6">
                    <h2 class="text-xl font-bold text-[var(--vibely-text)]">Account responsibility</h2>
                    <p class="mt-2">Users are responsible for credentials and actions under their account. Workspace owners remain responsible for explicit Spotify sharing authorisations and invited members.</p>
                </section>

                <section class="vibely-panel p-6">
                    <h2 class="text-xl font-bold text-[var(--vibely-text)]">Spotify operations</h2>
                    <p class="mt-2">Playlist operations require a valid authorised Spotify account and available Spotify API permissions. Spotify restrictions, developer eligibility, rate limits, and endpoint availability may limit functionality.</p>
                </section>

                <section class="vibely-panel p-6">
                    <h2 class="text-xl font-bold text-[var(--vibely-text)]">AI assistance</h2>
                    <p class="mt-2">AI responses are suggestions and may be inaccurate. Spotify or account changes require explicit approval. BPM/key estimates must not be represented as measured audio analysis.</p>
                </section>
            </div>
        </article>
    </PublicLayout>
</template>
