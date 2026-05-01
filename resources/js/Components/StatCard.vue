<script setup>
defineProps({
    label: String,
    value: [String, Number],
    sublabel: String,
    icon: Object,
    accent: { type: String, default: 'brand' }, // brand | success | warning | danger | info
    suffix: String,
});

const accentRing = {
    brand:   'bg-brand-50 text-brand-700',
    success: 'bg-emerald-50 text-emerald-700',
    warning: 'bg-amber-50 text-amber-700',
    danger:  'bg-rose-50 text-rose-700',
    info:    'bg-sky-50 text-sky-700',
};
</script>

<template>
    <div class="card p-5 flex items-center gap-4">
        <div :class="['shrink-0 size-12 rounded-2xl grid place-items-center', accentRing[accent]]">
            <component :is="icon" v-if="icon" class="size-6" />
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-xs uppercase tracking-wider text-slate-500 font-medium">{{ label }}</p>
            <p class="text-2xl font-bold text-slate-800 leading-tight mt-0.5">
                {{ value }}<span v-if="suffix" class="text-sm font-medium text-slate-400 ml-1">{{ suffix }}</span>
            </p>
            <p v-if="sublabel" class="text-xs text-slate-500 mt-0.5">{{ sublabel }}</p>
        </div>
    </div>
</template>
