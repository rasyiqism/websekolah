<script setup lang="ts">
import { computed } from 'vue';

export interface StatItem {
    label: string;
    value: string | number;
    tone?: 'default' | 'emerald' | 'amber' | 'red';
}

const props = defineProps<{
    items: StatItem[];
}>();

const gridClass = computed(() => {
    const count = props.items.length;
    if (count <= 2) return 'sm:grid-cols-2';
    if (count === 3) return 'sm:grid-cols-3';
    if (count === 4) return 'sm:grid-cols-4';
    return 'sm:grid-cols-5';
});

const toneClass = (tone?: StatItem['tone']) => {
    if (tone === 'emerald') return 'text-emerald-600 dark:text-emerald-400';
    if (tone === 'amber') return 'text-amber-600 dark:text-amber-400';
    if (tone === 'red') return 'text-destructive';
    return 'text-foreground';
};
</script>

<template>
    <div
        class="flex snap-x snap-mandatory overflow-x-auto divide-x divide-border bg-card sm:grid print:hidden"
        :class="gridClass"
    >
        <div
            v-for="item in items"
            :key="item.label"
            class="min-w-[160px] shrink-0 snap-start px-4 py-3 sm:min-w-0 sm:px-5"
        >
            <p class="text-[11px] font-medium text-muted-foreground">{{ item.label }}</p>
            <p class="mt-0.5 font-mono text-lg font-bold tabular-nums" :class="toneClass(item.tone)">
                {{ item.value }}
            </p>
        </div>
    </div>
</template>
