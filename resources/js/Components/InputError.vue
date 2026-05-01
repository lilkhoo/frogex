<script setup>
defineProps({ message: String });
</script>
<template>
    <p v-if="message" class="text-xs text-rose-600 mt-1.5 flex items-center gap-1">
        <svg class="size-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>
        {{ message }}
    </p>
</template>
