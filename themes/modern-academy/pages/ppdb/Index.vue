<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Calendar, CheckCircle2, Printer, Search, UserPlus } from '@lucide/vue';
import { ref } from 'vue';
import ModernLayout from '../../layouts/ModernLayout.vue';

const props = defineProps<{
    activeWave: { id: number; name: string; academic_year: string; start_date: string; end_date: string; quota: number } | null;
    waves: Array<{ id: number; name: string; start_date: string; end_date: string; is_active: boolean }>;
    checkResult: {
        registration_number: string;
        full_name: string;
        nisn: string;
        entry_track: string;
        previous_school_name?: string;
        status: string;
        verification_notes: string | null;
    } | null;
    checkQuery: { registration_number?: string; nisn?: string };
}>();

const regNumber = ref(props.checkQuery.registration_number ?? '');
const nisn = ref(props.checkQuery.nisn ?? '');
const checkStatus = () => router.get('/ppdb', { registration_number: regNumber.value, nisn: nisn.value }, { preserveState: true, preserveScroll: true });

const statusLabel: Record<string, { text: string; cls: string }> = {
    pending: { text: 'Menunggu Verifikasi Berkas', cls: 'bg-amber-50 text-amber-800 border-amber-200' },
    verified: { text: 'Berkas Terverifikasi', cls: 'bg-blue-50 text-blue-800 border-blue-200' },
    passed: { text: 'SELAMAT! LOLOS SELEKSI', cls: 'bg-emerald-50 text-emerald-800 border-emerald-200' },
    reserve: { text: 'Cadangan', cls: 'bg-indigo-50 text-indigo-800 border-indigo-200' },
    rejected: { text: 'Tidak Lolos / Perlu Perbaikan', cls: 'bg-red-50 text-red-800 border-red-200' },
};

const printCard = () => window.print();
</script>

<template>
    <Head title="PPDB Online" />
    <ModernLayout>
        <section class="bg-white border-b border-slate-200 py-8 print:hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="font-modern-display font-extrabold text-3xl text-slate-900">PPDB Online</h1>
                    <p class="text-sm text-slate-600 mt-1">Penerimaan Peserta Didik Baru secara terpadu.</p>
                </div>
                <Link v-if="activeWave" href="/ppdb/daftar" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white">
                    <UserPlus class="w-4 h-4" aria-hidden="true" /> Daftar Sekarang
                </Link>
            </div>
        </section>

        <section class="py-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-8">
                <div class="lg:col-span-7 space-y-5 print:hidden">
                    <div v-if="activeWave" class="bg-slate-900 text-white rounded-2xl p-6">
                        <span class="font-modern-mono text-xs text-emerald-400">GELOMBANG AKTIF &bull; {{ activeWave.academic_year }}</span>
                        <h2 class="font-modern-display font-bold text-2xl mt-1">{{ activeWave.name }}</h2>
                        <div class="mt-3 flex flex-wrap gap-4 text-xs text-slate-300">
                            <span class="inline-flex items-center gap-1.5">
                                <Calendar class="w-4 h-4 text-emerald-400" aria-hidden="true" /> {{ activeWave.start_date }} – {{ activeWave.end_date }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <CheckCircle2 class="w-4 h-4 text-emerald-400" aria-hidden="true" /> Kuota: {{ activeWave.quota }} Siswa
                            </span>
                        </div>
                    </div>
                    <div v-else class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-950">
                        Saat ini belum ada gelombang pendaftaran PPDB yang dibuka.
                    </div>

                    <div v-if="waves?.length" class="bg-white border border-slate-200 rounded-2xl p-5 divide-y divide-slate-100">
                        <div v-for="w in waves" :key="w.id" class="py-3 first:pt-0 last:pb-0 flex items-center justify-between text-sm">
                            <div>
                                <p class="font-bold text-slate-900">{{ w.name }}</p>
                                <p class="text-xs text-slate-500">{{ w.start_date }} – {{ w.end_date }}</p>
                            </div>
                            <span class="text-xs font-bold px-2.5 py-1 rounded" :class="w.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'">
                                {{ w.is_active ? 'Dibuka' : 'Tutup' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5 space-y-5">
                    <form @submit.prevent="checkStatus" class="bg-white border border-slate-200 rounded-2xl p-6 space-y-3 print:hidden">
                        <h2 class="font-modern-display font-bold text-lg text-slate-900">Cek Status Pendaftaran</h2>
                        <input v-model="regNumber" type="text" required placeholder="Nomor Pendaftaran" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm" />
                        <input v-model="nisn" type="text" required placeholder="NISN" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm" />
                        <button type="submit" class="w-full h-10 rounded-lg bg-slate-900 text-white text-sm font-semibold inline-flex items-center justify-center gap-2">
                            <Search class="w-4 h-4" aria-hidden="true" /> Periksa Status
                        </button>
                    </form>

                    <div v-if="checkResult" class="bg-white border border-slate-200 rounded-2xl p-5 text-sm space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-modern-mono text-xs text-slate-500">{{ checkResult.registration_number }}</p>
                                <p class="font-bold text-base text-slate-900">{{ checkResult.full_name }}</p>
                                <p class="text-xs text-slate-500">NISN: {{ checkResult.nisn }} &bull; Jalur: <span class="uppercase">{{ checkResult.entry_track }}</span></p>
                            </div>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 print:hidden"
                                @click="printCard"
                            >
                                <Printer class="w-3.5 h-3.5" aria-hidden="true" /> Cetak
                            </button>
                        </div>
                        <div
                            class="rounded-lg border px-3 py-2 text-xs font-bold"
                            :class="statusLabel[checkResult.status]?.cls ?? 'bg-slate-50 text-slate-700 border-slate-200'"
                        >
                            {{ statusLabel[checkResult.status]?.text ?? checkResult.status }}
                        </div>
                        <p v-if="checkResult.verification_notes" class="text-xs text-slate-600">
                            <strong>Catatan Panitia:</strong> {{ checkResult.verification_notes }}
                        </p>
                    </div>

                    <div
                        v-else-if="checkQuery.registration_number || checkQuery.nisn"
                        class="rounded-2xl border border-red-200 bg-red-50 p-4 text-xs font-medium text-red-800"
                    >
                        Data pendaftaran tidak ditemukan. Pastikan Nomor Pendaftaran dan NISN sesuai.
                    </div>
                </div>
            </div>
        </section>
    </ModernLayout>
</template>
