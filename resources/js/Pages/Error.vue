<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'

const props = defineProps({
  status: { type: Number, required: true },
})

const title = computed(() => {
  return {
    503: 'Service Unavailable',
    500: 'Server Error',
    404: 'Page Not Found',
    403: 'Forbidden',
    429: 'Too Many Requests',
    419: 'Page Expired',
  }[props.status] || 'Error'
})

const description = computed(() => {
  return {
    503: 'Sorry, we are doing some maintenance. Please check back soon.',
    500: 'Whoops, something went wrong on our servers.',
    404: 'Sorry, the page you are looking for could not be found.',
    403: 'Sorry, you are forbidden from accessing this page.',
    429: 'Sorry, you are making too many requests to our servers.',
    419: 'Sorry, your session has expired. Please refresh and try again.',
  }[props.status] || 'An unexpected error occurred.'
})

const icon = computed(() => {
    if (props.status === 404) return '🔍'
    if (props.status === 403) return '🛑'
    if (props.status === 500) return '🔥'
    if (props.status === 503) return '🛠️'
    if (props.status === 429) return '🐢'
    if (props.status === 419) return '⌛'
    return '⚠️'
})
</script>

<template>
    <Head :title="title" />
    <div class="min-h-screen bg-slate-50 dark:bg-slate-900 flex flex-col justify-center items-center px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full text-center space-y-8">
            <div class="text-9xl mb-4 animate-bounce-slow">
                {{ icon }}
            </div>
            
            <h1 class="text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight sm:text-5xl">
                {{ props.status }}
            </h1>
            
            <p class="text-2xl font-bold text-slate-900 dark:text-white">
                {{ title }}
            </p>
            
            <p class="mt-2 text-base text-slate-500 dark:text-slate-400">
                {{ description }}
            </p>
            
            <div class="mt-8 flex justify-center gap-4">
                <button @click="() => window.history.back()" class="inline-flex items-center px-4 py-2 border border-slate-300 shadow-sm text-sm font-medium rounded-xl text-slate-700 bg-white hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-700 transition-colors">
                    Go Back
                </button>
                <Link href="/" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-xl shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                    Go Home
                </Link>
            </div>
        </div>
        
        <div class="mt-16 text-center text-sm text-slate-500 dark:text-slate-500">
            &copy; 2026 SongCard. All rights reserved.
        </div>
    </div>
</template>

<style scoped>
.animate-bounce-slow {
    animation: bounce 3s infinite;
}
</style>
