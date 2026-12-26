<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import InputError from '@/Components/InputError.vue';

const form = useForm({
    name: '',
    email: '',
    subject: '',
    message: '',
});

const submit = () => {
    form.post(route('contact.store'), {
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Contact Us" />

    <PublicLayout>
        <div class="max-w-xl mx-auto py-16 px-6">
            <h1 class="text-4xl font-black text-[var(--vibely-text)] text-center mb-2">Get in Touch</h1>
            <p class="text-center text-[var(--vibely-text-muted)] mb-8">Send a support request. It will appear in the Vibely support queue.</p>

            <form @submit.prevent="submit" class="vibely-panel p-6 sm:p-8 space-y-6">
                <div>
                    <label class="block text-sm font-medium text-[var(--vibely-text)] mb-1">Name</label>
                    <input 
                        type="text" 
                        v-model="form.name" 
                        class="w-full rounded-xl border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)] focus:border-[var(--vibely-primary)] focus:ring-[var(--vibely-primary)]"
                        required
                    >
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-[var(--vibely-text)] mb-1">Email</label>
                    <input 
                        type="email" 
                        v-model="form.email" 
                        class="w-full rounded-xl border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)] focus:border-[var(--vibely-primary)] focus:ring-[var(--vibely-primary)]"
                        required
                    >
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-[var(--vibely-text)] mb-1">Subject</label>
                    <input 
                        type="text" 
                        v-model="form.subject" 
                        class="w-full rounded-xl border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)] focus:border-[var(--vibely-primary)] focus:ring-[var(--vibely-primary)]"
                        required
                    >
                    <InputError class="mt-2" :message="form.errors.subject" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-[var(--vibely-text)] mb-1">Message</label>
                    <textarea 
                        v-model="form.message" 
                        rows="5"
                        class="w-full rounded-xl border-[var(--vibely-border)] bg-[var(--vibely-surface)] text-[var(--vibely-text)] resize-none focus:border-[var(--vibely-primary)] focus:ring-[var(--vibely-primary)]"
                        required
                    ></textarea>
                    <InputError class="mt-2" :message="form.errors.message" />
                </div>

                <button 
                    type="submit" 
                    :disabled="form.processing"
                    class="vibely-primary-button w-full py-3 disabled:opacity-50"
                >
                    {{ form.processing ? 'Sending...' : 'Send Message' }}
                </button>
            </form>
        </div>
    </PublicLayout>
</template>
