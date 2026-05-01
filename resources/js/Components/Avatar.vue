<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: String,
    src:  String,
    size: { type: String, default: 'md' }, // sm | md | lg | xl
});

const sizeCls = {
    sm: 'size-8 text-xs',
    md: 'size-10 text-sm',
    lg: 'size-14 text-base',
    xl: 'size-20 text-lg',
};

const initials = computed(() => {
    if (!props.name) return '?';
    return props.name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((s) => s[0])
        .join('')
        .toUpperCase();
});

const gradient = computed(() => {
    const colors = ['from-blue-500 to-indigo-600', 'from-emerald-500 to-teal-600', 'from-rose-500 to-pink-600', 'from-amber-500 to-orange-600', 'from-violet-500 to-purple-600'];
    if (!props.name) return colors[0];
    const code = props.name.charCodeAt(0) % colors.length;
    return colors[code];
});
</script>

<template>
    <div :class="['relative inline-flex items-center justify-center rounded-full overflow-hidden font-semibold text-white shrink-0', sizeCls[size]]">
        <img v-if="src" :src="src" :alt="name" class="w-full h-full object-cover" />
        <div v-else :class="['w-full h-full grid place-items-center bg-gradient-to-br', gradient]">
            {{ initials }}
        </div>
    </div>
</template>
