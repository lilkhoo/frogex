<script setup>
import { useForm, Head } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { EnvelopeIcon, LockClosedIcon, ArrowRightIcon } from '@heroicons/vue/24/outline';
import { ref } from 'vue';

const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Masuk" />
    <GuestLayout>
        <h2 class="text-xl font-bold text-slate-800">Selamat datang kembali</h2>
        <p class="text-sm text-slate-500 mb-6 mt-1">Silakan masuk untuk melanjutkan</p>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <label class="label" for="email">Email</label>
                <div class="relative">
                    <EnvelopeIcon class="size-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input id="email" v-model="form.email" type="email" autocomplete="username" autofocus
                        class="input pl-10" placeholder="email@perusahaan.com" />
                </div>
                <InputError :message="form.errors.email" />
            </div>

            <div>
                <label class="label" for="password">Password</label>
                <div class="relative">
                    <LockClosedIcon class="size-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password"
                        class="input pl-10 pr-12" placeholder="••••••••" />
                    <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-medium text-brand-700"
                        @click="showPassword = !showPassword">
                        {{ showPassword ? 'Sembunyikan' : 'Tampilkan' }}
                    </button>
                </div>
                <InputError :message="form.errors.password" />
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="flex items-center gap-2 text-slate-600 cursor-pointer">
                    <input v-model="form.remember" type="checkbox" class="size-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500" />
                    Ingat saya
                </label>
            </div>

            <button type="submit" :disabled="form.processing" class="btn-primary w-full mt-2">
                <span v-if="!form.processing">Masuk</span>
                <span v-else class="flex items-center gap-2">
                    <svg class="animate-spin size-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                    Memproses...
                </span>
                <ArrowRightIcon v-if="!form.processing" class="size-4" />
            </button>
        </form>

        <div class="mt-7 text-center text-xs text-slate-400">
            Lupa password? Hubungi administrator sistem.
        </div>
    </GuestLayout>
</template>
