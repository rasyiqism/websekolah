<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Download, FileText } from '@lucide/vue';
import DefaultLayout from '../layouts/DefaultLayout.vue';

defineProps<{
    downloads: Array<{
        id: number;
        title: string;
        description: string | null;
        file_path: string;
        file_size: string | null;
        download_count: number;
    }>;
}>();
</script>

<template>
    <Head title="Pusat Unduhan" />

    <DefaultLayout>
        <section class="pt-10 pb-8">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <span class="text-xs font-bold uppercase tracking-widest text-[#D95D39]">Dokumen Resmi</span>
                <h1 class="font-serif-display font-bold text-3xl sm:text-5xl text-[#122E22] mt-1">
                    Pusat Unduhan
                </h1>
                <p class="mt-2 text-sm sm:text-base text-stone-600">
                    Brosur, panduan akademik, kalender pendidikan, dan formulir administrasi sekolah.
                </p>
            </div>
        </section>

        <section class="pb-16">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div v-if="downloads.length > 0" class="grid gap-4">
                    <div
                        v-for="doc in downloads"
                        :key="doc.id"
                        class="bg-white border border-stone-200 rounded-3xl p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:border-[#1B4332] transition"
                    >
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-[#EDF5F0] text-[#1B4332] flex items-center justify-center shrink-0">
                                <FileText class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div>
                                <h2 class="font-serif-display font-bold text-lg text-[#122E22]">{{ doc.title }}</h2>
                                <p v-if="doc.description" class="mt-0.5 text-sm text-stone-600">{{ doc.description }}</p>
                                <p v-if="doc.file_size" class="mt-1 font-mono text-xs text-stone-400">
                                    Ukuran: {{ doc.file_size }}
                                </p>
                            </div>
                        </div>
                        <a
                            :href="`/storage/${doc.file_path}`"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-full bg-[#1B4332] hover:bg-[#122E22] px-5 py-2.5 text-xs sm:text-sm font-semibold text-white transition active:scale-[0.98]"
                        >
                            <Download class="w-4 h-4" aria-hidden="true" />
                            <span>Unduh Berkas</span>
                        </a>
                    </div>
                </div>

                <div v-else class="bg-white rounded-3xl border border-dashed border-stone-300 p-12 text-center text-sm text-stone-500">
                    Belum ada dokumen yang tersedia untuk diunduh.
                </div>
            </div>
        </section>
    </DefaultLayout>
</template>
