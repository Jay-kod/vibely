<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import ApplicationLogo from '@/Components/ApplicationLogo.vue'

const props = defineProps({
    status: { type: Number, required: true },
})

const errors = {
    403: {
        title: 'You do not have access to this page',
        description: 'This area is restricted. If you think you should be able to view it, contact an administrator.',
        label: 'Access restricted',
        icon: 'lock',
        color: 'border-amber-500/20 bg-amber-500/10 text-amber-600 dark:text-amber-300',
    },
    404: {
        title: 'We could not find that page',
        description: 'The link may be out of date, or the page may have moved. Check the address or head back to Vibely.',
        label: 'Page not found',
        icon: 'search',
        color: 'border-brand/20 bg-brand/10 text-brand',
    },
    419: {
        title: 'Your session has expired',
        description: 'For your security, this page is no longer active. Refresh it to continue with a new session.',
        label: 'Session expired',
        icon: 'clock',
        color: 'border-amber-500/20 bg-amber-500/10 text-amber-600 dark:text-amber-300',
    },
    429: {
        title: 'You are moving a little too fast',
        description: 'We received too many requests in a short time. Wait a moment, then try again.',
        label: 'Please slow down',
        icon: 'clock',
        color: 'border-amber-500/20 bg-amber-500/10 text-amber-600 dark:text-amber-300',
    },
    500: {
        title: 'Something went wrong',
        description: 'Vibely ran into an unexpected problem. Please try again in a moment.',
        label: 'Server error',
        icon: 'alert',
        color: 'border-rose-500/20 bg-rose-500/10 text-rose-600 dark:text-rose-300',
    },
    503: {
        title: 'Vibely is temporarily unavailable',
        description: 'We may be performing maintenance or recovering service. Please check back shortly.',
        label: 'Temporarily unavailable',
        icon: 'alert',
        color: 'border-rose-500/20 bg-rose-500/10 text-rose-600 dark:text-rose-300',
    },
}

const error = computed(() => errors[props.status] ?? {
    title: 'Something unexpected happened',
    description: 'We could not complete your request. Please try again or return to the home page.',
    label: 'Unexpected error',
    icon: 'alert',
    color: 'border-brand/20 bg-brand/10 text-brand',
})

const canRetry = computed(() => [419, 429, 500, 503].includes(props.status))

const goBack = () => {
    if (window.history.length > 1) {
        window.history.back()
        return
    }

    window.location.assign('/')
}

const retry = () => window.location.reload()
</script>

<template>
    <Head :title="`${props.status} - ${error.title}`" />

    <main class="relative isolate flex min-h-screen items-center justify-center overflow-hidden bg-[var(--vibely-bg)] px-4 py-10 text-[var(--vibely-text)] sm:px-6 lg:px-8">
        <div class="pointer-events-none absolute -left-32 -top-32 h-96 w-96 rounded-full bg-brand/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-40 -right-24 h-96 w-96 rounded-full bg-emerald-500/10 blur-3xl"></div>

        <div class="relative w-full max-w-6xl">
            <header class="mb-10">
                <Link href="/" class="inline-flex items-center gap-3 rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand">
                    <ApplicationLogo class="h-10 w-10 text-brand" aria-hidden="true" />
                    <span class="text-xl font-black tracking-tight text-[var(--vibely-text)]">Vibely</span>
                </Link>
            </header>

            <section class="grid overflow-hidden rounded-3xl border border-[var(--vibely-border)] bg-[var(--vibely-surface)] shadow-2xl shadow-black/5 lg:grid-cols-[1.05fr_0.95fr]">
                <div class="flex flex-col justify-center p-7 sm:p-10 lg:p-14">
                    <div class="inline-flex w-fit items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-bold uppercase tracking-wider" :class="error.color">
                        <span class="h-2 w-2 rounded-full bg-current"></span>
                        {{ error.label }}
                    </div>

                    <p class="mt-8 text-sm font-bold uppercase tracking-[0.2em] text-[var(--vibely-text-muted)]">
                        Error {{ props.status }}
                    </p>
                    <h1 class="mt-3 max-w-xl text-3xl font-black leading-tight tracking-tight text-[var(--vibely-text)] sm:text-4xl">
                        {{ error.title }}
                    </h1>
                    <p class="mt-5 max-w-xl text-base leading-7 text-[var(--vibely-text-muted)]">
                        {{ error.description }}
                    </p>

                    <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                        <Link href="/" class="vibely-primary-button">
                            Back to Vibely
                        </Link>
                        <button
                            v-if="canRetry"
                            type="button"
                            class="vibely-secondary-button"
                            @click="retry"
                        >
                            Try again
                        </button>
                        <button
                            v-else
                            type="button"
                            class="vibely-secondary-button"
                            @click="goBack"
                        >
                            Go back
                        </button>
                    </div>

                    <p class="mt-8 text-sm text-[var(--vibely-text-muted)]">
                        Still having trouble?
                        <Link href="/contact" class="font-semibold text-brand underline-offset-4 hover:underline">
                            Contact support
                        </Link>
                    </p>
                </div>

                <div class="relative flex min-h-72 items-center justify-center overflow-hidden border-t border-[var(--vibely-border)] bg-[var(--vibely-surface-alt)] p-8 lg:min-h-[34rem] lg:border-l lg:border-t-0">
                    <div class="absolute inset-0 opacity-50" aria-hidden="true">
                        <div class="absolute left-1/2 top-1/2 h-72 w-72 -translate-x-1/2 -translate-y-1/2 rounded-full border border-brand/10"></div>
                        <div class="absolute left-1/2 top-1/2 h-52 w-52 -translate-x-1/2 -translate-y-1/2 rounded-full border border-brand/15"></div>
                        <div class="absolute left-1/2 top-1/2 h-32 w-32 -translate-x-1/2 -translate-y-1/2 rounded-full border border-brand/20"></div>
                    </div>

                    <div class="relative flex h-56 w-56 flex-col items-center justify-center rounded-[2rem] border border-[var(--vibely-border)] bg-[var(--vibely-surface)] shadow-xl shadow-black/5 sm:h-64 sm:w-64">
                        <div class="flex h-16 w-16 items-center justify-center rounded-2xl" :class="error.color">
                            <svg v-if="error.icon === 'search'" class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="10.8" cy="10.8" r="6.8" stroke-width="1.8" />
                                <path stroke-linecap="round" stroke-width="1.8" d="m16 16 4.5 4.5" />
                            </svg>
                            <svg v-else-if="error.icon === 'lock'" class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="4" y="10" width="16" height="11" rx="2" stroke-width="1.8" />
                                <path stroke-linecap="round" stroke-width="1.8" d="M8 10V7a4 4 0 1 1 8 0v3m-4 5v2" />
                            </svg>
                            <svg v-else-if="error.icon === 'clock'" class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" stroke-width="1.8" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 7v5l3 2" />
                            </svg>
                            <svg v-else class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3 2.8 19a1.4 1.4 0 0 0 1.2 2.1h16a1.4 1.4 0 0 0 1.2-2.1L12 3Z" />
                                <path stroke-linecap="round" stroke-width="1.8" d="M12 9v4m0 4h.01" />
                            </svg>
                        </div>
                        <p class="mt-5 text-6xl font-black tracking-tighter text-[var(--vibely-text)] sm:text-7xl">
                            {{ props.status }}
                        </p>
                        <p class="mt-2 text-sm font-medium text-[var(--vibely-text-muted)]">We’ll help you get back on track</p>
                    </div>
                </div>
            </section>

            <footer class="mt-6 flex flex-col items-center justify-between gap-2 text-xs text-[var(--vibely-text-muted)] sm:flex-row">
                <span>© {{ new Date().getFullYear() }} Vibely. All rights reserved.</span>
                <span>Music, made easier.</span>
            </footer>
        </div>
    </main>
</template>
