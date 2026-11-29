<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const page = usePage();
const settings = computed(() => page.props.schoolSettings ?? {});
const schoolName = computed(() => settings.value.school_name || 'SIM Sekolah');
const npsn = computed(() => settings.value.school_npsn || 'PORTAL');
</script>

<template>
    <div class="flex items-center gap-2.5 overflow-hidden">
        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-foreground text-background">
            <AppLogoIcon class="h-5 w-5" />
        </div>
        <div class="min-w-0 text-left">
            <span class="block truncate text-sm font-bold tracking-tight text-foreground">
                {{ schoolName }}
            </span>
            <span class="block truncate font-mono text-[10px] tracking-wider text-muted-foreground">
                {{ npsn }}
            </span>
        </div>
    </div>
</template>
