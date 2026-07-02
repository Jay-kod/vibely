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
        <div class="max-w-xl mx-auto py-12 px-6">
            <h1 class="text-3xl font-black text-gray-900 text-center mb-2">Get in Touch</h1>
            <p class="text-center text-gray-500 mb-8">Have a question or found a bug? Let us know!</p>

            <div v-if="$page.props.flash?.success" class="bg-green-50 border border-green-200 text-green-700 p-4 rounded-xl mb-6 font-medium">
                ✅ {{ $page.props.flash.success }}
            </div>

            <form @submit.prevent="submit" class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100 space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                    <input 
                        type="text" 
                        v-model="form.name" 
                        class="w-full border-gray-300 focus:border-brand focus:ring-brand rounded-xl"
                        required
                    >
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input 
                        type="email" 
                        v-model="form.email" 
                        class="w-full border-gray-300 focus:border-brand focus:ring-brand rounded-xl"
                        required
                    >
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Subject</label>
                    <input 
                        type="text" 
                        v-model="form.subject" 
                        class="w-full border-gray-300 focus:border-brand focus:ring-brand rounded-xl"
                        required
                    >
                    <InputError class="mt-2" :message="form.errors.subject" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Message</label>
                    <textarea 
                        v-model="form.message" 
                        rows="5"
                        class="w-full border-gray-300 focus:border-brand focus:ring-brand rounded-xl resize-none"
                        required
                    ></textarea>
                    <InputError class="mt-2" :message="form.errors.message" />
                </div>

                <button 
                    type="submit" 
                    :disabled="form.processing"
                    class="w-full bg-brand hover:bg-brand-hover text-white font-bold py-3 rounded-xl transition-colors disabled:opacity-50"
                >
                    {{ form.processing ? 'Sending...' : 'Send Message' }}
                </button>
            </form>
        </div>
    </PublicLayout>
</template>
