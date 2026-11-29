<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineProps<{
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 32 32"
        fill="none"
        :class="$props.class"
        aria-hidden="true"
    >
        <rect x="3" y="3" width="26" height="26" rx="6" stroke="currentColor" stroke-width="2.2" />
        <path d="M10 11.5H22M10 16H18M10 20.5H15" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
        <circle cx="21" cy="20.5" r="2.5" class="fill-emerald-500" />
    </svg>
</template>
