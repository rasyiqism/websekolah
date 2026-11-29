<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Images } from '@lucide/vue';
import DefaultLayout from '../../layouts/DefaultLayout.vue';

defineProps<{
    galleries: {
        data: Array<{
            id: number;
            title: string;
            slug: string;
            cover_image: string | null;
            description: string | null;
            items_count: number;
        }>;
    };
}>();

const tilts = ['sm:-rotate-1', 'sm:rotate-1', 'sm:-rotate-2', 'sm:rotate-2'];
</script>

<template>
    <Head title="Galeri Kegiatan" />

    <DefaultLayout>
        <section class="pt-10 pb-8">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <span class="font-hand text-2xl text-[#D95D39] block">Dokumentasi Momen Berharga</span>
                <h1 class="font-serif-display font-bold text-3xl sm:text-5xl text-[#122E22] mt-1">
                    Galeri Kegiatan Sekolah
                </h1>
            </div>
        </section>

        <section class="pb-16">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div v-if="galleries.data.length > 0" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-8 items-start">
                    <Link
                        v-for="(gal, idx) in galleries.data"
                        :key="gal.id"
                        :href="`/galeri/${gal.slug}`"
                        class="group block bg-white p-3.5 pb-5 rounded-2xl border border-stone-200 polaroid-shadow hover:rotate-0 transition duration-300"
                        :class="tilts[idx % tilts.length]"
                    >
                        <div class="aspect-[4/3] overflow-hidden rounded-xl bg-[#F4EFE4]">
                            <img
                                v-if="gal.cover_image"
                                :src="gal.cover_image"
                                :alt="gal.title"
                                class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                            />
                            <div v-else class="w-full h-full flex items-center justify-center text-stone-400">
                                <Images class="w-8 h-8" aria-hidden="true" />
                            </div>
                        </div>
                        <div class="pt-3.5 px-1">
                            <span class="text-[11px] font-bold uppercase tracking-widest text-[#D95D39]">
                                {{ gal.items_count }} Item
                            </span>
                            <h2 class="font-hand text-2xl text-[#122E22] leading-tight mt-0.5 truncate">
                                {{ gal.title }}
                            </h2>
                            <p v-if="gal.description" class="mt-1 text-xs text-stone-600 line-clamp-2">
                                {{ gal.description }}
                            </p>
                        </div>
                    </Link>
                </div>

                <div v-else class="bg-white rounded-3xl border border-dashed border-stone-300 p-12 text-center text-sm text-stone-500">
                    Belum ada album galeri yang dipublikasikan.
                </div>
            </div>
        </section>
    </DefaultLayout>
</template>
