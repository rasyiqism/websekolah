<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, MessageCircle, Save, UserPlus } from '@lucide/vue';
import { ref } from 'vue';
import AppModal from '@/components/AppModal.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Pendaftar PPDB', href: '/admin/ppdb/registrations' },
            { title: 'Detail Verifikasi', href: '#' },
        ],
    },
});

const props = defineProps<{
    registration: {
        id: number;
        registration_number: string;
        full_name: string;
        nisn: string;
        nik: string;
        gender: string;
        birth_place: string;
        birth_date: string;
        address: string;
        entry_track: string;
        previous_school_name: string;
        average_report_score: number | null;
        parent_phone: string;
        status: string;
        final_score: number;
        verification_notes: string | null;
        documents: Array<{ id: number; document_type: string; file_path: string; is_valid: boolean }>;
    };
}>();

const form = useForm({
    status: props.registration.status,
    final_score: props.registration.final_score,
    verification_notes: props.registration.verification_notes ?? '',
});

const submitVerify = () => {
    form.patch(`/admin/ppdb/registrations/${props.registration.id}/verify`);
};

const showEnrollModal = ref(false);

const enroll = () => {
    showEnrollModal.value = true;
};

const confirmEnroll = () => {
    router.post(`/admin/ppdb/registrations/${props.registration.id}/enroll`, {}, {
        onSuccess: () => {
            showEnrollModal.value = false;
        },
    });
};

const waApplicantLink = () => {
    const clean = props.registration.parent_phone.replace(/[^0-9]/g, '').replace(/^0/, '62');
    const text = encodeURIComponent(
        `Assalamu'alaikum Bapak/Ibu Wali dari ${props.registration.full_name} (${props.registration.registration_number}). Kami dari Panitia PPDB menginformasikan status pendaftaran saat ini: ${props.registration.status.toUpperCase()}.`,
    );
    return `https://wa.me/${clean}?text=${text}`;
};
</script>

<template>
    <Head :title="`Verifikasi ${registration.full_name}`" />

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <!-- Sticky Header-First Chrome -->
        <div class="sticky top-0 z-20 flex flex-wrap items-center justify-between gap-4 bg-card px-4 py-3.5 sm:px-6">
            <div class="flex items-center gap-3 min-w-0">
                <Link
                    href="/admin/ppdb/registrations"
                    class="inline-flex h-8 items-center gap-1.5 rounded-lg border bg-background px-2.5 text-xs font-medium text-muted-foreground hover:bg-muted hover:text-foreground transition"
                >
                    <ArrowLeft class="h-3.5 w-3.5" /> Daftar
                </Link>
                <div class="min-w-0">
                    <h1 class="truncate text-base sm:text-lg font-bold tracking-tight">{{ registration.full_name }}</h1>
                    <p class="font-mono text-[11px] text-muted-foreground">{{ registration.registration_number }}</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    :href="waApplicantLink()"
                    target="_blank"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border bg-emerald-600 px-3.5 text-xs font-semibold text-white hover:bg-emerald-700 transition"
                >
                    <MessageCircle class="h-3.5 w-3.5" /> Hubungi WA
                </a>
                <button
                    v-if="registration.status === 'passed'"
                    type="button"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 text-xs font-semibold text-white hover:bg-blue-700 transition"
                    @click="enroll"
                >
                    <UserPlus class="h-3.5 w-3.5" /> Jadikan Siswa Aktif
                </button>
            </div>
        </div>

        <!-- 2-Column Asymmetric Swiss Hairline Grid -->
        <div class="grid flex-1 divide-y divide-border lg:grid-cols-12 lg:divide-x lg:divide-y-0">
            <!-- Left: Biodata & Berkas (8 cols) -->
            <div class="divide-y divide-border lg:col-span-8 min-w-0">
                <div class="p-4 sm:p-6 space-y-4">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Biodata Calon Siswa</h2>
                    <div class="grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <span class="block text-xs text-muted-foreground">NISN / NIK</span>
                            <span class="font-mono font-medium">{{ registration.nisn }} / {{ registration.nik }}</span>
                        </div>
                        <div>
                            <span class="block text-xs text-muted-foreground">Jalur Pendaftaran</span>
                            <span class="font-semibold uppercase">{{ registration.entry_track }}</span>
                        </div>
                        <div>
                            <span class="block text-xs text-muted-foreground">Tempat, Tanggal Lahir</span>
                            <span class="font-medium">{{ registration.birth_place }}, {{ registration.birth_date }}</span>
                        </div>
                        <div>
                            <span class="block text-xs text-muted-foreground">Asal Sekolah</span>
                            <span class="font-medium">{{ registration.previous_school_name }}</span>
                        </div>
                        <div>
                            <span class="block text-xs text-muted-foreground">Rata-rata Nilai Rapor</span>
                            <span class="font-mono font-semibold">{{ registration.average_report_score ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-xs text-muted-foreground">No. HP Orang Tua</span>
                            <span class="font-mono font-medium">{{ registration.parent_phone }}</span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="block text-xs text-muted-foreground">Alamat Lengkap</span>
                            <span class="font-medium">{{ registration.address }}</span>
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-6 space-y-4">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Berkas Persyaratan</h2>
                    <div v-if="registration.documents.length > 0" class="divide-y divide-border rounded-xl border bg-card overflow-hidden">
                        <div v-for="doc in registration.documents" :key="doc.id" class="flex items-center justify-between p-3.5 text-sm">
                            <a :href="doc.file_path" target="_blank" class="font-semibold text-primary uppercase hover:underline">
                                Berkas {{ doc.document_type }}
                            </a>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-semibold transition"
                                :class="doc.is_valid ? 'bg-emerald-100 text-emerald-800' : 'bg-muted text-muted-foreground hover:bg-muted/80'"
                                @click="router.patch(`/admin/ppdb/documents/${doc.id}/verify`)"
                            >
                                <CheckCircle2 class="h-3.5 w-3.5" /> {{ doc.is_valid ? 'Valid' : 'Tandai Valid' }}
                            </button>
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">Tidak ada berkas yang diunggah.</p>
                </div>
            </div>

            <!-- Right: Keputusan Seleksi (4 cols) -->
            <form class="space-y-4 bg-muted/20 p-4 sm:p-6 lg:col-span-4 min-w-0" @submit.prevent="submitVerify">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Keputusan Verifikasi &amp; Seleksi</h2>
                <div>
                    <label class="mb-1 block text-xs font-medium">Status Seleksi</label>
                    <select v-model="form.status" class="h-9 w-full rounded-lg border bg-background px-3 text-sm">
                        <option value="pending">Pending</option>
                        <option value="verified">Berkas Terverifikasi</option>
                        <option value="passed">Lolos Seleksi (Passed)</option>
                        <option value="reserve">Cadangan (Reserve)</option>
                        <option value="rejected">Ditolak (Rejected)</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Skor Akhir Seleksi</label>
                    <input v-model="form.final_score" type="number" step="0.01" min="0" max="100" class="h-9 w-full rounded-lg border bg-background px-3 font-mono text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Catatan Panitia</label>
                    <textarea v-model="form.verification_notes" rows="4" class="w-full rounded-lg border bg-background px-3 py-2 text-sm" />
                </div>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-lg bg-foreground px-4 text-xs font-semibold text-background transition hover:opacity-90 active:scale-[0.98] disabled:opacity-60"
                >
                    <Save class="h-3.5 w-3.5" />
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Keputusan' }}
                </button>
            </form>
        </div>
    </div>

    <AppModal :open="showEnrollModal" title="Konversi Menjadi Siswa Aktif" @close="showEnrollModal = false">
        <div class="space-y-4 text-sm">
            <p class="text-muted-foreground">
                Konversi pendaftar <strong class="text-foreground">{{ registration.full_name }}</strong> ({{ registration.registration_number }}) menjadi akun Siswa Aktif?
            </p>
            <div class="flex justify-end gap-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showEnrollModal = false">Batal</button>
                <button type="button" class="h-9 rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white" @click="confirmEnroll">Ya, Jadikan Siswa</button>
            </div>
        </div>
    </AppModal>
</template>
