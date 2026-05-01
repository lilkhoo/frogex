<script setup>
defineProps({ title: String });
</script>

<template>
    <div class="min-h-screen bg-gradient-to-br from-brand-50 via-surface to-brand-100 flex items-center justify-center p-4 sm:p-6">
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <div class="absolute -top-32 -left-32 size-96 bg-brand-200/40 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-32 -right-32 size-96 bg-brand-300/30 rounded-full blur-3xl"></div>
        </div>
        <div class="relative w-full max-w-md">
            <div class="text-center mb-7">
                <div class="inline-flex items-center gap-2.5 mb-3">
                    <div class="size-12 bg-brand-700 rounded-2xl grid place-items-center text-white text-2xl font-bold shadow-soft">M</div>
                    <span class="text-2xl font-bold text-brand-900">MKNFroge</span>
                </div>
                <p class="text-slate-500 text-sm">Presensi & Aktivitas Harian Berbasis Proyek</p>
            </div>
            <div class="card p-7 sm:p-8">
                <slot />
            </div>
            <p class="text-center text-xs text-slate-400 mt-5">© {{ new Date().getFullYear() }} MKNFroge — Internal</p>
        </div>
    </div>
</template>
