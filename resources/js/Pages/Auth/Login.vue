<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    demoCredentials: {
        type: Object,
        default: null,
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
    if (!props.demoCredentials) return;

    form.email = props.demoCredentials.email;
    form.password = props.demoCredentials.password;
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

        <div v-if="demoCredentials" class="mb-6 rounded-xl border border-brand/20 bg-brand/5 p-4 text-sm text-gray-300">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="font-bold text-white">Local demo user</p>
                    <p class="mt-1">Email: {{ demoCredentials.email }}</p>
                    <p>Password: {{ demoCredentials.password }}</p>
                </div>
                <button type="button" class="rounded-lg border border-brand/30 px-3 py-2 text-xs font-bold text-brand hover:bg-brand/10" @click="fillDemoLogin">
                    Fill login
                </button>
            </div>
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
                <PasswordInput
                    id="password"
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

        <div class="mt-8 text-center">
            <a :href="route('admin.login')" class="text-xs text-gray-500 hover:text-gray-300 transition-colors font-medium">
                Admin Console
            </a>
        </div>
    </GuestLayout>
</template>

