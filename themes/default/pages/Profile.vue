<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { Award, Building2, CheckCircle2, Compass, Sparkles, Target, Users } from '@lucide/vue';
import { computed, ref } from 'vue';
import DefaultLayout from '../layouts/DefaultLayout.vue';

const activeTab = ref<'visi' | 'fasilitas' | 'guru'>('visi');

defineProps<{
    teachers?: Array<{
        id: number;
        major: string | null;
        employment_status: string;
        user?: { name: string };
    }>;
}>();

const page = usePage();
const settings = computed(() => page.props.schoolSettings ?? {});

const missions = computed(() => {
    const raw = settings.value.school_mission || '';
    return raw.split('\n').filter((line: string) => line.trim().length > 0);
});

const defaultFacilities = [
    { name: 'Laboratorium Komputer', desc: 'Dilengkapi jaringan fiber optik dan perangkat mutakhir untuk praktik TIK & Asesmen.' },
    { name: 'Perpustakaan Nyaman', desc: 'Ribuan koleksi buku cetak, e-book, dan ruang baca ber-AC yang tenang.' },
    { name: 'Laboratorium Terpadu', desc: 'Fasilitas praktikum sains, eksperimen alam, dan keterampilan kreatif.' },
    { name: 'Taman Bermain & Olahraga', desc: 'Area luar ruang yang rindang, aman, dan mendukung aktivitas fisik siswa.' },
];

const facilities = computed(() => {
    const raw = settings.value.school_facilities;
    if (!raw) return defaultFacilities;
    return raw
        .split('\n')
        .map((line: string) => line.trim())
        .filter(Boolean)
        .map((line: string) => {
            const [name, ...rest] = line.split('|');
            return { name: name.trim(), desc: rest.join('|').trim() || 'Fasilitas penunjang kegiatan belajar mengajar.' };
        });
});

const defaultExtracurriculars = [
    'Pramuka',
    'Seni Tari & Musik',
    'Klub Sains & Robotik',
    'Melukis & Prakarya',
    'Futsal & Basket',
    'Tahfidz & Kajian',
];

const extracurriculars = computed(() => {
    const raw = settings.value.school_extracurriculars;
    if (!raw) return defaultExtracurriculars;
    return raw
        .split(',')
        .map((s: string) => s.trim())
        .filter(Boolean);
});
</script>

<template>
    <Head title="Profil Sekolah" />

    <DefaultLayout>
        <section class="pt-10 pb-8">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <span class="text-xs font-bold uppercase tracking-widest text-[#D95D39]">Mengenal Lebih Dekat</span>
                <h1 class="font-serif-display font-bold text-3xl sm:text-5xl text-[#122E22] mt-1">
                    Profil {{ settings.school_name || 'Sekolah' }}
                </h1>
                <p class="mt-3 max-w-2xl text-sm sm:text-base text-stone-600 leading-relaxed">
                    {{ settings.school_tagline || 'Visi, misi, fasilitas belajar, dan jajaran tenaga pendidik yang mendampingi siswa.' }}
                </p>

                <!-- Folder-Style Filter Pills -->
                <div class="mt-7 flex flex-wrap gap-2">
                    <button
                        type="button"
                        @click="activeTab = 'visi'"
                        class="px-5 py-2.5 rounded-full text-xs sm:text-sm font-semibold transition"
                        :class="activeTab === 'visi' ? 'bg-[#1B4332] text-white shadow-sm' : 'bg-white text-stone-700 border border-stone-200 hover:bg-[#FBF0D4]'"
                    >
                        Visi, Misi &amp; Sambutan
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'fasilitas'"
                        class="px-5 py-2.5 rounded-full text-xs sm:text-sm font-semibold transition"
                        :class="activeTab === 'fasilitas' ? 'bg-[#1B4332] text-white shadow-sm' : 'bg-white text-stone-700 border border-stone-200 hover:bg-[#FBF0D4]'"
                    >
                        Fasilitas &amp; Ekstrakurikuler
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'guru'"
                        class="px-5 py-2.5 rounded-full text-xs sm:text-sm font-semibold transition"
                        :class="activeTab === 'guru' ? 'bg-[#1B4332] text-white shadow-sm' : 'bg-white text-stone-700 border border-stone-200 hover:bg-[#FBF0D4]'"
                    >
                        Tenaga Pendidik ({{ teachers?.length || 0 }})
                    </button>
                </div>
            </div>
        </section>

        <section class="pb-16">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Tab 1: Visi & Misi -->
                <div v-show="activeTab === 'visi'" class="grid lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-5 bg-[#1B4332] text-white rounded-3xl p-7 sm:p-8 shadow-md flex flex-col justify-between">
                        <div>
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider bg-white/15 px-3 py-1 rounded-full text-[#E9B44C]">
                                <Compass class="w-3.5 h-3.5" aria-hidden="true" /> Sambutan Kepala Sekolah
                            </span>
                            <h2 class="font-serif-display font-bold text-2xl mt-4">
                                {{ settings.headmaster_name || 'Kepala Sekolah' }}
                            </h2>
                            <p class="mt-4 text-sm text-[#D8EAE0] leading-relaxed whitespace-pre-line">
                                {{ settings.headmaster_greeting || 'Selamat datang di portal resmi sekolah kami. Kami berkomitmen menciptakan lingkungan belajar yang aman, hangat, dan bermakna bagi tumbuh kembang setiap peserta didik.' }}
                            </p>
                        </div>
                        <div class="mt-6 pt-5 border-t border-white/15 text-xs text-[#E9B44C] font-semibold">
                            {{ settings.school_npsn ? `NPSN: ${settings.school_npsn}` : 'Terakreditasi Resmi' }}
                        </div>
                    </div>

                    <div class="lg:col-span-7 space-y-5">
                        <div class="bg-[#FBF0D4]/70 border border-amber-200 rounded-3xl p-6 sm:p-8">
                            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-[#D95D39]">
                                <Target class="w-4 h-4" aria-hidden="true" /> Visi Sekolah
                            </div>
                            <p class="mt-3 font-serif-display font-bold text-xl sm:text-2xl text-[#122E22] leading-snug">
                                "{{ settings.school_vision || 'Mewujudkan generasi yang berakhlak mulia, cerdas, kreatif, dan berdaya saing.' }}"
                            </p>
                        </div>

                        <div class="bg-white border border-stone-200 rounded-3xl p-6 sm:p-8 shadow-sm">
                            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-[#2D6A4F]">
                                <Award class="w-4 h-4" aria-hidden="true" /> Misi Sekolah
                            </div>
                            <ul v-if="missions.length > 0" class="mt-4 space-y-3">
                                <li v-for="(m, idx) in missions" :key="idx" class="flex items-start gap-3 text-sm text-stone-700">
                                    <CheckCircle2 class="w-4 h-4 text-[#2D6A4F] shrink-0 mt-0.5" aria-hidden="true" />
                                    <span>{{ m }}</span>
                                </li>
                            </ul>
                            <p v-else class="mt-3 text-sm text-stone-500">Misi sekolah belum diatur di pengaturan.</p>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Fasilitas & Ekstrakurikuler -->
                <div v-show="activeTab === 'fasilitas'" class="space-y-8">
                    <div class="grid sm:grid-cols-2 gap-6">
                        <div
                            v-for="(fac, idx) in facilities"
                            :key="idx"
                            class="bg-white border border-stone-200 rounded-3xl p-6 shadow-sm flex items-start gap-4"
                        >
                            <div class="w-11 h-11 rounded-2xl bg-[#EDF5F0] text-[#1B4332] flex items-center justify-center shrink-0">
                                <Building2 class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div>
                                <h3 class="font-serif-display font-bold text-lg text-[#122E22]">{{ fac.name }}</h3>
                                <p class="mt-1 text-sm text-stone-600 leading-relaxed">{{ fac.desc }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-[#F4EFE4] border border-stone-200 rounded-3xl p-6 sm:p-8">
                        <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-[#D95D39]">
                            <Sparkles class="w-4 h-4" aria-hidden="true" /> Pengembangan Bakat &amp; Minat
                        </div>
                        <h3 class="font-serif-display font-bold text-2xl text-[#122E22] mt-1">Ekstrakurikuler</h3>
                        <div class="mt-4 flex flex-wrap gap-2.5">
                            <span
                                v-for="(eks, i) in extracurriculars"
                                :key="i"
                                class="rounded-full bg-white border border-stone-200 px-4 py-2 text-xs sm:text-sm font-semibold text-[#122E22]"
                            >
                                {{ eks }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Tab 3: Guru -->
                <div v-show="activeTab === 'guru'">
                    <div v-if="teachers && teachers.length > 0" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        <div
                            v-for="t in teachers"
                            :key="t.id"
                            class="bg-white border border-stone-200 rounded-3xl p-5 shadow-sm flex items-center gap-4"
                        >
                            <div class="w-12 h-12 rounded-2xl bg-[#1B4332] text-[#E9B44C] flex items-center justify-center font-serif-display font-bold text-lg shrink-0">
                                {{ (t.user?.name || 'G')[0] }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-serif-display font-bold text-base text-[#122E22] truncate">
                                    {{ t.user?.name || 'Pendidik' }}
                                </h3>
                                <p class="text-xs text-stone-600 truncate">{{ t.major || 'Guru Kelas / Mata Pelajaran' }}</p>
                                <span class="mt-1 inline-block rounded-full bg-[#EDF5F0] px-2.5 py-0.5 text-[10px] font-bold uppercase text-[#2D6A4F]">
                                    {{ t.employment_status }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div v-else class="bg-white rounded-3xl border border-dashed border-stone-300 p-10 text-center text-sm text-stone-500">
                        <Users class="w-8 h-8 mx-auto text-stone-400 mb-2" aria-hidden="true" />
                        Data tenaga pendidik belum tersedia.
                    </div>
                </div>
            </div>
        </section>
    </DefaultLayout>
</template>
