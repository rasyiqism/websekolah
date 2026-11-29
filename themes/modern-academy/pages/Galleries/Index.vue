<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Images } from '@lucide/vue';
import ModernLayout from '../../layouts/ModernLayout.vue';

defineProps<{
    galleries: { data: Array<{ id: number; title: string; slug: string; cover_image: string | null; description: string | null; items_count: number }> };
}>();
</script>

<template>
    <Head title="Galeri Kegiatan" />
    <ModernLayout>
        <section class="bg-white border-b border-slate-200 py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h1 class="font-modern-display font-extrabold text-3xl text-slate-900">Galeri Kegiatan</h1>
            </div>
        </section>
        <section class="py-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div v-if="galleries.data.length > 0" class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <Link
                        v-for="g in galleries.data"
                        :key="g.id"
                        :href="`/galeri/${g.slug}`"
                        class="group bg-white border border-slate-200 rounded-xl overflow-hidden hover:border-slate-400 transition"
                    >
                        <div class="aspect-[4/3] bg-slate-100 overflow-hidden">
                            <img v-if="g.cover_image" :src="g.cover_image" :alt="g.title" class="w-full h-full object-cover group-hover:scale-[1.03] transition" />
                            <div v-else class="w-full h-full flex items-center justify-center text-slate-400"><Images class="w-8 h-8" /></div>
                        </div>
                        <div class="p-4">
                            <span class="font-modern-mono text-[11px] text-emerald-700 font-semibold">{{ g.items_count }} Item</span>
                            <h2 class="font-modern-display font-bold text-sm text-slate-900 mt-1">{{ g.title }}</h2>
                        </div>
                    </Link>
                </div>
                <p v-else class="text-sm text-slate-500 text-center py-10">Belum ada album galeri.</p>
            </div>
        </section>
    </ModernLayout>
</template>
