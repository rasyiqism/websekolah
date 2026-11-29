<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Calendar, Check, Copy, Eye, Share2, User } from '@lucide/vue';
import { ref } from 'vue';
import DefaultLayout from '../../layouts/DefaultLayout.vue';
import { sanitizeHtml } from '@/lib/sanitizeHtml';

interface PostDetail {
    id: number;
    title: string;
    slug: string;
    thumbnail: string | null;
    content: string;
    views_count: number;
    published_at: string;
    category?: { name: string } | null;
    author?: { name: string } | null;
}

const props = defineProps<{
    post: PostDetail;
    relatedPosts: Array<{ id: number; title: string; slug: string; published_at: string; thumbnail?: string | null }>;
}>();

const copied = ref(false);
const copyLink = async () => {
    try {
        await navigator.clipboard.writeText(window.location.href);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch {
        // ignore clipboard error
    }
};

const shareWhatsappUrl = () => {
    const url = typeof window !== 'undefined' ? window.location.href : '';
    return `https://wa.me/?text=${encodeURIComponent(`${props.post.title} - ${url}`)}`;
};

const formatDate = (dateStr: string) => {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
};
</script>

<template>
    <Head :title="post.title" />

    <DefaultLayout>
        <!-- Editorial Article Header -->
        <section class="pt-6 pb-6 sm:pt-10 sm:pb-8">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-center gap-2.5">
                    <Link
                        href="/berita"
                        class="inline-flex items-center gap-1.5 rounded-full border border-stone-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-[#1B4332] hover:bg-[#F4EFE4] transition"
                    >
                        <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Daftar Berita</span>
                    </Link>
                    <span
                        v-if="post.category"
                        class="inline-block rounded-full bg-[#EDF5F0] border border-[#D8EAE0] px-3.5 py-1.5 text-xs font-bold text-[#1B4332]"
                    >
                        {{ post.category.name }}
                    </span>
                </div>

                <h1 class="mt-4 max-w-4xl font-serif-display text-2xl sm:text-4xl lg:text-[42px] font-bold text-[#122E22] leading-[1.18] tracking-tight">
                    {{ post.title }}
                </h1>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-4 border-b border-stone-200/80 pb-5">
                    <div class="flex flex-wrap items-center gap-4 text-xs sm:text-sm text-stone-600">
                        <span class="inline-flex items-center gap-1.5">
                            <Calendar class="h-4 w-4 text-[#D95D39]" aria-hidden="true" />
                            {{ formatDate(post.published_at) }}
                        </span>
                        <span v-if="post.author" class="inline-flex items-center gap-1.5">
                            <User class="h-4 w-4 text-[#2D6A4F]" aria-hidden="true" />
                            {{ post.author.name }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <Eye class="h-4 w-4 text-stone-400" aria-hidden="true" />
                            {{ post.views_count }} kali dibaca
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="copyLink"
                            class="inline-flex items-center gap-1.5 rounded-full border border-stone-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-stone-700 hover:bg-[#F4EFE4] transition"
                        >
                            <Check v-if="copied" class="h-3.5 w-3.5 text-[#2D6A4F]" aria-hidden="true" />
                            <Copy v-else class="h-3.5 w-3.5 text-stone-500" aria-hidden="true" />
                            <span>{{ copied ? 'Tersalin' : 'Salin Tautan' }}</span>
                        </button>
                        <a
                            :href="shareWhatsappUrl()"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#EDF5F0] border border-[#D8EAE0] px-3.5 py-1.5 text-xs font-semibold text-[#1B4332] hover:bg-[#D8EAE0] transition"
                        >
                            <Share2 class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Bagikan</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2-Column Editorial Content + Sidebar -->
        <section class="pb-16">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-8 items-start">
                <!-- Main Article Card (Full-Edge Mobile) -->
                <article class="lg:col-span-8 min-w-0 -mx-4 sm:mx-0 bg-white border-y sm:border border-stone-200 rounded-none sm:rounded-3xl overflow-hidden shadow-sm">
                    <div v-if="post.thumbnail" class="aspect-[16/9] w-full overflow-hidden bg-[#F4EFE4]">
                        <img
                            :src="post.thumbnail"
                            :alt="post.title"
                            class="w-full h-full object-cover"
                            @error="(e) => ((e.target as HTMLImageElement).style.display = 'none')"
                        />
                    </div>

                    <div class="p-5 sm:p-8 lg:p-10">
                        <div class="editorial-content text-stone-700" v-html="sanitizeHtml(post.content)" />
                    </div>
                </article>

                <!-- Sticky Sidebar -->
                <aside class="lg:col-span-4 min-w-0 space-y-6 lg:sticky lg:top-24">
                    <!-- Related Posts -->
                    <div v-if="relatedPosts && relatedPosts.length > 0" class="bg-white border border-stone-200 rounded-3xl p-5 sm:p-6 shadow-sm">
                        <span class="text-[11px] font-bold uppercase tracking-widest text-[#D95D39]">Bacaan Lainnya</span>
                        <h2 class="font-serif-display text-xl font-bold text-[#122E22] mt-0.5 mb-4">Berita Terkait</h2>
                        <div class="divide-y divide-stone-100">
                            <Link
                                v-for="rel in relatedPosts"
                                :key="rel.id"
                                :href="`/berita/${rel.slug}`"
                                class="group block py-3 first:pt-0 last:pb-0"
                            >
                                <p class="font-serif-display font-bold text-sm text-[#122E22] group-hover:text-[#D95D39] transition line-clamp-2 leading-snug">
                                    {{ rel.title }}
                                </p>
                                <p class="mt-1 text-xs text-stone-500 flex items-center gap-1">
                                    <Calendar class="h-3 w-3 text-[#2D6A4F]" aria-hidden="true" />
                                    {{ formatDate(rel.published_at) }}
                                </p>
                            </Link>
                        </div>
                    </div>

                    <!-- Mini PPDB Card -->
                    <div class="bg-[#1B4332] text-white rounded-3xl p-6 shadow-md space-y-3">
                        <span class="font-hand text-xl text-[#E9B44C] block">Informasi Penerimaan</span>
                        <h3 class="font-serif-display font-bold text-xl leading-snug">
                            Tertarik Bergabung Bersama Kami?
                        </h3>
                        <p class="text-xs text-[#D8EAE0] leading-relaxed">
                            Cek jadwal gelombang, persyaratan berkas, dan daftar PPDB secara online.
                        </p>
                        <Link
                            href="/ppdb"
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#E9B44C] hover:bg-[#D69E2E] px-5 py-2.5 text-xs font-bold text-[#122E22] transition"
                        >
                            <span>Lihat Info PPDB</span>
                            <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                        </Link>
                    </div>
                </aside>
            </div>
        </section>
    </DefaultLayout>
</template>

<style scoped>
.editorial-content :deep(p) {
    margin-bottom: 1.15rem;
    font-size: 1rem;
    line-height: 1.75;
    color: #44403c;
}
.editorial-content :deep(h2) {
    margin-top: 1.75rem;
    margin-bottom: 0.75rem;
    font-family: 'Fraunces', Georgia, serif;
    font-size: 1.375rem;
    font-weight: 700;
    color: #122e22;
}
.editorial-content :deep(h3) {
    margin-top: 1.4rem;
    margin-bottom: 0.5rem;
    font-family: 'Fraunces', Georgia, serif;
    font-size: 1.15rem;
    font-weight: 700;
    color: #1b4332;
}
.editorial-content :deep(ul),
.editorial-content :deep(ol) {
    margin-bottom: 1.15rem;
    padding-left: 1.4rem;
    color: #44403c;
}
.editorial-content :deep(ul) {
    list-style-type: disc;
}
.editorial-content :deep(ol) {
    list-style-type: decimal;
}
.editorial-content :deep(li) {
    margin-bottom: 0.4rem;
    line-height: 1.65;
}
.editorial-content :deep(blockquote) {
    margin: 1.5rem 0;
    border-left: 4px solid #e9b44c;
    background-color: #fbf8f1;
    padding: 1rem 1.25rem;
    border-radius: 0 1rem 1rem 0;
    font-style: italic;
    color: #122e22;
}
.editorial-content :deep(a) {
    color: #d95d39;
    font-weight: 600;
    text-decoration: underline;
    text-underline-offset: 3px;
}
.editorial-content :deep(strong) {
    color: #122e22;
    font-weight: 700;
}
</style>
