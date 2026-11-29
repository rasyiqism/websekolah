<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import DefaultLayout from '../../layouts/DefaultLayout.vue';

defineProps<{
    gallery: {
        id: number;
        title: string;
        description: string | null;
        items: Array<{
            id: number;
            type: 'photo' | 'video';
            file_path: string | null;
            video_url: string | null;
            caption: string | null;
        }>;
    };
}>();

const youtubeEmbedUrl = (url: string | null): string | null => {
    if (!url) return null;
    const match = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{6,})/);
    return match ? `https://www.youtube.com/embed/${match[1]}` : null;
};
</script>

<template>
    <Head :title="gallery.title" />

    <DefaultLayout>
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
            <Link href="/galeri" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#1B4332] hover:text-[#D95D39] transition">
                <ArrowLeft class="h-4 w-4" aria-hidden="true" /> Kembali ke Galeri
            </Link>

            <h1 class="mt-4 font-serif-display text-3xl sm:text-4xl font-bold text-[#122E22]">{{ gallery.title }}</h1>
            <p v-if="gallery.description" class="mt-2 max-w-3xl text-stone-600">{{ gallery.description }}</p>

            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="item in gallery.items"
                    :key="item.id"
                    class="bg-white p-3 pb-4 rounded-2xl border border-stone-200 polaroid-shadow"
                >
                    <img
                        v-if="item.type === 'photo' && item.file_path"
                        :src="item.file_path"
                        :alt="item.caption || gallery.title"
                        class="aspect-[4/3] w-full rounded-xl object-cover"
                    />
                    <iframe
                        v-else-if="item.type === 'video' && youtubeEmbedUrl(item.video_url)"
                        :src="youtubeEmbedUrl(item.video_url)!"
                        class="aspect-video w-full rounded-xl"
                        allowfullscreen
                    />
                    <p v-if="item.caption" class="pt-3 px-1 font-hand text-xl text-[#122E22]">
                        {{ item.caption }}
                    </p>
                </div>
            </div>
        </div>
    </DefaultLayout>
</template>
