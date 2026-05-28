<script setup>
import { ref } from 'vue';
import { LockClosedIcon, EyeIcon, EyeSlashIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    modelValue:   { type: String, default: '' },
    id:           { type: String, default: null },
    autocomplete: { type: String, default: 'current-password' },
    placeholder:  { type: String, default: '••••••••' },
    showLockIcon: { type: Boolean, default: true },
    autofocus:    { type: Boolean, default: false },
    disabled:     { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);

const visible = ref(false);
</script>

<template>
    <div class="relative">
        <LockClosedIcon
            v-if="showLockIcon"
            class="size-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"
        />
        <input
            :id="id"
            :value="modelValue"
            :type="visible ? 'text' : 'password'"
            :autocomplete="autocomplete"
            :placeholder="placeholder"
            :autofocus="autofocus"
            :disabled="disabled"
            :class="['input', showLockIcon ? 'pl-10' : '', 'pr-11']"
            @input="$emit('update:modelValue', $event.target.value)"
        />
        <button
            type="button"
            tabindex="-1"
            :aria-label="visible ? 'Sembunyikan password' : 'Tampilkan password'"
            :title="visible ? 'Sembunyikan password' : 'Tampilkan password'"
            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-brand-700 focus:text-brand-700 focus:outline-none transition-colors"
            @click="visible = !visible"
        >
            <EyeSlashIcon v-if="visible" class="size-4" />
            <EyeIcon v-else class="size-4" />
        </button>
    </div>
</template>
