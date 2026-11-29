<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { resolveThemePage } from '@/lib/themeLoader';

defineOptions({ inheritAttrs: false });

const page = usePage();
const settings = computed(() => page.props.schoolSettings ?? {});
const activeThemeId = computed(() => settings.value.active_theme || 'default');
const ActiveView = computed(() => resolveThemePage(activeThemeId.value, 'Galleries/Index'));
</script>

<template>
    <component :is="ActiveView" v-bind="$attrs" />
</template>
