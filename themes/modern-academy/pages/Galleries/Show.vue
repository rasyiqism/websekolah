<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import ModernLayout from '../../layouts/ModernLayout.vue';

defineProps<{
    gallery: {
        id: number;
        title: string;
        description: string | null;
        items: Array<{ id: number; type: 'photo' | 'video'; file_path: string | null; video_url: string | null; caption: string | null }>;
    };
}>();

const youtubeEmbedUrl = (url: string | null) => {
    const m = url?.match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{6,})/);
    return m ? `https://www.youtube.com/embed/${m[1]}` : null;
};
</script>

<template>
    <Head :title="gallery.title" />
    <ModernLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <Link href="/galeri" class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600">
                <ArrowLeft class="w-4 h-4" aria-hidden="true" /> Kembali ke Galeri
            </Link>
            <h1 class="mt-3 font-modern-display font-extrabold text-3xl text-slate-900">{{ gallery.title }}</h1>
            <p v-if="gallery.description" class="mt-2 text-sm text-slate-600">{{ gallery.description }}</p>
            <div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <div v-for="item in gallery.items" :key="item.id" class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                    <img v-if="item.type === 'photo' && item.file_path" :src="item.file_path" :alt="item.caption || gallery.title" class="aspect-[4/3] w-full object-cover" />
                    <iframe v-else-if="item.type === 'video' && youtubeEmbedUrl(item.video_url)" :src="youtubeEmbedUrl(item.video_url)!" class="aspect-video w-full" allowfullscreen />
                    <p v-if="item.caption" class="p-3 text-xs text-slate-600">{{ item.caption }}</p>
                </div>
            </div>
        </div>
    </ModernLayout>
</template>
