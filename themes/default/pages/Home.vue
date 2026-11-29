<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Award,
    Calendar,
    ChevronDown,
    ChevronRight,
    ChevronUp,
    Clock,
    HeartHandshake,
    Images,
    NotebookPen,
    Palette,
    Sparkles,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import DefaultLayout from '../layouts/DefaultLayout.vue';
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

// Interactive Polaroid Stack
const heroPhotoIdx = ref(0);
const heroPhotos = computed(() => {
    if (props.banners && props.banners.length > 0) {
        return props.banners.map((b) => ({
            img: b.image_path || '/images/demo/hero-1.jpg',
            caption: b.title || 'Momen belajar di sekolah',
        }));
    }
    return [
        { img: '/images/demo/hero-1.jpg', caption: 'Suasana belajar yang hangat & aktif' },
        { img: '/images/demo/hero-2.jpg', caption: 'Eksplorasi & kolaborasi siswa' },
    ];
});
const activeHeroPhoto = computed(() => heroPhotos.value[heroPhotoIdx.value] || heroPhotos.value[0]);
const nextHeroPhoto = () => {
    heroPhotoIdx.value = (heroPhotoIdx.value + 1) % heroPhotos.value.length;
};

// Bento Agenda Tabs
const activeAgendaIdx = ref(0);
const agendaItems = computed(() => props.agendas || []);
const activeAgenda = computed(() => agendaItems.value[activeAgendaIdx.value] || null);

// Folder Filter for Warta & Prestasi
const postFilter = ref<'all' | 'news' | 'achievement'>('all');
const displayedPosts = computed(() => {
    if (postFilter.value === 'achievement') return (props.achievements || []).slice(0, 4);
    if (postFilter.value === 'news') return (props.latestPosts || []).slice(0, 4);
    const merged = [...(props.latestPosts || []), ...(props.achievements || [])];
    const seen = new Set<number>();
    return merged
        .filter((p) => {
            if (seen.has(p.id)) return false;
            seen.add(p.id);
            return true;
        })
        .slice(0, 4);
});

// Scrapbook Gallery Tilts & Lightbox (tilted only on sm+ to prevent mobile overflow)
const galleryTilts = ['sm:-rotate-2', 'sm:rotate-1 sm:translate-y-4', 'sm:-rotate-1', 'sm:rotate-2 sm:translate-y-4'];
const lightboxGallery = ref<GalleryItem | null>(null);

// Helper parse JSON settings aman
const parseSettingJson = <T>(raw: unknown, fallback: T[]): T[] => {
    if (typeof raw !== 'string' || !raw.trim()) return fallback;
    try {
        const parsed = JSON.parse(raw);
        return Array.isArray(parsed) && parsed.length > 0 ? parsed : fallback;
    } catch {
        return fallback;
    }
};

// 3 Pilar Keunggulan (Dinamis dari Pengaturan Sekolah)
const defaultPillars = [
    { title: 'Pembelajaran Aktif', desc: 'Menggabungkan penguatan literasi, numerasi, dan proyek kreatif yang relevan dengan dunia nyata.' },
    { title: 'Adab & Kemandirian', desc: 'Pembiasaan disiplin, empati sosial, serta komunikasi hangat antara siswa, guru, dan orang tua.' },
    { title: 'Portal Akademik Terpadu', desc: 'Orang tua dan siswa dapat memantau perkembangan nilai, presensi, dan tagihan secara transparan.' },
];
const pillarStyles = [
    { card: 'bg-[#FBF0D4]/80 border-amber-200', iconBox: 'bg-white text-[#D95D39] shadow-sm', text: 'text-stone-700', icon: Palette },
    { card: 'bg-white border-stone-200 shadow-sm', iconBox: 'bg-[#EDF5F0] text-[#2D6A4F]', text: 'text-stone-600', icon: HeartHandshake },
    { card: 'sm:col-span-2 lg:col-span-1 bg-[#FDF1ED] border-[#FADFD6]', iconBox: 'bg-white text-[#D95D39] shadow-sm', text: 'text-stone-700', icon: NotebookPen },
];
const pillars = computed(() => parseSettingJson(settings.value.school_pillars, defaultPillars));

// Pinboard FAQ Accordion (Dinamis dari Pengaturan Sekolah)
const openFaqIdx = ref<number>(0);
const defaultFaqs = [
    {
        q: 'Bagaimana alur pendaftaran PPDB online?',
        a: 'Calon peserta didik dapat membuka menu PPDB, memilih jalur pendaftaran yang tersedia, mengisi formulir biodata, dan mengunggah berkas persyaratan secara langsung.',
    },
    {
        q: 'Dokumen apa saja yang perlu disiapkan?',
        a: 'Umumnya meliputi Kartu Keluarga (KK), Akta Kelahiran, rapor/ijazah jenjang sebelumnya, serta sertifikat prestasi apabila mendaftar melalui jalur prestasi.',
    },
    {
        q: 'Bagaimana cara memantau status verifikasi pendaftaran?',
        a: 'Masukkan nomor pendaftaran dan NISN Anda pada halaman Cek Status di menu PPDB untuk melihat hasil verifikasi dan pengumuman seleksi secara real-time.',
    },
    {
        q: 'Apakah orang tua dapat berkonsultasi langsung ke sekolah?',
        a: 'Tentu. Silakan kunjungi halaman Kontak untuk melihat jadwal layanan tatap muka atau mengirim pertanyaan melalui formulir buku tamu.',
    },
];
const faqs = computed(() => parseSettingJson(settings.value.school_faqs, defaultFaqs));

const formatDate = (dateStr: string) => {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
};
</script>

<template>
    <Head :title="`Beranda - ${settings.school_name || 'Portal Resmi Sekolah'}`">
        <meta name="description" :content="settings.school_tagline || 'Pusat informasi resmi sekolah.'" />
    </Head>

    <DefaultLayout>
        <!-- 1. Asymmetric Editorial + Interactive Polaroid Stack Hero -->
        <section class="pt-6 pb-12 sm:pt-14 sm:pb-24 overflow-x-clip">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                    <!-- Editorial Left -->
                    <div class="lg:col-span-7 min-w-0 space-y-5 sm:space-y-6">
                        <div class="inline-flex max-w-full items-center gap-2 text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-[#2D6A4F] bg-[#EDF5F0] border border-[#D8EAE0] px-3 py-1.5 rounded-full">
                            <span class="w-2 h-2 rounded-full bg-[#D95D39] shrink-0" />
                            <span class="truncate">
                                {{ settings.school_accreditation ? `Akreditasi ${settings.school_accreditation}` : 'Portal Resmi' }} &bull; Tahun Ajaran Aktif
                            </span>
                        </div>

                        <h1 class="font-serif-display font-bold text-[1.875rem] leading-[1.15] sm:text-5xl lg:text-[54px] text-[#122E22] sm:leading-[1.08] tracking-tight break-words">
                            {{ banners?.[0]?.title || settings.school_name || 'Ruang Tumbuh Alami &' }}
                            <span class="relative inline-block italic text-[#D95D39]">
                                Penuh Makna.
                                <svg class="absolute -bottom-1.5 sm:-bottom-2 left-0 w-full h-2.5 sm:h-3 text-[#E9B44C]" viewBox="0 0 200 12" fill="none" preserveAspectRatio="none" aria-hidden="true">
                                    <path d="M2 8.5C45 2.5 110 2.5 198 8.5" stroke="currentColor" stroke-width="4" stroke-linecap="round" />
                                </svg>
                            </span>
                        </h1>

                        <p class="text-sm sm:text-lg text-stone-600 leading-relaxed max-w-xl">
                            {{ banners?.[0]?.subtitle || settings.school_tagline || 'Menghadirkan lingkungan belajar yang hangat, terstruktur, dan berkarakter untuk mendukung potensi terbaik setiap siswa.' }}
                        </p>

                        <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3 pt-1">
                            <Link
                                :href="banners?.[0]?.button_link || '/ppdb'"
                                class="inline-flex items-center justify-center gap-2.5 bg-[#1B4332] hover:bg-[#122E22] text-white font-semibold text-sm sm:text-base px-6 py-3.5 rounded-full shadow-md transition active:scale-[0.98]"
                            >
                                <span>Daftar PPDB Online</span>
                                <ArrowRight class="w-4 h-4" aria-hidden="true" />
                            </Link>
                            <Link
                                href="/profil"
                                class="inline-flex items-center justify-center gap-2 bg-white hover:bg-[#F4EFE4] text-stone-800 font-semibold text-sm sm:text-base px-5 py-3.5 rounded-full border border-stone-300 transition"
                            >
                                <span>Jelajahi Profil</span>
                            </Link>
                        </div>

                        <!-- Editorial Fact Strip -->
                        <div class="pt-5 grid grid-cols-3 gap-4 sm:flex sm:flex-wrap sm:gap-10 border-t border-stone-200/80">
                            <div class="min-w-0">
                                <span class="font-serif-display font-bold text-xl sm:text-2xl text-[#122E22] block">
                                    {{ settings.stat_students ? `${settings.stat_students}+` : '850+' }}
                                </span>
                                <span class="text-[11px] sm:text-xs text-stone-500 block leading-tight">Peserta Didik</span>
                            </div>
                            <div class="min-w-0">
                                <span class="font-serif-display font-bold text-xl sm:text-2xl text-[#D95D39] block">
                                    {{ settings.stat_teachers ? `${settings.stat_teachers}+` : '45+' }}
                                </span>
                                <span class="text-[11px] sm:text-xs text-stone-500 block leading-tight">Pendidik &amp; Staf</span>
                            </div>
                            <div class="min-w-0">
                                <span class="font-serif-display font-bold text-xl sm:text-2xl text-[#2D6A4F] block">
                                    {{ settings.stat_classes ? `${settings.stat_classes} Rombel` : '24 Rombel' }}
                                </span>
                                <span class="text-[11px] sm:text-xs text-stone-500 block leading-tight">Ruang Belajar</span>
                            </div>
                        </div>
                    </div>

                    <!-- Interactive Polaroid Stack Right -->
                    <div class="lg:col-span-5 min-w-0 px-2 sm:px-0">
                        <div class="relative max-w-md mx-auto">
                            <div class="hidden sm:block absolute inset-0 bg-[#FBF0D4] rounded-2xl rotate-3 translate-x-2 translate-y-2 border border-amber-200/70" />
                            <div class="hidden sm:block absolute inset-0 bg-[#D8EAE0] rounded-2xl -rotate-2 -translate-x-2 translate-y-1 border border-[#D8EAE0]" />

                            <div class="relative bg-white p-3 sm:p-4 pb-4 sm:pb-5 rounded-2xl polaroid-shadow border border-stone-200 transition duration-300">
                                <div class="washi-tape w-20 sm:w-24 h-5 sm:h-6 absolute -top-2.5 sm:-top-3 left-1/2 -translate-x-1/2 -rotate-2 rounded-sm z-10" />
                                <div class="rounded-xl overflow-hidden aspect-[4/3] bg-[#F4EFE4]">
                                    <img
                                        :src="activeHeroPhoto.img"
                                        :alt="activeHeroPhoto.caption"
                                        width="560"
                                        height="420"
                                        fetchpriority="high"
                                        class="w-full h-full object-cover transition duration-300"
                                    />
                                </div>
                                <div class="pt-3.5 sm:pt-4 px-1 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-hand text-xl sm:text-2xl text-[#122E22] leading-none truncate">
                                            {{ activeHeroPhoto.caption }}
                                        </p>
                                        <p class="text-[11px] sm:text-xs text-stone-500 mt-1">
                                            Foto {{ heroPhotoIdx + 1 }} dari {{ heroPhotos.length }} &bull; Klik ganti momen
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="nextHeroPhoto"
                                        aria-label="Lihat foto berikutnya"
                                        class="w-11 h-11 rounded-full bg-[#F4EFE4] hover:bg-[#FBF0D4] border border-stone-200 flex items-center justify-center text-[#1B4332] transition shrink-0"
                                    >
                                        <ChevronRight class="w-5 h-5" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 1b. Sambutan Kepala Sekolah (Editorial Quote + Polaroid Frame) -->
        <section v-if="settings.headmaster_name || settings.headmaster_greeting" class="py-10 sm:py-14">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="-mx-4 sm:mx-0 bg-white border-y sm:border border-stone-200 rounded-none sm:rounded-3xl p-6 sm:p-10 shadow-sm grid lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-4 flex justify-center">
                        <div class="relative bg-[#FBF8F1] p-3 pb-4 rounded-2xl border border-stone-200 polaroid-shadow max-w-[240px] w-full sm:-rotate-1">
                            <div class="washi-tape-mint w-16 h-5 absolute -top-2.5 left-1/2 -translate-x-1/2 rounded-sm z-10" />
                            <div class="aspect-[4/4] overflow-hidden rounded-xl bg-[#F4EFE4] flex items-center justify-center">
                                <span class="font-serif-display font-bold text-5xl text-[#1B4332]">
                                    {{ (settings.headmaster_name || 'K')[0] }}
                                </span>
                            </div>
                            <p class="pt-3 text-center font-hand text-xl text-[#122E22] leading-none">
                                {{ settings.headmaster_name || 'Kepala Sekolah' }}
                            </p>
                        </div>
                    </div>
                    <div class="lg:col-span-8 min-w-0 space-y-3">
                        <span class="text-xs font-bold uppercase tracking-widest text-[#D95D39]">Sambutan Kepala Sekolah</span>
                        <h2 class="font-serif-display font-bold text-2xl sm:text-3xl text-[#122E22]">
                            {{ settings.headmaster_name || 'Kepala Sekolah' }}
                        </h2>
                        <p class="text-sm sm:text-base text-stone-600 leading-relaxed whitespace-pre-line">
                            "{{ settings.headmaster_greeting || 'Selamat datang di portal resmi sekolah kami. Mari bersama-sama mendampingi tumbuh kembang generasi yang berkarakter, cerdas, dan berakhlak mulia.' }}"
                        </p>
                        <div class="pt-2">
                            <Link href="/profil" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-[#1B4332] hover:text-[#D95D39] transition">
                                <span>Selengkapnya di Profil Sekolah</span>
                                <ArrowRight class="w-4 h-4" aria-hidden="true" />
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. Bento Mosaic: Filosofi & Agenda Sekolah -->
        <section class="py-16 sm:py-20">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                    <div class="max-w-xl">
                        <span class="text-xs font-bold uppercase tracking-widest text-[#D95D39]">Pendekatan &amp; Agenda</span>
                        <h2 class="font-serif-display font-bold text-3xl sm:text-4xl text-[#122E22] mt-1">
                            Ruang Belajar yang Menumbuhkan Karakter
                        </h2>
                    </div>
                    <p class="text-sm text-stone-600 max-w-sm">
                        Setiap sudut sekolah dirancang agar siswa merasa aman bereksplorasi, berani bertanya, dan berprestasi.
                    </p>
                </div>

                <div class="grid lg:grid-cols-12 gap-5">
                    <!-- Tall Forest Card: Interactive Agenda (Full-Edge on Mobile) -->
                    <div class="lg:col-span-7 min-w-0 -mx-4 sm:mx-0 bg-[#1B4332] text-white rounded-none sm:rounded-3xl px-4 py-6 sm:p-8 flex flex-col justify-between shadow-md">
                        <div>
                            <div class="flex items-center justify-between gap-3 mb-5">
                                <span class="text-xs font-bold uppercase tracking-wider bg-white/15 px-3 py-1 rounded-full text-[#E9B44C]">
                                    Agenda Akademik Terdekat
                                </span>
                                <span class="text-xs text-[#D8EAE0]">Kalender Sekolah</span>
                            </div>
                            <h3 class="font-serif-display font-bold text-2xl sm:text-3xl mb-4">
                                Jadwal &amp; Kegiatan Pilihan
                            </h3>

                            <template v-if="agendaItems.length > 0">
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-5">
                                    <button
                                        v-for="(ag, idx) in agendaItems.slice(0, 4)"
                                        :key="ag.id"
                                        type="button"
                                        @click="activeAgendaIdx = idx"
                                        class="px-3 py-2 rounded-xl text-xs font-bold transition text-center truncate"
                                        :class="activeAgendaIdx === idx ? 'bg-[#E9B44C] text-[#122E22] shadow-sm' : 'bg-white/10 text-[#D8EAE0] hover:bg-white/20'"
                                    >
                                        {{ formatDate(ag.event_date) }}
                                    </button>
                                </div>

                                <div v-if="activeAgenda" class="bg-[#122E22]/70 border border-white/10 rounded-2xl p-5 space-y-2.5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-[#E9B44C]/20 text-[#E9B44C] flex items-center justify-center shrink-0">
                                            <Calendar class="w-5 h-5" aria-hidden="true" />
                                        </div>
                                        <h4 class="font-serif-display font-bold text-lg text-white">
                                            {{ activeAgenda.title }}
                                        </h4>
                                    </div>
                                    <p class="text-xs sm:text-sm text-[#D8EAE0] leading-relaxed">
                                        {{ activeAgenda.description || 'Kegiatan resmi terjadwal dalam kalender akademik sekolah.' }}
                                    </p>
                                    <p v-if="activeAgenda.location" class="text-xs text-[#E9B44C] font-medium pt-1">
                                        Lokasi: {{ activeAgenda.location }}
                                    </p>
                                </div>
                            </template>
                            <div v-else class="bg-[#122E22]/70 border border-white/10 rounded-2xl p-6 text-sm text-[#D8EAE0]">
                                Belum ada agenda terdekat yang dijadwalkan saat ini. Pantau terus pengumuman terbaru melalui halaman Berita.
                            </div>
                        </div>
                    </div>

                    <!-- Right Stacked Pillar Cards (Horizontal Rail on Mobile, Dinamis dari Pengaturan Sekolah) -->
                    <div class="lg:col-span-5 min-w-0 flex overflow-x-auto snap-x snap-mandatory scroll-px-4 no-scrollbar gap-3.5 pb-2 -mx-4 px-4 sm:mx-0 sm:px-0 sm:pb-0 sm:grid sm:grid-cols-2 lg:grid-cols-1 sm:gap-5">
                        <div
                            v-for="(pillar, idx) in pillars.slice(0, 3)"
                            :key="idx"
                            class="w-[80vw] max-w-[310px] shrink-0 snap-start sm:w-auto sm:max-w-none border rounded-3xl p-5 sm:p-6 flex items-start gap-4"
                            :class="pillarStyles[idx % pillarStyles.length].card"
                        >
                            <div class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0" :class="pillarStyles[idx % pillarStyles.length].iconBox">
                                <component :is="pillarStyles[idx % pillarStyles.length].icon" class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div>
                                <h3 class="font-serif-display font-bold text-lg text-[#122E22]">{{ pillar.title }}</h3>
                                <p class="text-xs sm:text-sm mt-1 leading-relaxed" :class="pillarStyles[idx % pillarStyles.length].text">
                                    {{ pillar.desc }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. Warta & Prestasi: Editorial Folder Tabs + Cards -->
        <section class="py-16 sm:py-20 bg-[#F4EFE4]/90 border-y border-stone-200/80">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-widest text-[#2D6A4F]">Jurnal Sekolah</span>
                        <h2 class="font-serif-display font-bold text-3xl sm:text-4xl text-[#122E22] mt-1">
                            Warta, Pengumuman &amp; Prestasi
                        </h2>
                    </div>

                    <!-- Folder-Style Filter Pills (Horizontal Scroll on Mobile) -->
                    <div class="flex overflow-x-auto scroll-px-4 no-scrollbar gap-2 pb-1 -mx-4 px-4 sm:mx-0 sm:px-0 sm:pb-0 sm:flex-wrap">
                        <button
                            type="button"
                            @click="postFilter = 'all'"
                            class="shrink-0 px-4 py-2 rounded-full text-xs sm:text-sm font-semibold transition"
                            :class="postFilter === 'all' ? 'bg-[#1B4332] text-white shadow-sm' : 'bg-white text-stone-700 border border-stone-200 hover:bg-[#FBF0D4]'"
                        >
                            Semua
                        </button>
                        <button
                            type="button"
                            @click="postFilter = 'news'"
                            class="shrink-0 px-4 py-2 rounded-full text-xs sm:text-sm font-semibold transition"
                            :class="postFilter === 'news' ? 'bg-[#1B4332] text-white shadow-sm' : 'bg-white text-stone-700 border border-stone-200 hover:bg-[#FBF0D4]'"
                        >
                            Berita Terbaru
                        </button>
                        <button
                            type="button"
                            @click="postFilter = 'achievement'"
                            class="shrink-0 px-4 py-2 rounded-full text-xs sm:text-sm font-semibold transition"
                            :class="postFilter === 'achievement' ? 'bg-[#1B4332] text-white shadow-sm' : 'bg-white text-stone-700 border border-stone-200 hover:bg-[#FBF0D4]'"
                        >
                            Prestasi Siswa
                        </button>
                    </div>
                </div>

                <div v-if="displayedPosts.length > 0" class="flex overflow-x-auto snap-x snap-mandatory scroll-px-4 no-scrollbar gap-4 pb-3 -mx-4 px-4 md:mx-0 md:px-0 md:pb-0 md:grid md:grid-cols-2 lg:grid-cols-4 md:gap-5">
                    <Link
                        v-for="post in displayedPosts"
                        :key="post.id"
                        :href="`/berita/${post.slug}`"
                        class="group w-[82vw] max-w-[320px] shrink-0 snap-start md:w-auto md:max-w-none bg-white rounded-2xl overflow-hidden border border-stone-200 shadow-sm hover:shadow-md hover:border-[#1B4332]/40 transition flex flex-col"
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
                                    {{ post.category?.name || 'Warta Sekolah' }}
                                </span>
                                <span class="text-[11px] font-medium text-stone-500 flex items-center gap-1">
                                    <Clock class="w-3 h-3 text-[#D95D39]" aria-hidden="true" />
                                    {{ formatDate(post.published_at) }}
                                </span>
                            </div>
                            <h3 class="font-serif-display font-bold text-base sm:text-lg text-[#122E22] group-hover:text-[#D95D39] transition leading-snug">
                                {{ post.title }}
                            </h3>
                        </div>
                    </Link>
                </div>
                <div v-else class="bg-white rounded-3xl border border-dashed border-stone-300 p-10 text-center text-sm text-stone-500">
                    Belum ada berita atau prestasi yang dipublikasikan.
                </div>

                <div class="mt-8 text-center">
                    <Link
                        href="/berita"
                        class="inline-flex items-center gap-2 rounded-full border border-stone-300 bg-white px-6 py-2.5 text-sm font-semibold text-[#122E22] hover:bg-[#FBF0D4] transition"
                    >
                        <span>Lihat Semua Berita</span>
                        <ArrowRight class="w-4 h-4" aria-hidden="true" />
                    </Link>
                </div>
            </div>
        </section>

        <!-- 4. Scrapbook Photo Wall: Galeri Kegiatan -->
        <section v-if="galleries && galleries.length > 0" class="py-16 sm:py-24">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-xl mx-auto mb-12">
                    <span class="font-hand text-2xl text-[#D95D39] block">Intip momen terbaik di sekolah</span>
                    <h2 class="font-serif-display font-bold text-3xl sm:text-4xl text-[#122E22] mt-1">
                        Galeri Kegiatan &amp; Ruang Belajar
                    </h2>
                    <p class="text-sm text-stone-600 mt-2">
                        Klik setiap foto polaroid untuk melihat detail dokumentasi kegiatan siswa.
                    </p>
                </div>

                <div class="flex overflow-x-auto snap-x snap-mandatory scroll-px-4 no-scrollbar gap-5 pb-4 -mx-4 px-4 sm:mx-0 sm:px-0 sm:pb-0 sm:grid sm:grid-cols-2 lg:grid-cols-4 sm:gap-7 items-start">
                    <button
                        v-for="(item, idx) in galleries.slice(0, 4)"
                        :key="item.id"
                        type="button"
                        @click="lightboxGallery = item"
                        class="w-[75vw] max-w-[270px] shrink-0 snap-start sm:w-auto sm:max-w-none group text-left bg-white p-3 pb-4 rounded-2xl border border-stone-200 polaroid-shadow hover:rotate-0 transition duration-300"
                        :class="galleryTilts[idx % galleryTilts.length]"
                    >
                        <div class="overflow-hidden aspect-[4/3] w-full rounded-xl bg-[#F4EFE4]">
                            <img
                                v-if="item.cover_image"
                                :src="item.cover_image"
                                :alt="item.title"
                                class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                            />
                            <div v-else class="w-full h-full flex items-center justify-center text-stone-400">
                                <Images class="w-8 h-8" aria-hidden="true" />
                            </div>
                        </div>
                        <div class="pt-3 px-1">
                            <span class="text-[10px] font-bold uppercase tracking-widest text-[#D95D39]">
                                Album Kegiatan
                            </span>
                            <h3 class="font-hand text-2xl text-[#122E22] leading-tight mt-0.5 truncate">
                                {{ item.title }}
                            </h3>
                        </div>
                    </button>
                </div>
            </div>
        </section>

        <!-- 5. Pinboard: Cerita Komunitas & FAQ -->
        <section class="py-16 sm:py-20 bg-[#F4EFE4]/90 border-t border-stone-200/80">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid lg:grid-cols-12 gap-10 items-start">
                    <!-- Left: Testimonials -->
                    <div class="lg:col-span-6 space-y-5">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-widest text-[#D95D39]">Suara Keluarga</span>
                            <h2 class="font-serif-display font-bold text-3xl text-[#122E22] mt-1">
                                Cerita Orang Tua &amp; Alumni
                            </h2>
                        </div>

                        <div v-if="testimonials && testimonials.length > 0" class="flex overflow-x-auto snap-x snap-mandatory scroll-px-4 no-scrollbar gap-4 pb-3 -mx-4 px-4 lg:mx-0 lg:px-0 lg:pb-0 lg:flex-col lg:gap-4">
                            <div
                                v-for="(t, idx) in testimonials.slice(0, 3)"
                                :key="t.id"
                                class="w-[84vw] max-w-[340px] shrink-0 snap-start lg:w-auto lg:max-w-none p-5 sm:p-6 rounded-2xl border shadow-sm relative"
                                :class="idx === 1 ? 'bg-[#FBF0D4]/60 border-amber-200/80' : 'bg-white border-stone-200'"
                            >
                                <div v-if="idx === 0" class="washi-tape-mint w-16 h-5 absolute -top-2.5 right-6 rotate-2 rounded-sm" />
                                <p class="text-sm text-stone-700 leading-relaxed italic">"{{ t.content }}"</p>
                                <div class="mt-4 flex items-center justify-between text-xs">
                                    <span class="font-bold text-[#122E22]">{{ t.author_name }}</span>
                                    <span class="text-stone-500">{{ t.author_role }}</span>
                                </div>
                            </div>
                        </div>
                        <div v-else class="bg-white p-6 rounded-2xl border border-stone-200 text-sm text-stone-500">
                            Belum ada testimoni yang ditampilkan.
                        </div>
                    </div>

                    <!-- Right: FAQ Accordion -->
                    <div class="lg:col-span-6 space-y-5">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-widest text-[#2D6A4F]">Tanya Jawab</span>
                            <h2 class="font-serif-display font-bold text-3xl text-[#122E22] mt-1">
                                Pertanyaan yang Sering Diajukan
                            </h2>
                        </div>

                        <div class="-mx-4 sm:mx-0 border-y sm:border border-stone-200 rounded-none sm:rounded-2xl bg-white divide-y divide-stone-200 overflow-hidden">
                            <div v-for="(item, idx) in faqs" :key="idx">
                                <button
                                    type="button"
                                    @click="openFaqIdx = openFaqIdx === idx ? -1 : idx"
                                    class="w-full px-4 sm:px-5 py-4 text-left flex items-center justify-between gap-3 font-serif-display font-bold text-sm sm:text-base text-[#122E22] hover:bg-[#FBF8F1] transition"
                                >
                                    <span>{{ item.q }}</span>
                                    <ChevronUp v-if="openFaqIdx === idx" class="w-4 h-4 text-stone-500 shrink-0" aria-hidden="true" />
                                    <ChevronDown v-else class="w-4 h-4 text-stone-500 shrink-0" aria-hidden="true" />
                                </button>
                                <div v-show="openFaqIdx === idx" class="px-4 sm:px-5 pb-4 text-xs sm:text-sm text-stone-600 leading-relaxed">
                                    {{ item.a }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Gallery Lightbox Modal -->
        <div
            v-if="lightboxGallery"
            @click.self="lightboxGallery = null"
            class="fixed inset-0 z-50 bg-stone-900/80 backdrop-blur-sm flex items-center justify-center p-4"
        >
            <div class="bg-white rounded-3xl max-w-2xl w-full overflow-hidden shadow-2xl relative p-3 sm:p-4">
                <button
                    type="button"
                    @click="lightboxGallery = null"
                    aria-label="Tutup pratinjau"
                    class="absolute top-5 right-5 z-10 p-2 rounded-full bg-white/95 hover:bg-white text-stone-800 shadow"
                >
                    <X class="w-5 h-5" aria-hidden="true" />
                </button>
                <img
                    v-if="lightboxGallery.cover_image"
                    :src="lightboxGallery.cover_image"
                    :alt="lightboxGallery.title"
                    class="w-full h-auto max-h-[60vh] object-cover rounded-2xl"
                />
                <div class="pt-4 px-2 pb-2 flex items-center justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-[#2D6A4F] bg-[#EDF5F0] px-3 py-1 rounded-full">
                            Galeri Sekolah
                        </span>
                        <h3 class="font-serif-display font-bold text-xl text-[#122E22] mt-2">
                            {{ lightboxGallery.title }}
                        </h3>
                        <p v-if="lightboxGallery.description" class="text-sm text-stone-600 mt-1">
                            {{ lightboxGallery.description }}
                        </p>
                    </div>
                    <Link
                        :href="`/galeri/${lightboxGallery.slug}`"
                        class="shrink-0 rounded-full bg-[#1B4332] px-4 py-2 text-xs font-bold text-white hover:bg-[#122E22] transition"
                    >
                        Buka Album
                    </Link>
                </div>
            </div>
        </div>
    </DefaultLayout>
</template>
