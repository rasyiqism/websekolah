<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Download, FileText } from '@lucide/vue';
import ModernLayout from '../layouts/ModernLayout.vue';

defineProps<{
    downloads: Array<{ id: number; title: string; description: string | null; file_path: string; file_size: string | null }>;
}>();
</script>

<template>
    <Head title="Pusat Unduhan" />
    <ModernLayout>
        <section class="bg-white border-b border-slate-200 py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h1 class="font-modern-display font-extrabold text-3xl text-slate-900">Pusat Unduhan</h1>
            </div>
        </section>
        <section class="py-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div v-if="downloads.length > 0" class="bg-white border border-slate-200 rounded-xl divide-y divide-slate-200">
                    <div v-for="doc in downloads" :key="doc.id" class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <FileText class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" aria-hidden="true" />
                            <div>
                                <h2 class="font-bold text-sm text-slate-900">{{ doc.title }}</h2>
                                <p v-if="doc.description" class="text-xs text-slate-600 mt-0.5">{{ doc.description }}</p>
                                <p v-if="doc.file_size" class="font-modern-mono text-[11px] text-slate-400 mt-1">{{ doc.file_size }}</p>
                            </div>
                        </div>
                        <a :href="`/storage/${doc.file_path}`" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 shrink-0">
                            <Download class="w-3.5 h-3.5" aria-hidden="true" /> Unduh
                        </a>
                    </div>
                </div>
                <p v-else class="text-sm text-slate-500 text-center py-10">Belum ada dokumen tersedia.</p>
            </div>
        </section>
    </ModernLayout>
</template>
