<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Calendar, Eye, User } from '@lucide/vue';
import ModernLayout from '../../layouts/ModernLayout.vue';
import { sanitizeHtml } from '@/lib/sanitizeHtml';

defineProps<{
    post: { id: number; title: string; thumbnail: string | null; content: string; views_count: number; published_at: string; category?: { name: string } | null; author?: { name: string } | null };
    relatedPosts: Array<{ id: number; title: string; slug: string; published_at: string }>;
}>();

const formatDate = (d: string) => (d ? new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '');
</script>

<template>
    <Head :title="post.title" />
    <ModernLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
            <Link href="/berita" class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 hover:text-blue-700">
                <ArrowLeft class="w-4 h-4" aria-hidden="true" /> Kembali ke Berita
            </Link>

            <div class="mt-5 grid lg:grid-cols-12 gap-8 items-start">
                <article class="lg:col-span-8 -mx-4 sm:mx-0 bg-white border-y sm:border border-slate-200 rounded-none sm:rounded-2xl overflow-hidden">
                    <div v-if="post.thumbnail" class="aspect-[16/9] bg-slate-100">
                        <img :src="post.thumbnail" :alt="post.title" class="w-full h-full object-cover" />
                    </div>
                    <div class="p-5 sm:p-8">
                        <span v-if="post.category" class="inline-block rounded bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700">{{ post.category.name }}</span>
                        <h1 class="mt-3 font-modern-display font-extrabold text-2xl sm:text-3xl text-slate-900 leading-tight">{{ post.title }}</h1>
                        <div class="mt-3 flex flex-wrap gap-4 text-xs text-slate-500 border-b border-slate-100 pb-4">
                            <span class="inline-flex items-center gap-1"><Calendar class="w-3.5 h-3.5" aria-hidden="true" /> {{ formatDate(post.published_at) }}</span>
                            <span v-if="post.author" class="inline-flex items-center gap-1"><User class="w-3.5 h-3.5" aria-hidden="true" /> {{ post.author.name }}</span>
                            <span class="inline-flex items-center gap-1"><Eye class="w-3.5 h-3.5" aria-hidden="true" /> {{ post.views_count }}x</span>
                        </div>
                        <div class="mt-6 space-y-4 text-sm sm:text-base text-slate-700 leading-relaxed" v-html="sanitizeHtml(post.content)" />
                    </div>
                </article>

                <aside class="lg:col-span-4 space-y-5">
                    <div v-if="relatedPosts?.length" class="bg-white border border-slate-200 rounded-2xl p-5">
                        <h2 class="font-modern-display font-bold text-base text-slate-900 mb-3">Berita Terkait</h2>
                        <div class="divide-y divide-slate-100">
                            <Link v-for="r in relatedPosts" :key="r.id" :href="`/berita/${r.slug}`" class="block py-2.5 first:pt-0 last:pb-0 group">
                                <p class="text-sm font-semibold text-slate-900 group-hover:text-blue-600">{{ r.title }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ formatDate(r.published_at) }}</p>
                            </Link>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </ModernLayout>
</template>
