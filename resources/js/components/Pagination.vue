<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

defineProps<{
    links?: PaginationLink[];
}>();
</script>

<template>
    <nav v-if="links && links.length > 3" aria-label="Pagination" class="flex flex-wrap items-center justify-end gap-1 border-t bg-card px-4 py-3 sm:px-6">
        <template v-for="(link, idx) in links" :key="idx">
            <span
                v-if="!link.url"
                class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border px-2.5 text-xs text-muted-foreground opacity-50"
                v-html="link.label"
            />
            <Link
                v-else
                :href="link.url"
                preserve-scroll
                class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border px-2.5 text-xs font-medium transition"
                :class="link.active ? 'border-foreground bg-foreground text-background' : 'bg-background hover:bg-muted'"
                v-html="link.label"
            />
        </template>
    </nav>
</template>
