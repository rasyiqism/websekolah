<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';
import ModernLayout from '../../layouts/ModernLayout.vue';

const props = defineProps<{
    posts: {
        data: Array<{ id: number; title: string; slug: string; thumbnail: string | null; type: string; published_at: string; category?: { name: string } | null }>;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    categories: Array<{ id: number; name: string; slug: string }>;
    filters: { search?: string; category?: string; type?: string };
}>();

const search = ref(props.filters.search ?? '');
const category = ref(props.filters.category ?? '');
const type = ref(props.filters.type ?? '');

const applyFilters = () => {
    router.get('/berita', { search: search.value || undefined, category: category.value || undefined, type: type.value || undefined }, { preserveState: true, replace: true });
};

let timer: ReturnType<typeof setTimeout>;
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(applyFilters, 350);
});
onBeforeUnmount(() => clearTimeout(timer));

const formatDate = (d: string) => (d ? new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '');
</script>

<template>
    <Head title="Berita &amp; Pengumuman" />
    <ModernLayout>
        <section class="bg-white border-b border-slate-200 py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h1 class="font-modern-display font-extrabold text-3xl text-slate-900">Berita &amp; Prestasi</h1>
                <div class="mt-5 flex flex-wrap gap-3">
                    <div class="relative flex-1 min-w-[220px]">
                        <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" aria-hidden="true" />
                        <input v-model="search" type="text" placeholder="Cari berita..." class="w-full h-10 rounded-lg border border-slate-200 pl-10 pr-4 text-sm" />
                    </div>
                    <select v-model="category" @change="applyFilters" class="h-10 rounded-lg border border-slate-200 bg-white px-3 text-sm">
                        <option value="">Semua Kategori</option>
                        <option v-for="c in categories" :key="c.id" :value="c.slug">{{ c.name }}</option>
                    </select>
                    <select v-model="type" @change="applyFilters" class="h-10 rounded-lg border border-slate-200 bg-white px-3 text-sm">
                        <option value="">Semua Jenis</option>
                        <option value="news">Berita</option>
                        <option value="announcement">Pengumuman</option>
                        <option value="achievement">Prestasi</option>
                    </select>
                </div>
            </div>
        </section>

        <section class="py-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div v-if="posts.data.length > 0" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <Link
                        v-for="post in posts.data"
                        :key="post.id"
                        :href="`/berita/${post.slug}`"
                        class="group bg-white rounded-xl overflow-hidden border border-slate-200 hover:border-slate-400 transition flex flex-col"
                    >
                        <div v-if="post.thumbnail" class="aspect-[16/9] overflow-hidden bg-slate-100">
                            <img :src="post.thumbnail" :alt="post.title" class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-300" />
                        </div>
                        <div class="p-4">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="text-[11px] font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded">{{ post.category?.name || post.type }}</span>
                                <span class="font-modern-mono text-[11px] text-slate-500">{{ formatDate(post.published_at) }}</span>
                            </div>
                            <h2 class="font-modern-display font-bold text-base text-slate-900 group-hover:text-blue-600 transition leading-snug">
                                {{ post.title }}
                            </h2>
                        </div>
                    </Link>
                </div>
                <p v-else class="text-sm text-slate-500 text-center py-10">Tidak ada berita ditemukan.</p>

                <div v-if="posts.links && posts.links.length > 3" class="mt-8 flex flex-wrap justify-center gap-2">
                    <template v-for="(link, i) in posts.links" :key="i">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold"
                            :class="link.active ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700'"
                        >
                            <span v-html="link.label" />
                        </Link>
                    </template>
                </div>
            </div>
        </section>
    </ModernLayout>
</template>
