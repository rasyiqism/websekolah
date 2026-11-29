<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Plus, Save, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Profil & Beranda', href: '/admin/profile' },
        ],
    },
});

const props = defineProps<{
    settings: Record<string, string | null>;
}>();

const form = useForm({
    headmaster_name: props.settings.headmaster_name ?? '',
    headmaster_greeting: props.settings.headmaster_greeting ?? '',
    school_vision: props.settings.school_vision ?? '',
    school_mission: props.settings.school_mission ?? '',
    school_history: props.settings.school_history ?? '',
    school_organization: props.settings.school_organization ?? '',
    school_facilities: props.settings.school_facilities ?? '',
    school_extracurriculars: props.settings.school_extracurriculars ?? '',
    school_pillars: props.settings.school_pillars ?? '',
    school_faqs: props.settings.school_faqs ?? '',
    stat_students: props.settings.stat_students ?? '',
    stat_teachers: props.settings.stat_teachers ?? '',
    stat_classes: props.settings.stat_classes ?? '',
    stat_achievements: props.settings.stat_achievements ?? '',
});

const defaultPillars = [
    { title: 'Pembelajaran Aktif', desc: 'Menggabungkan penguatan literasi, numerasi, dan proyek kreatif yang relevan dengan dunia nyata.' },
    { title: 'Adab & Kemandirian', desc: 'Pembiasaan disiplin, empati sosial, serta komunikasi hangat antara siswa, guru, dan orang tua.' },
    { title: 'Portal Akademik Terpadu', desc: 'Orang tua dan siswa dapat memantau perkembangan nilai, presensi, dan tagihan secara transparan.' },
];

const defaultFaqs = [
    { q: 'Bagaimana alur pendaftaran PPDB online?', a: 'Calon peserta didik dapat membuka menu PPDB, memilih jalur pendaftaran yang tersedia, mengisi formulir biodata, dan mengunggah berkas persyaratan secara langsung.' },
    { q: 'Dokumen apa saja yang perlu disiapkan?', a: 'Umumnya meliputi Kartu Keluarga (KK), Akta Kelahiran, rapor/ijazah jenjang sebelumnya, serta sertifikat prestasi apabila mendaftar melalui jalur prestasi.' },
    { q: 'Bagaimana cara memantau status verifikasi pendaftaran?', a: 'Masukkan nomor pendaftaran dan NISN Anda pada halaman Cek Status di menu PPDB untuk melihat hasil verifikasi dan pengumuman seleksi secara real-time.' },
    { q: 'Apakah orang tua dapat berkonsultasi langsung ke sekolah?', a: 'Tentu. Silakan kunjungi halaman Kontak untuk melihat jadwal layanan tatap muka atau mengirim pertanyaan melalui formulir buku tamu.' },
];

const parseJsonList = <T>(raw: string | null | undefined, fallback: T[]): T[] => {
    if (!raw) return fallback.map((item) => ({ ...item }));
    try {
        const parsed = JSON.parse(raw);
        return Array.isArray(parsed) && parsed.length > 0 ? parsed : fallback.map((item) => ({ ...item }));
    } catch {
        return fallback.map((item) => ({ ...item }));
    }
};

const pillars = ref(parseJsonList(props.settings.school_pillars, defaultPillars));
const faqs = ref(parseJsonList(props.settings.school_faqs, defaultFaqs));
const activeTab = ref<'profile' | 'landing'>('profile');

const addFaq = () => faqs.value.push({ q: '', a: '' });
const removeFaq = (idx: number) => faqs.value.splice(idx, 1);

const stats = computed<StatItem[]>(() => [
    { label: 'Kepala Sekolah', value: form.headmaster_name ? 'Terisi' : 'Kosong', tone: form.headmaster_name ? 'emerald' : 'amber' },
    { label: 'Pilar Beranda', value: pillars.value.filter((p) => p.title.trim()).length },
    { label: 'Total FAQ', value: faqs.value.filter((f) => f.q.trim()).length },
    { label: 'Stat Siswa', value: form.stat_students || '-' },
    { label: 'Stat Prestasi', value: form.stat_achievements || '-' },
]);

const submit = () => {
    form.school_pillars = JSON.stringify(pillars.value.filter((p) => p.title.trim()));
    form.school_faqs = JSON.stringify(faqs.value.filter((f) => f.q.trim() && f.a.trim()));
    form.post('/admin/profile');
};
</script>

<template>
    <Head title="Profil & Beranda" />

    <PageHeaderActions>
        <div class="flex rounded-lg border p-0.5 text-xs">
            <button
                type="button"
                class="rounded-md px-2.5 py-1 font-medium transition"
                :class="activeTab === 'profile' ? 'bg-foreground text-background' : 'text-muted-foreground hover:text-foreground'"
                @click="activeTab = 'profile'"
            >
                Profil &amp; Sarpras
            </button>
            <button
                type="button"
                class="rounded-md px-2.5 py-1 font-medium transition"
                :class="activeTab === 'landing' ? 'bg-foreground text-background' : 'text-muted-foreground hover:text-foreground'"
                @click="activeTab = 'landing'"
            >
                Pilar, FAQ &amp; Statistik
            </button>
        </div>
        <button
            type="button"
            :disabled="form.processing"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3.5 text-xs font-medium text-background transition hover:opacity-90 active:scale-[0.98] disabled:opacity-60"
            @click="submit"
        >
            <Save class="h-3.5 w-3.5" />
            {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
        </button>
    </PageHeaderActions>

    <form class="flex w-full flex-1 flex-col divide-y divide-border" @submit.prevent="submit">
        <StatsRail :items="stats" />

        <!-- Tab 1: Profil, Visi/Misi, Sarpras & Ekskul -->
        <div v-show="activeTab === 'profile'" class="grid flex-1 divide-y divide-border lg:grid-cols-12 lg:divide-x lg:divide-y-0">
            <div class="space-y-4 p-4 sm:p-6 lg:col-span-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Sambutan &amp; Visi Misi</h2>
                <div>
                    <label class="mb-1 block text-xs font-medium">Kepala Sekolah</label>
                    <input v-model="form.headmaster_name" type="text" class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Sambutan Kepala Sekolah</label>
                    <textarea v-model="form.headmaster_greeting" rows="3" class="w-full rounded-lg border bg-background px-3 py-2 text-sm" />
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium">Visi</label>
                        <textarea v-model="form.school_vision" rows="3" class="w-full rounded-lg border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium">Misi (per baris)</label>
                        <textarea v-model="form.school_mission" rows="3" class="w-full rounded-lg border bg-background px-3 py-2 text-sm" />
                    </div>
                </div>
            </div>

            <div class="space-y-4 p-4 sm:p-6 lg:col-span-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Sejarah, Struktur, Sarpras &amp; Ekskul</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium">Sejarah Singkat</label>
                        <textarea v-model="form.school_history" rows="3" class="w-full rounded-lg border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium">Struktur Organisasi</label>
                        <textarea v-model="form.school_organization" rows="3" class="w-full rounded-lg border bg-background px-3 py-2 text-sm" />
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Sarana &amp; Prasarana (format per baris: Nama | Deskripsi)</label>
                    <textarea v-model="form.school_facilities" rows="3" placeholder="Lab Komputer | 40 unit PC modern" class="w-full rounded-lg border bg-background px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Ekstrakurikuler (pisahkan dengan koma)</label>
                    <input v-model="form.school_extracurriculars" type="text" placeholder="Pramuka, OSIS, Paskibra, PMR" class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                </div>
            </div>
        </div>

        <!-- Tab 2: Pilar Keunggulan, FAQ & Statistik Beranda -->
        <div v-show="activeTab === 'landing'" class="grid flex-1 divide-y divide-border lg:grid-cols-12 lg:divide-x lg:divide-y-0">
            <div class="space-y-5 p-4 sm:p-6 lg:col-span-6">
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Statistik Beranda</h2>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div>
                            <label class="mb-1 block text-xs font-medium">Siswa</label>
                            <input v-model="form.stat_students" type="text" class="h-9 w-full rounded-lg border bg-background px-3 font-mono text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium">Guru</label>
                            <input v-model="form.stat_teachers" type="text" class="h-9 w-full rounded-lg border bg-background px-3 font-mono text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium">Kelas</label>
                            <input v-model="form.stat_classes" type="text" class="h-9 w-full rounded-lg border bg-background px-3 font-mono text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium">Prestasi</label>
                            <input v-model="form.stat_achievements" type="text" class="h-9 w-full rounded-lg border bg-background px-3 font-mono text-sm" />
                        </div>
                    </div>
                </div>

                <div class="border-t border-border pt-4">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Pilar Keunggulan Beranda (3 Kartu)</h2>
                    <div class="mt-3 space-y-2.5">
                        <div v-for="(pillar, idx) in pillars" :key="idx" class="space-y-1.5 rounded-lg border bg-card p-3">
                            <input v-model="pillar.title" type="text" :placeholder="`Judul Pilar ${idx + 1}`" class="h-8 w-full rounded border bg-background px-2.5 text-xs font-medium" />
                            <input v-model="pillar.desc" type="text" placeholder="Deskripsi singkat..." class="h-8 w-full rounded border bg-background px-2.5 text-xs" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-4 p-4 sm:p-6 lg:col-span-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Daftar FAQ Beranda</h2>
                    <button type="button" class="inline-flex h-7 items-center gap-1 rounded border bg-background px-2.5 text-xs font-medium hover:bg-muted" @click="addFaq">
                        <Plus class="h-3.5 w-3.5" /> Tambah
                    </button>
                </div>
                <div class="space-y-2.5">
                    <div v-for="(faq, idx) in faqs" :key="idx" class="space-y-1.5 rounded-lg border bg-card p-3">
                        <div class="flex items-center gap-2">
                            <input v-model="faq.q" type="text" placeholder="Pertanyaan..." class="h-8 flex-1 rounded border bg-background px-2.5 text-xs font-medium" />
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded border text-destructive hover:bg-destructive/10"
                                aria-label="Hapus FAQ"
                                @click="removeFaq(idx)"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                            </button>
                        </div>
                        <textarea v-model="faq.a" rows="2" placeholder="Jawaban..." class="w-full rounded border bg-background px-2.5 py-1.5 text-xs" />
                    </div>
                </div>
            </div>
        </div>
    </form>
</template>
