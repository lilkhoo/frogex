<script setup>
defineProps({
    label: String,
    value: [String, Number],
    sublabel: String,
    icon: Object,
    accent: { type: String, default: 'brand' }, // brand | success | warning | danger | info
    suffix: String,
    delta: { type: String, default: '' },        // misal "+12%" — opsional pill di kanan atas
    deltaTone: { type: String, default: 'success' }, // success | warning | danger | info
});

/* Icon background: gradient lembut + ring halus → terasa hidup tanpa berisik.
 * Glow border (ring) muncul saat hover untuk efek premium. */
const accentIconBg = {
    brand:   'bg-gradient-to-br from-brand-100 via-brand-50 to-white text-brand-700 ring-1 ring-brand-100',
    success: 'bg-gradient-to-br from-emerald-100 via-emerald-50 to-white text-emerald-700 ring-1 ring-emerald-100',
    warning: 'bg-gradient-to-br from-amber-100 via-amber-50 to-white text-amber-700 ring-1 ring-amber-100',
    danger:  'bg-gradient-to-br from-rose-100 via-rose-50 to-white text-rose-700 ring-1 ring-rose-100',
    info:    'bg-gradient-to-br from-sky-100 via-sky-50 to-white text-sky-700 ring-1 ring-sky-100',
};

const accentGlow = {
    brand:   'hover:shadow-brand-200/60 hover:ring-brand-200/70',
    success: 'hover:shadow-emerald-200/60 hover:ring-emerald-200/70',
    warning: 'hover:shadow-amber-200/60 hover:ring-amber-200/70',
    danger:  'hover:shadow-rose-200/60 hover:ring-rose-200/70',
    info:    'hover:shadow-sky-200/60 hover:ring-sky-200/70',
};

const accentBlob = {
    brand:   'bg-brand-200/40',
    success: 'bg-emerald-200/40',
    warning: 'bg-amber-200/40',
    danger:  'bg-rose-200/40',
    info:    'bg-sky-200/40',
};

const deltaTonePill = {
    success: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100',
    warning: 'bg-amber-50 text-amber-700 ring-1 ring-amber-100',
    danger:  'bg-rose-50 text-rose-700 ring-1 ring-rose-100',
    info:    'bg-sky-50 text-sky-700 ring-1 ring-sky-100',
};
</script>

<template>
    <div :class="[
        'group relative overflow-hidden rounded-2xl bg-white p-5 flex items-center gap-4',
        'ring-1 ring-slate-100 shadow-[0_1px_2px_rgba(15,23,42,0.04),0_8px_24px_-12px_rgba(15,23,42,0.08)]',
        'transition-all duration-300 ease-out cursor-default',
        'hover:-translate-y-0.5 hover:shadow-[0_2px_4px_rgba(15,23,42,0.04),0_18px_40px_-12px_rgba(15,23,42,0.18)]',
        accentGlow[accent],
    ]">
        <!-- Decorative soft blob — hidup di hover, lembut saat idle -->
        <div :class="['pointer-events-none absolute -top-12 -right-8 size-32 rounded-full blur-2xl opacity-60 group-hover:opacity-90 transition-opacity duration-500',
                       accentBlob[accent]]"></div>

        <!-- Icon — gradient bg + ring + halo glow saat hover -->
        <div :class="['relative shrink-0 size-14 rounded-2xl grid place-items-center transition-all duration-300',
                       'group-hover:scale-[1.04] group-hover:rotate-[-3deg]', accentIconBg[accent]]">
            <component :is="icon" v-if="icon" class="size-7 drop-shadow-sm" stroke-width="1.8" />
        </div>

        <div class="relative flex-1 min-w-0">
            <div class="flex items-center gap-2">
                <p class="text-[10px] uppercase tracking-[0.08em] text-slate-500 font-semibold">{{ label }}</p>
                <span v-if="delta" :class="['text-[10px] font-bold px-1.5 py-0.5 rounded-full whitespace-nowrap',
                                            deltaTonePill[deltaTone] ?? deltaTonePill.success]">
                    {{ delta }}
                </span>
            </div>
            <p class="text-[28px] font-extrabold text-slate-800 leading-tight mt-1 tabular-nums">
                {{ value }}<span v-if="suffix" class="text-sm font-semibold text-slate-400 ml-1">{{ suffix }}</span>
            </p>
            <p v-if="sublabel" class="text-xs text-slate-500 mt-0.5">{{ sublabel }}</p>
        </div>
    </div>
</template>
