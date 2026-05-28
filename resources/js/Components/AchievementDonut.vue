<script setup>
import { computed } from 'vue';
import { useTween } from '@/Composables/useTween';

const props = defineProps({
    percent:  { type: Number, default: 0 },
    label:    { type: String, default: '' },
    sub:      { type: String, default: '' },
    size:     { type: Number, default: 140 },
    stroke:   { type: Number, default: 12 },
    color:    { type: String, default: '' },
});

const isAchieved = computed(() => props.percent >= 100);

const ringColor = computed(() => {
    switch (props.color) {
        case 'green':  return '#10b981';
        case 'red':    return '#ef4444';
        case 'accent': return '#7c2aed';
        case 'brand':
        default:       return '#2926b3';
    }
});

const radius = computed(() => (props.size - props.stroke) / 2);
const circ   = computed(() => 2 * Math.PI * radius.value);

/* Animated percent (0..target) — drives both arc length & label number */
const tweenedPercent = useTween(() => Math.min(100, Math.max(0, props.percent)), { duration: 800 });

const filled = computed(() => (tweenedPercent.value / 100) * circ.value);
const dasharray = computed(() => `${filled.value} ${circ.value - filled.value}`);
const labelPercent = computed(() => Math.round(tweenedPercent.value));
</script>

<template>
    <div class="inline-flex flex-col items-center">
        <div class="relative" :style="`width:${size}px;height:${size}px`">
            <svg :viewBox="`0 0 ${size} ${size}`" :width="size" :height="size" class="-rotate-90">
                <circle
                    :cx="size/2" :cy="size/2" :r="radius"
                    fill="none" stroke="#e2e8f0" :stroke-width="stroke" />
                <circle
                    :cx="size/2" :cy="size/2" :r="radius"
                    fill="none" :stroke="ringColor" :stroke-width="stroke"
                    stroke-linecap="round"
                    :stroke-dasharray="dasharray" />
            </svg>
            <div class="absolute inset-0 grid place-items-center">
                <div class="text-center">
                    <p class="text-2xl font-bold tabular-nums text-slate-800">{{ labelPercent }}%</p>
                    <p v-if="sub" class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">{{ sub }}</p>
                </div>
            </div>
        </div>
        <p v-if="label" class="text-xs font-medium text-slate-700 mt-2 text-center">{{ label }}</p>
        <span :class="['mt-1 text-[10px] uppercase tracking-wider font-bold rounded-full px-2 py-0.5',
            isAchieved ? 'bg-emerald-50 text-emerald-700' : 'bg-brand-50 text-brand-700']">
            {{ isAchieved ? 'Achieved' : 'Non Achieved' }}
        </span>
    </div>
</template>
