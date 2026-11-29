<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, Calendar, Search } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import DefaultLayout from '../../layouts/DefaultLayout.vue';

interface PostItem {
    id: number;
    title: string;
    slug: string;
    thumbnail: string | null;
    excerpt: string | null;
    type: string;
    published_at: string;
    category?: { name: string; slug: string } | null;
}

const props = defineProps<{
    posts: {
        data: PostItem[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    categories: Array<{ id: number; name: string; slug: string }>;
    filters: {
        search?: string;
        category?: string;
        type?: string;
    };
}>();

const search = ref(props.filters.search ?? '');
const category = ref(props.filters.category ?? '');
const type = ref(props.filters.type ?? '');

const applyFilters = () => {
    router.get(
        '/berita',
        {
            search: search.value || undefined,
            category: category.value || undefined,
            type: type.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

let debounceTimer: ReturnType<typeof setTimeout>;
watch(search, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(applyFilters, 350);
});

onBeforeUnmount(() => clearTimeout(debounceTimer));

const formatDate = (dateStr: string) => {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
};

const gridClass = computed(() => {
    if (props.posts.data.length <= 1) return 'grid-cols-1';
    if (props.posts.data.length === 2) return 'sm:grid-cols-2';
    return 'sm:grid-cols-2 lg:grid-cols-4';
});
</script>

<template>
    <Head title="Berita &amp; Pengumuman" />

    <DefaultLayout>
        <section class="pt-10 pb-8">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <span class="text-xs font-bold uppercase tracking-widest text-[#2D6A4F]">Jurnal Sekolah</span>
                <h1 class="font-serif-display font-bold text-3xl sm:text-5xl text-[#122E22] mt-1">
                    Warta, Pengumuman &amp; Prestasi
                </h1>

                <!-- Filter Bar -->
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <div class="relative flex-1 min-w-[240px]">
                        <Search class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400" aria-hidden="true" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari berita atau prestasi..."
                            class="w-full h-11 rounded-full border border-stone-200 bg-white pl-11 pr-4 text-sm text-stone-800 focus:border-[#1B4332] focus:outline-none"
                        />
                    </div>
                    <select
                        v-model="category"
                        @change="applyFilters"
                        class="h-11 rounded-full border border-stone-200 bg-white px-4 text-sm text-stone-700 focus:border-[#1B4332] focus:outline-none"
                    >
                        <option value="">Semua Kategori</option>
                        <option v-for="c in categories" :key="c.id" :value="c.slug">{{ c.name }}</option>
                    </select>
                    <select
                        v-model="type"
                        @change="applyFilters"
                        class="h-11 rounded-full border border-stone-200 bg-white px-4 text-sm text-stone-700 focus:border-[#1B4332] focus:outline-none"
                    >
                        <option value="">Semua Jenis</option>
                        <option value="news">Berita</option>
                        <option value="announcement">Pengumuman</option>
                        <option value="achievement">Prestasi</option>
                    </select>
                </div>
            </div>
        </section>

        <section class="pb-16">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div v-if="posts.data.length > 0" class="grid gap-5" :class="gridClass">
                    <Link
                        v-for="post in posts.data"
                        :key="post.id"
                        :href="`/berita/${post.slug}`"
                        class="group bg-white rounded-2xl overflow-hidden border border-stone-200 shadow-sm hover:shadow-md hover:border-[#1B4332]/40 transition flex flex-col"
                    >
                        <div v-if="post.thumbnail" class="overflow-hidden aspect-[16/9] bg-[#F4EFE4]">
                            <img
                                :src="post.thumbnail"
                                :alt="post.title"
                                class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
                                @error="(e) => ((e.target as HTMLImageElement).style.display = 'none')"
                            />
                        </div>
                        <div class="p-4 sm:p-5">
                            <div class="flex items-center justify-between gap-2 mb-2.5">
                                <span class="inline-block text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-[#EDF5F0] text-[#1B4332]">
                                    {{ post.category?.name || post.type }}
                                </span>
                                <span class="text-[11px] text-stone-500 flex items-center gap-1">
                                    <Calendar class="w-3 h-3 text-[#D95D39]" aria-hidden="true" />
                                    {{ formatDate(post.published_at) }}
                                </span>
                            </div>
                            <h2 class="font-serif-display font-bold text-base sm:text-lg text-[#122E22] group-hover:text-[#D95D39] transition leading-snug">
                                {{ post.title }}
                            </h2>
                        </div>
                    </Link>
                </div>

                <div v-else class="bg-white rounded-3xl border border-dashed border-stone-300 p-12 text-center text-sm text-stone-500">
                    Tidak ada berita yang cocok dengan filter pencarian.
                </div>

                <!-- Pagination -->
                <div v-if="posts.links && posts.links.length > 3" class="mt-10 flex flex-wrap justify-center gap-2">
                    <template v-for="(link, idx) in posts.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="px-4 py-2 rounded-full text-xs font-semibold transition"
                            :class="link.active ? 'bg-[#1B4332] text-white' : 'bg-white border border-stone-200 text-stone-700 hover:bg-[#FBF0D4]'"
                        >
                            <span v-html="link.label" />
                        </Link>
                    </template>
                </div>
            </div>
        </section>
    </DefaultLayout>
</template>
