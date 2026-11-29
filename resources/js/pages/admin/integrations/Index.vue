<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Database, ExternalLink, FileDown, FileSpreadsheet, Link2 } from '@lucide/vue';
import { ref } from 'vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'App Launcher & Import', href: '/admin/integrations' },
        ],
    },
});

const props = defineProps<{
    affiliation: string;
    internalApps: {
        library_url: string;
        cbt_lms_url: string;
    };
}>();

const selectedAffiliation = ref<'kemendikdasmen' | 'kemenag'>(
    props.affiliation === 'kemenag' ? 'kemenag' : 'kemendikdasmen',
);

const kemendikdasmenApps = [
    { name: 'Dapodik', desc: 'Data Pokok Pendidikan Nasional', url: 'https://dapo.kemendikdasmen.go.id/' },
    { name: 'Rumah Pendidikan', desc: 'Superaplikasi GTK, Sekolah & Murid', url: 'https://rumah.pendidikan.go.id/' },
    { name: 'ARKAS', desc: 'Pengelolaan Dana BOSP Sekolah', url: 'https://arkas.kemendikdasmen.go.id/' },
    { name: 'SIPLah', desc: 'Pengadaan Barang & Jasa Sekolah (BOS)', url: 'https://siplah.kemdikbud.go.id/' },
    { name: 'e-Rapor', desc: 'Rapor Digital Kemendikdasmen', url: 'https://dapo.kemendikdasmen.go.id/' },
    { name: 'Rapor Pendidikan', desc: 'Evaluasi Mutu & Perencanaan Berbasis Data', url: 'https://raporpendidikan.kemendikdasmen.go.id/' },
    { name: 'Akun belajar.id', desc: 'Akun Pembelajaran & Google Workspace Pendidikan', url: 'https://belajar.id/' },
    { name: 'ANBK / Asesmen', desc: 'Asesmen Nasional Berbasis Komputer', url: 'https://anbk.kemdikbud.go.id/' },
];

const kemenagApps = [
    { name: 'RDM', desc: 'Rapor Digital Madrasah', url: 'https://rdm.kemenag.go.id/' },
    { name: 'EMIS 4.0', desc: 'Pendataan lembaga, siswa & GTK madrasah', url: 'https://emis.kemenag.go.id/' },
    { name: 'SIMPATIKA', desc: 'Administrasi guru & tunjangan profesi', url: 'https://simpatika.kemenag.go.id/' },
    { name: 'e-RKAM & EDM', desc: 'Rencana kerja & anggaran dana BOS madrasah', url: 'https://erkam.kemenag.go.id/' },
    { name: 'PDUM', desc: 'Pangkalan Data Ujian Madrasah', url: 'https://pdum.kemenag.go.id/' },
    { name: 'E-Learning Madrasah', desc: 'LMS pembelajaran daring resmi Kemenag', url: 'https://elearning.kemenag.go.id/' },
];
</script>

<template>
    <Head title="App Launcher & Import" />

    <div class="flex w-full flex-1 flex-col divide-y divide-border">

        <!-- App Launcher Hairline Grid -->
        <div class="p-4 sm:p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                    <Link2 class="h-4 w-4" aria-hidden="true" />
                    <span>Aplikasi Resmi ({{ selectedAffiliation === 'kemenag' ? 'Kemenag RI' : 'Kemendikdasmen' }})</span>
                </div>

                <div class="inline-flex rounded-lg border bg-card p-0.5 text-xs">
                    <button
                        type="button"
                        class="rounded-md px-3 py-1 font-medium transition"
                        :class="selectedAffiliation === 'kemendikdasmen' ? 'bg-foreground text-background' : 'text-muted-foreground hover:text-foreground'"
                        @click="selectedAffiliation = 'kemendikdasmen'"
                    >
                        Kemendikdasmen
                    </button>
                    <button
                        type="button"
                        class="rounded-md px-3 py-1 font-medium transition"
                        :class="selectedAffiliation === 'kemenag' ? 'bg-foreground text-background' : 'text-muted-foreground hover:text-foreground'"
                        @click="selectedAffiliation = 'kemenag'"
                    >
                        Kemenag RI
                    </button>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <a
                    v-for="app in selectedAffiliation === 'kemenag' ? kemenagApps : kemendikdasmenApps"
                    :key="app.name"
                    :href="app.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="group flex flex-col justify-between rounded-xl border bg-card p-5 transition hover:border-foreground/40 hover:bg-muted/30"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-sm font-bold">{{ app.name }}</h2>
                            <ExternalLink class="h-4 w-4 text-muted-foreground transition group-hover:text-foreground" aria-hidden="true" />
                        </div>
                        <p class="mt-1.5 text-xs leading-relaxed text-muted-foreground">{{ app.desc }}</p>
                    </div>
                </a>
            </div>
        </div>

        <!-- Import Excel / CSV Hasil Ekspor Pemerintah -->
        <div class="p-4 sm:p-6">
            <div class="mb-4 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                <FileSpreadsheet class="h-4 w-4" aria-hidden="true" />
                <span>Import Excel / CSV Hasil Ekspor (Dapodik, EMIS 4.0 &amp; SIMPATIKA)</span>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div class="rounded-xl border bg-card p-5">
                    <div class="flex items-center gap-1.5 text-sm font-semibold">
                        <Database class="h-4 w-4 text-muted-foreground" aria-hidden="true" />
                        <span>Data Induk Siswa</span>
                    </div>
                    <p class="mt-1.5 text-xs leading-relaxed text-muted-foreground">
                        Mendukung langsung file <strong>.xlsx</strong> atau <strong>.csv</strong> hasil unduhan <em>Daftar Peserta Didik</em> Dapodik
                        (<code class="font-mono">Nama, NIPD, JK, NISN, Tempat Lahir, Tanggal Lahir, NIK, Agama, Rombel Saat Ini</code>) maupun ekspor
                        <em>Daftar Siswa</em> EMIS 4.0 (<code class="font-mono">Nama Lengkap, NISN, NISM, NIK, Jenis Kelamin, Kelas</code>).
                    </p>
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <Link
                            href="/admin/academic/students"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3 text-xs font-medium text-background hover:opacity-90"
                        >
                            Buka Halaman Import Siswa
                        </Link>
                        <a
                            href="/admin/academic/students/template"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg border bg-background px-3 text-xs font-medium hover:bg-muted"
                        >
                            <FileDown class="h-3.5 w-3.5" aria-hidden="true" /> Template CSV Siswa
                        </a>
                    </div>
                </div>

                <div class="rounded-xl border bg-card p-5">
                    <div class="flex items-center gap-1.5 text-sm font-semibold">
                        <Database class="h-4 w-4 text-muted-foreground" aria-hidden="true" />
                        <span>Data Guru &amp; Tendik (GTK)</span>
                    </div>
                    <p class="mt-1.5 text-xs leading-relaxed text-muted-foreground">
                        Mendukung langsung file <strong>.xlsx</strong> atau <strong>.csv</strong> hasil unduhan <em>Daftar GTK</em> Dapodik maupun ekspor
                        EMIS GTK / SIMPATIKA (<code class="font-mono">Nama, NUPTK, JK/Jenis Kelamin, NIP, Status Kepegawaian, Bidang Studi</code>).
                    </p>
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <Link
                            href="/admin/academic/teachers"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3 text-xs font-medium text-background hover:opacity-90"
                        >
                            Buka Halaman Import Guru
                        </Link>
                        <a
                            href="/admin/academic/teachers/template"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg border bg-background px-3 text-xs font-medium hover:bg-muted"
                        >
                            <FileDown class="h-3.5 w-3.5" aria-hidden="true" /> Template CSV Guru
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Aplikasi Internal Sekolah (Perpustakaan Internal & CBT / LMS) -->
        <div class="p-4 sm:p-6">
            <div class="mb-4 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                    <Link2 class="h-4 w-4" aria-hidden="true" />
                    <span>Sistem Internal Sekolah (Perpustakaan &amp; CBT / LMS)</span>
                </div>
                <Link href="/admin/settings" class="text-xs font-medium text-muted-foreground hover:text-foreground hover:underline">
                    Atur URL CBT di Pengaturan
                </Link>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <Link
                    href="/admin/library"
                    class="group flex flex-col justify-between rounded-xl border bg-card p-5 transition hover:border-foreground/40 hover:bg-muted/30"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold">Perpustakaan Sekolah (Internal)</h2>
                        <ExternalLink class="h-4 w-4 text-muted-foreground transition group-hover:text-foreground" aria-hidden="true" />
                    </div>
                    <p class="mt-1.5 text-xs leading-relaxed text-muted-foreground">
                        Katalog buku dan sirkulasi peminjaman/pengembalian perpustakaan terpadu.
                    </p>
                </Link>

                <a
                    v-if="internalApps.cbt_lms_url"
                    :href="internalApps.cbt_lms_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="group flex flex-col justify-between rounded-xl border bg-card p-5 transition hover:border-foreground/40 hover:bg-muted/30"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold">CBT / LMS Internal Sekolah</h2>
                        <ExternalLink class="h-4 w-4 text-muted-foreground transition group-hover:text-foreground" aria-hidden="true" />
                    </div>
                    <p class="mt-1.5 text-xs leading-relaxed text-muted-foreground">
                        Platform ujian harian, PTS/PAS, dan pengumpulan tugas internal sekolah.
                    </p>
                </a>
            </div>
        </div>
    </div>
</template>
