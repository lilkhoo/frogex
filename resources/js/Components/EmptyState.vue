<script setup>
defineProps({
    title: { type: String, default: 'Belum ada data' },
    description: String,
    icon: Object,
});
</script>

<template>
    <div class="text-center py-10 px-6">
        <div class="mx-auto size-14 rounded-2xl bg-brand-50 grid place-items-center text-brand-600">
            <component :is="icon" v-if="icon" class="size-7" />
            <svg v-else class="size-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V7a2 2 0 00-2-2H6a2 2 0 00-2 2v10a2 2 0 002 2h6m4-6h.01M16 21l-2.5-2.5M14.5 18.5a3.5 3.5 0 117 0 3.5 3.5 0 01-7 0z" />
            </svg>
        </div>
        <p class="mt-3 text-base font-semibold text-slate-700">{{ title }}</p>
        <p v-if="description" class="text-sm text-slate-500 mt-1 max-w-sm mx-auto">{{ description }}</p>
        <slot />
    </div>
</template>
