<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('user.login'), {
        onFinish: () => form.reset('password'),
    });
};

const fillDemoLogin = () => {
    form.email = 'demo@songcard.io';
    form.password = 'password';
    submit();
};
</script>

<template>
    <GuestLayout>
        <Head title="Log in" />

        <div class="mb-8 text-center">
            <h1 class="text-3xl font-black text-white tracking-tight">Welcome back</h1>
            <p class="text-gray-400 mt-2">Log in to your account to continue creating cards.</p>
        </div>

        <div v-if="status" class="mb-6 p-4 rounded-xl bg-green-500/10 border border-green-500/20 text-sm font-medium text-green-400 text-center">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-5">
            <div>
                <InputLabel for="email" value="Email" class="text-gray-300" />
                <TextInput
                    id="email"
                    type="email"
                    class="mt-1.5 block w-full bg-forest-card border-forest-border focus:border-brand focus:ring-brand text-white rounded-xl shadow-sm placeholder-gray-500"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="you@example.com"
                />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="password" value="Password" class="text-gray-300 mb-1.5" />
                <TextInput
                    id="password"
                    type="password"
                    class="block w-full bg-forest-card border-forest-border focus:border-brand focus:ring-brand text-white rounded-xl shadow-sm placeholder-gray-500"
                    v-model="form.password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••"
                />
                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="flex items-center justify-between">
                <label class="flex items-center group cursor-pointer w-max">
                    <Checkbox name="remember" v-model:checked="form.remember" class="bg-forest-card border-forest-border text-brand focus:ring-brand rounded" />
                    <span class="ms-2 text-sm text-gray-400 group-hover:text-gray-300 transition-colors">Remember me</span>
                </label>
                
                <Link
                    v-if="canResetPassword"
                    :href="route('user.password.request')"
                    class="text-sm font-medium text-brand hover:text-brand-dark transition-colors"
                >
                    Forgot password?
                </Link>
            </div>

            <div class="pt-2">
                <PrimaryButton
                    class="w-full justify-center py-3 rounded-xl font-bold shadow-lg shadow-brand/20 active:scale-95 transition-all"
                    :class="{ 'opacity-50 cursor-not-allowed': form.processing }"
                    :disabled="form.processing"
                >
                    Log in
                </PrimaryButton>
            </div>
        </form>

        <div class="mt-8 text-center text-gray-400">
            Don't have an account? 
            <Link :href="route('user.register')" class="text-brand font-bold hover:text-brand-dark transition-colors">
                Sign up
            </Link>
        </div>

        <!-- Demo Login Section -->
        <div class="mt-8 pt-6 border-t border-forest-border">
            <div class="flex flex-col items-center gap-3">
                <span class="text-xs text-gray-500 uppercase font-bold tracking-wider">System Testing</span>
                
                <div class="w-full">
                    <button @click="fillDemoLogin" type="button" class="w-full px-4 py-3 bg-brand/10 hover:bg-brand/20 text-brand border border-brand/20 rounded-xl text-sm font-bold transition-all active:scale-95 flex items-center justify-center gap-2">
                        <span>Use Demo Account</span>
                        <span class="font-normal opacity-70 text-xs">(demo@songcard.io)</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="mt-8 text-center">
            <a :href="route('admin.login')" class="text-xs text-gray-500 hover:text-gray-300 transition-colors font-medium">
                Admin Console
            </a>
        </div>
    </GuestLayout>
</template>

