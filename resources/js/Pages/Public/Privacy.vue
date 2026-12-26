<script setup>
import { Head } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
</script>

<template>
    <Head title="Privacy Policy" />
    <PublicLayout>
        <article class="mx-auto max-w-3xl px-6 py-16">
            <h1 class="text-4xl font-black text-[var(--vibely-text)]">Privacy Policy</h1>
            <p class="mt-3 text-sm text-[var(--vibely-text-muted)]">This page describes the current application’s data-handling scope.</p>

            <div class="mt-8 space-y-6 text-[var(--vibely-text-muted)] leading-relaxed">
                <section class="vibely-panel p-6">
                    <h2 class="text-xl font-bold text-[var(--vibely-text)]">Account information</h2>
                    <p class="mt-2">Vibely stores account profile data required for authentication and application features, including name, email, role, plan, and verification status.</p>
                </section>

                <section class="vibely-panel p-6">
                    <h2 class="text-xl font-bold text-[var(--vibely-text)]">Music and Spotify data</h2>
                    <p class="mt-2">Spotify connections are associated with the individual user who created them. Access and refresh tokens are encrypted and must not be shared through the interface or logs. Workspace sharing is an explicit, revocable association.</p>
                </section>

                <section class="vibely-panel p-6">
                    <h2 class="text-xl font-bold text-[var(--vibely-text)]">AI requests</h2>
                    <p class="mt-2">AI prompts and provider/model activity may be recorded for operational logging and administrator analytics. Avoid submitting secrets or sensitive personal information into music prompts.</p>
                </section>

                <section class="vibely-panel p-6">
                    <h2 class="text-xl font-bold text-[var(--vibely-text)]">External providers</h2>
                    <p class="mt-2">Music, Spotify, Gemini, OpenAI, mail, and other providers may receive only the data necessary to perform a configured request. Availability and retention are also governed by those providers’ policies.</p>
                </section>
            </div>
        </article>
    </PublicLayout>
</template>
