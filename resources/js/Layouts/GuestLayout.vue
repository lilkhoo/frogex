<script setup>
defineProps({ title: String });
</script>

<template>
    <div class="min-h-screen bg-brand-gradient-soft flex items-center justify-center p-4 sm:p-6">
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <div class="absolute -top-32 -left-32 size-96 bg-brand-200/40 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-32 -right-32 size-96 bg-accent-200/40 rounded-full blur-3xl"></div>
        </div>
        <div class="relative w-full max-w-md">
            <div class="text-center mb-7">
                <img src="/movadone-logo.png" alt="MovadOne — Work Connected"
                     class="mx-auto h-20 w-auto object-contain mb-3" />
                <p class="text-slate-500 text-sm">Presensi & Aktivitas Harian Berbasis Proyek</p>
            </div>
            <div class="card p-7 sm:p-8">
                <slot />
            </div>
            <p class="text-center text-xs text-slate-400 mt-5">© {{ new Date().getFullYear() }} MovadOne — Internal</p>
        </div>
    </div>
</template>
