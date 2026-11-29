<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Award,
    Building2,
    Calendar,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronUp,
    Clock,
    Compass,
    Images,
    Quote,
    ShieldCheck,
    Sparkles,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ModernLayout from '../layouts/ModernLayout.vue';
import type { AgendaItem, BannerItem, GalleryItem, PostItem, TestimonialItem } from '@/types/public';

const props = defineProps<{
    banners: BannerItem[];
    latestPosts: PostItem[];
    achievements: PostItem[];
    galleries: GalleryItem[];
    agendas?: AgendaItem[];
    testimonials?: TestimonialItem[];
}>();

const page = usePage();
const settings = computed(() => page.props.schoolSettings ?? {});

// Hero Slide Switcher
const slideIdx = ref(0);
const slides = computed(() => {
    if (props.banners && props.banners.length > 0) {
        return props.banners.map((b) => ({
            img: b.image_path || '/images/demo/hero-1.jpg',
            title: b.title || settings.value.school_name || 'Portal Akademik Sekolah',
            subtitle: b.subtitle || settings.value.school_tagline || '',
            link: b.button_link || '/ppdb',
        }));
    }
    return [
        {
            img: '/images/demo/hero-1.jpg',
            title: settings.value.school_name || 'Akademia Nusantara',
            subtitle: settings.value.school_tagline || 'Mencetak generasi unggul, berkarakter, dan siap bersaing global.',
            link: '/ppdb',
        },
    ];
});
const activeSlide = computed(() => slides.value[slideIdx.value] || slides.value[0]);
const nextSlide = () => (slideIdx.value = (slideIdx.value + 1) % slides.value.length);
const prevSlide = () => (slideIdx.value = (slideIdx.value - 1 + slides.value.length) % slides.value.length);

// Parse JSON settings safely
const parseSettingJson = <T>(raw: unknown, fallback: T[]): T[] => {
    if (typeof raw !== 'string' || !raw.trim()) return fallback;
    try {
        const parsed = JSON.parse(raw);
        return Array.isArray(parsed) && parsed.length > 0 ? parsed : fallback;
    } catch {
        return fallback;
    }
};

const defaultPillars = [
    { title: 'Kurikulum Adaptif & Terpadu', desc: 'Mengintegrasikan standar kompetensi nasional dengan literasi digital dan riset terapan.' },
    { title: 'Pembinaan Karakter & Adab', desc: 'Pendampingan intensif wali kelas dan bimbingan konseling untuk membentuk integritas siswa.' },
    { title: 'Sistem Informasi Terbuka', desc: 'Akses real-time nilai, presensi, dan administrasi sekolah bagi siswa serta orang tua.' },
];
const pillarIcons = [Sparkles, ShieldCheck, Building2];
const pillars = computed(() => parseSettingJson(settings.value.school_pillars, defaultPillars));

const defaultFaqs = [
    { q: 'Bagaimana alur pendaftaran PPDB online?', a: 'Pilih menu PPDB, klik Daftar Sekarang, lengkapi formulir biodata, dan unggah dokumen persyaratan.' },
    { q: 'Dokumen apa saja yang diperlukan?', a: 'Kartu Keluarga, Akta Kelahiran, rapor/ijazah terakhir, dan sertifikat prestasi jika mendaftar jalur prestasi.' },
    { q: 'Bagaimana cara cek hasil verifikasi?', a: 'Buka halaman PPDB dan masukkan Nomor Pendaftaran beserta NISN pada kolom Cek Status.' },
    { q: 'Apakah tersedia layanan konsultasi tatap muka?', a: 'Ya, silakan lihat jadwal kunjungan atau kirim pesan melalui halaman Kontak.' },
];
const faqs = computed(() => parseSettingJson(settings.value.school_faqs, defaultFaqs));
const openFaqIdx = ref(0);

// Posts Filter (4-col grid)
const postFilter = ref<'all' | 'news' | 'achievement'>('all');
const displayedPosts = computed(() => {
    if (postFilter.value === 'achievement') return (props.achievements || []).slice(0, 4);
    if (postFilter.value === 'news') return (props.latestPosts || []).slice(0, 4);
    const merged = [...(props.latestPosts || []), ...(props.achievements || [])];
    const seen = new Set<number>();
    return merged.filter((p) => (seen.has(p.id) ? false : (seen.add(p.id), true))).slice(0, 4);
});

const lightboxGallery = ref<GalleryItem | null>(null);

const formatDate = (dateStr: string) => {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};
</script>

<template>
    <Head :title="`Beranda - ${settings.school_name || 'Portal Resmi Sekolah'}`">
        <meta name="description" :content="settings.school_tagline || 'Portal resmi informasi sekolah.'" />
    </Head>

    <ModernLayout>
        <!-- 1. Architectural Split Hero + Swiss KPI Strip -->
        <section class="bg-white border-b border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-14">
                <div class="grid lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                    <div class="lg:col-span-6 min-w-0 space-y-5">
                        <div class="inline-flex items-center gap-2 rounded-md border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600" />
                            <span>{{ settings.school_accreditation ? `Akreditasi ${settings.school_accreditation}` : 'Portal Akademik Terpadu' }}</span>
                        </div>

                        <h1 class="font-modern-display font-extrabold text-3xl sm:text-4xl lg:text-5xl text-slate-900 tracking-tight leading-[1.12] break-words">
                            {{ activeSlide.title }}
                        </h1>

                        <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-xl">
                            {{ activeSlide.subtitle }}
                        </p>

                        <div class="flex flex-col sm:flex-row sm:flex-wrap gap-3 pt-1">
                            <Link
                                :href="activeSlide.link"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-slate-900 hover:bg-slate-800 px-6 py-3 text-sm font-semibold text-white transition active:scale-[0.98]"
                            >
                                <span>Daftar PPDB Online</span>
                                <ArrowRight class="w-4 h-4" aria-hidden="true" />
                            </Link>
                            <Link
                                href="/profil"
                                class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-5 py-3 text-sm font-semibold text-slate-700 transition"
                            >
                                <span>Profil Sekolah</span>
                            </Link>
                        </div>
                    </div>

                    <!-- Right Full-Bleed Carousel Frame -->
                    <div class="lg:col-span-6 min-w-0">
                        <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 aspect-[16/10] shadow-sm">
                            <img
                                :src="activeSlide.img"
                                :alt="activeSlide.title"
                                width="720"
                                height="450"
                                fetchpriority="high"
                                class="w-full h-full object-cover"
                            />
                            <div
                                v-if="slides.length > 1"
                                class="absolute bottom-3 right-3 flex items-center gap-1.5"
                            >
                                <button
                                    type="button"
                                    @click="prevSlide"
                                    aria-label="Slide sebelumnya"
                                    class="w-9 h-9 rounded-lg bg-white/90 hover:bg-white text-slate-900 flex items-center justify-center shadow-sm transition"
                                >
                                    <ChevronLeft class="w-4 h-4" aria-hidden="true" />
                                </button>
                                <button
                                    type="button"
                                    @click="nextSlide"
                                    aria-label="Slide berikutnya"
                                    class="w-9 h-9 rounded-lg bg-white/90 hover:bg-white text-slate-900 flex items-center justify-center shadow-sm transition"
                                >
                                    <ChevronRight class="w-4 h-4" aria-hidden="true" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4-Stat Hairline Metric Bar -->
                <div class="mt-10 grid grid-cols-2 lg:grid-cols-4 border border-slate-200 rounded-xl divide-y lg:divide-y-0 lg:divide-x divide-slate-200 bg-slate-50/70">
                    <div class="p-4 sm:p-5">
                        <span class="font-modern-mono text-xl sm:text-2xl font-bold text-slate-900 block">
                            {{ settings.stat_students ? `${settings.stat_students}+` : '850+' }}
                        </span>
                        <span class="text-xs font-medium text-slate-500">Peserta Didik Aktif</span>
                    </div>
                    <div class="p-4 sm:p-5">
                        <span class="font-modern-mono text-xl sm:text-2xl font-bold text-blue-600 block">
                            {{ settings.stat_teachers ? `${settings.stat_teachers}+` : '45+' }}
                        </span>
                        <span class="text-xs font-medium text-slate-500">Tenaga Pendidik</span>
                    </div>
                    <div class="p-4 sm:p-5">
                        <span class="font-modern-mono text-xl sm:text-2xl font-bold text-emerald-600 block">
                            {{ settings.stat_classes || '24' }}
                        </span>
                        <span class="text-xs font-medium text-slate-500">Rombongan Belajar</span>
                    </div>
                    <div class="p-4 sm:p-5">
                        <span class="font-modern-mono text-xl sm:text-2xl font-bold text-slate-900 block">
                            {{ settings.stat_achievements ? `${settings.stat_achievements}+` : '120+' }}
                        </span>
                        <span class="text-xs font-medium text-slate-500">Prestasi Diraih</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. Sambutan Kepala Sekolah -->
        <section v-if="settings.headmaster_name || settings.headmaster_greeting" class="py-10 sm:py-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="-mx-4 sm:mx-0 bg-white border-y sm:border border-slate-200 rounded-none sm:rounded-2xl p-6 sm:p-8 grid lg:grid-cols-12 gap-6 items-center">
                    <div class="lg:col-span-3 flex items-center gap-4">
                        <div class="w-16 h-16 rounded-xl bg-slate-900 text-emerald-400 flex items-center justify-center font-modern-display font-bold text-2xl shrink-0">
                            {{ (settings.headmaster_name || 'K')[0] }}
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-blue-600 block">Kepala Sekolah</span>
                            <h2 class="font-modern-display font-bold text-base sm:text-lg text-slate-900 truncate">
                                {{ settings.headmaster_name || 'Kepala Sekolah' }}
                            </h2>
                        </div>
                    </div>
                    <div class="lg:col-span-9 lg:border-l lg:border-slate-200 lg:pl-8">
                        <p class="text-sm sm:text-base text-slate-600 leading-relaxed whitespace-pre-line">
                            "{{ settings.headmaster_greeting }}"
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. Pilar Keunggulan & Agenda Akademik (Swiss Split) -->
        <section class="py-10 sm:py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-8">
                <!-- Left: 3 Pillars -->
                <div class="lg:col-span-7 min-w-0 space-y-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Keunggulan Sekolah</span>
                        <h2 class="font-modern-display font-bold text-2xl sm:text-3xl text-slate-900 mt-1">
                            Pilar Pendidikan &amp; Layanan
                        </h2>
                    </div>

                    <div class="flex overflow-x-auto snap-x snap-mandatory scroll-px-4 modern-no-scrollbar gap-3.5 pb-2 -mx-4 px-4 sm:mx-0 sm:px-0 sm:pb-0 sm:grid sm:gap-4">
                        <div
                            v-for="(pillar, idx) in pillars.slice(0, 3)"
                            :key="idx"
                            class="w-[80vw] max-w-[320px] shrink-0 snap-start sm:w-auto sm:max-w-none bg-white border border-slate-200 rounded-xl p-5 flex items-start gap-4"
                        >
                            <div class="w-10 h-10 rounded-lg bg-slate-900 text-emerald-400 flex items-center justify-center shrink-0">
                                <component :is="pillarIcons[idx % pillarIcons.length]" class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div>
                                <h3 class="font-modern-display font-bold text-base text-slate-900">{{ pillar.title }}</h3>
                                <p class="text-xs sm:text-sm text-slate-600 mt-1 leading-relaxed">{{ pillar.desc }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Upcoming Agendas -->
                <div class="lg:col-span-5 min-w-0">
                    <div class="-mx-4 sm:mx-0 bg-slate-900 text-white rounded-none sm:rounded-2xl p-6 sm:p-7 h-full flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between border-b border-slate-800 pb-4 mb-4">
                                <h2 class="font-modern-display font-bold text-lg text-white">Agenda Mendatang</h2>
                                <Calendar class="w-4 h-4 text-emerald-400" aria-hidden="true" />
                            </div>

                            <div v-if="agendas && agendas.length > 0" class="divide-y divide-slate-800">
                                <div v-for="ag in agendas.slice(0, 4)" :key="ag.id" class="py-3 first:pt-0 last:pb-0 flex items-start gap-3">
                                    <span class="font-modern-mono text-[11px] font-semibold bg-slate-800 text-emerald-400 px-2.5 py-1 rounded shrink-0">
                                        {{ formatDate(ag.event_date) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm text-white truncate">{{ ag.title }}</p>
                                        <p v-if="ag.location" class="text-xs text-slate-400 truncate">{{ ag.location }}</p>
                                    </div>
                                </div>
                            </div>
                            <p v-else class="text-sm text-slate-400">Belum ada agenda terjadwal.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. Berita & Prestasi (4-Column Full-Bleed Cards, Full Title) -->
        <section class="py-10 sm:py-14 bg-white border-y border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-7">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Publikasi Resmi</span>
                        <h2 class="font-modern-display font-bold text-2xl sm:text-3xl text-slate-900 mt-1">
                            Berita &amp; Prestasi Terbaru
                        </h2>
                    </div>
                    <div class="flex overflow-x-auto scroll-px-4 modern-no-scrollbar gap-2 -mx-4 px-4 sm:mx-0 sm:px-0">
                        <button
                            v-for="tab in [
                                { id: 'all', label: 'Semua' },
                                { id: 'news', label: 'Berita' },
                                { id: 'achievement', label: 'Prestasi' },
                            ]"
                            :key="tab.id"
                            type="button"
                            @click="postFilter = tab.id as 'all' | 'news' | 'achievement'"
                            class="shrink-0 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition"
                            :class="postFilter === tab.id ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                        >
                            {{ tab.label }}
                        </button>
                    </div>
                </div>

                <div
                    v-if="displayedPosts.length > 0"
                    class="flex overflow-x-auto snap-x snap-mandatory scroll-px-4 modern-no-scrollbar gap-4 pb-2 -mx-4 px-4 md:mx-0 md:px-0 md:pb-0 md:grid md:grid-cols-2 lg:grid-cols-4 md:gap-5"
                >
                    <Link
                        v-for="post in displayedPosts"
                        :key="post.id"
                        :href="`/berita/${post.slug}`"
                        class="group w-[82vw] max-w-[300px] shrink-0 snap-start md:w-auto md:max-w-none bg-slate-50 rounded-xl overflow-hidden border border-slate-200 hover:border-slate-400 transition flex flex-col"
                    >
                        <div v-if="post.thumbnail" class="aspect-[16/9] overflow-hidden bg-slate-200">
                            <img
                                :src="post.thumbnail"
                                :alt="post.title"
                                class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
                                @error="(e) => ((e.target as HTMLImageElement).style.display = 'none')"
                            />
                        </div>
                        <div class="p-4">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="text-[11px] font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded">
                                    {{ post.category?.name || 'Berita' }}
                                </span>
                                <span class="font-modern-mono text-[11px] text-slate-500">
                                    {{ formatDate(post.published_at) }}
                                </span>
                            </div>
                            <h3 class="font-modern-display font-bold text-base text-slate-900 group-hover:text-blue-600 transition leading-snug">
                                {{ post.title }}
                            </h3>
                        </div>
                    </Link>
                </div>
                <p v-else class="text-sm text-slate-500">Belum ada berita dipublikasikan.</p>
            </div>
        </section>

        <!-- 5. Galeri Kegiatan (4-Column Clean Grid) -->
        <section v-if="galleries && galleries.length > 0" class="py-10 sm:py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between gap-4 mb-6">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Dokumentasi</span>
                        <h2 class="font-modern-display font-bold text-2xl sm:text-3xl text-slate-900 mt-1">Galeri Kegiatan</h2>
                    </div>
                    <Link href="/galeri" class="text-xs sm:text-sm font-semibold text-blue-600 hover:text-blue-700">
                        Semua Album &rarr;
                    </Link>
                </div>

                <div class="flex overflow-x-auto snap-x snap-mandatory scroll-px-4 modern-no-scrollbar gap-4 pb-2 -mx-4 px-4 sm:mx-0 sm:px-0 sm:pb-0 sm:grid sm:grid-cols-2 lg:grid-cols-4 sm:gap-5">
                    <button
                        v-for="gal in galleries.slice(0, 4)"
                        :key="gal.id"
                        type="button"
                        @click="lightboxGallery = gal"
                        class="group w-[75vw] max-w-[260px] shrink-0 snap-start sm:w-auto sm:max-w-none text-left bg-white border border-slate-200 rounded-xl overflow-hidden hover:border-slate-400 transition"
                    >
                        <div class="aspect-[4/3] bg-slate-100 overflow-hidden">
                            <img
                                v-if="gal.cover_image"
                                :src="gal.cover_image"
                                :alt="gal.title"
                                class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-300"
                            />
                            <div v-else class="w-full h-full flex items-center justify-center text-slate-400">
                                <Images class="w-7 h-7" aria-hidden="true" />
                            </div>
                        </div>
                        <div class="p-3.5">
                            <h3 class="font-modern-display font-bold text-sm text-slate-900 truncate">{{ gal.title }}</h3>
                        </div>
                    </button>
                </div>
            </div>
        </section>

        <!-- 6. Testimoni & FAQ (2-Column Split) -->
        <section class="py-10 sm:py-14 bg-white border-t border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-8">
                <!-- Testimoni -->
                <div class="lg:col-span-6 min-w-0 space-y-4">
                    <h2 class="font-modern-display font-bold text-2xl text-slate-900">Testimoni &amp; Alumni</h2>
                    <div
                        v-if="testimonials && testimonials.length > 0"
                        class="flex overflow-x-auto snap-x snap-mandatory scroll-px-4 modern-no-scrollbar gap-4 pb-2 -mx-4 px-4 lg:mx-0 lg:px-0 lg:pb-0 lg:flex-col lg:gap-3"
                    >
                        <div
                            v-for="t in testimonials.slice(0, 3)"
                            :key="t.id"
                            class="w-[82vw] max-w-[330px] shrink-0 snap-start lg:w-auto lg:max-w-none bg-slate-50 border border-slate-200 rounded-xl p-5"
                        >
                            <p class="text-sm text-slate-700 leading-relaxed">"{{ t.content }}"</p>
                            <div class="mt-3 flex items-center justify-between text-xs">
                                <span class="font-bold text-slate-900">{{ t.author_name }}</span>
                                <span class="text-slate-500">{{ t.author_role }}</span>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-slate-500">Belum ada testimoni.</p>
                </div>

                <!-- FAQ -->
                <div class="lg:col-span-6 min-w-0 space-y-4">
                    <h2 class="font-modern-display font-bold text-2xl text-slate-900">Pertanyaan Umum (FAQ)</h2>
                    <div class="-mx-4 sm:mx-0 border-y sm:border border-slate-200 rounded-none sm:rounded-xl divide-y divide-slate-200 bg-white overflow-hidden">
                        <div v-for="(item, idx) in faqs" :key="idx">
                            <button
                                type="button"
                                @click="openFaqIdx = openFaqIdx === idx ? -1 : idx"
                                class="w-full px-4 sm:px-5 py-4 text-left flex items-center justify-between gap-3 font-semibold text-sm text-slate-900 hover:bg-slate-50 transition"
                            >
                                <span>{{ item.q }}</span>
                                <ChevronUp v-if="openFaqIdx === idx" class="w-4 h-4 text-slate-500 shrink-0" aria-hidden="true" />
                                <ChevronDown v-else class="w-4 h-4 text-slate-500 shrink-0" aria-hidden="true" />
                            </button>
                            <div v-show="openFaqIdx === idx" class="px-4 sm:px-5 pb-4 text-xs sm:text-sm text-slate-600 leading-relaxed">
                                {{ item.a }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Lightbox Modal -->
        <div
            v-if="lightboxGallery"
            @click.self="lightboxGallery = null"
            class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4"
        >
            <div class="bg-white rounded-2xl max-w-2xl w-full overflow-hidden shadow-2xl relative p-4">
                <button
                    type="button"
                    @click="lightboxGallery = null"
                    aria-label="Tutup"
                    class="absolute top-6 right-6 p-2 rounded-lg bg-white/90 text-slate-800 shadow"
                >
                    <X class="w-4 h-4" aria-hidden="true" />
                </button>
                <img
                    v-if="lightboxGallery.cover_image"
                    :src="lightboxGallery.cover_image"
                    :alt="lightboxGallery.title"
                    class="w-full max-h-[60vh] object-cover rounded-xl"
                />
                <div class="pt-4 flex items-center justify-between gap-4">
                    <h3 class="font-modern-display font-bold text-lg text-slate-900">{{ lightboxGallery.title }}</h3>
                    <Link
                        :href="`/galeri/${lightboxGallery.slug}`"
                        class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white"
                    >
                        Buka Album
                    </Link>
                </div>
            </div>
        </div>
    </ModernLayout>
</template>
