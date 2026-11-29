<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Calendar, CheckCircle2, Printer, Search, UserPlus } from '@lucide/vue';
import { ref } from 'vue';
import DefaultLayout from '../../layouts/DefaultLayout.vue';

interface Wave {
    id: number;
    name: string;
    academic_year: string;
    start_date: string;
    end_date: string;
    announcement_date: string;
    quota: number;
    is_active: boolean;
}

interface CheckResult {
    registration_number: string;
    full_name: string;
    nisn: string;
    entry_track: string;
    previous_school_name: string;
    status: string;
    verification_notes: string | null;
    wave?: { name: string; academic_year: string };
}

const props = defineProps<{
    activeWave: Wave | null;
    waves: Wave[];
    checkResult: CheckResult | null;
    checkQuery: { registration_number?: string; nisn?: string };
}>();

const regNumber = ref(props.checkQuery.registration_number ?? '');
const nisn = ref(props.checkQuery.nisn ?? '');

const checkStatus = () => {
    router.get('/ppdb', { registration_number: regNumber.value, nisn: nisn.value }, { preserveState: true, preserveScroll: true });
};

const statusLabel: Record<string, { text: string; cls: string }> = {
    pending: { text: 'Menunggu Verifikasi Berkas', cls: 'bg-[#FBF0D4] text-amber-900' },
    verified: { text: 'Berkas Terverifikasi', cls: 'bg-[#EDF5F0] text-[#1B4332]' },
    passed: { text: 'SELAMAT! LOLOS SELEKSI', cls: 'bg-emerald-100 text-emerald-900' },
    reserve: { text: 'Cadangan', cls: 'bg-indigo-100 text-indigo-900' },
    rejected: { text: 'Tidak Lolos / Perlu Perbaikan', cls: 'bg-[#FDF1ED] text-[#BE4A28]' },
};

const printCard = () => {
    window.print();
};
</script>

<template>
    <Head title="PPDB Online" />

    <DefaultLayout>
        <section class="pt-10 pb-8 print:hidden">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-[#D95D39]">Penerimaan Peserta Didik Baru</span>
                    <h1 class="font-serif-display font-bold text-3xl sm:text-5xl text-[#122E22] mt-1">
                        PPDB Online
                    </h1>
                </div>
                <Link
                    v-if="activeWave"
                    href="/ppdb/daftar"
                    class="inline-flex items-center gap-2 rounded-full bg-[#D95D39] hover:bg-[#BE4A28] px-6 py-3 text-sm font-bold text-white shadow-sm transition self-start"
                >
                    <UserPlus class="w-4 h-4" aria-hidden="true" />
                    <span>Isi Formulir Pendaftaran</span>
                </Link>
            </div>
        </section>

        <section class="pb-16">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-8">
                <!-- Left: Waves Info -->
                <div class="lg:col-span-7 space-y-6 print:hidden">
                    <div v-if="activeWave" class="bg-[#1B4332] text-white rounded-3xl p-7 shadow-md">
                        <span class="inline-block text-xs font-bold uppercase tracking-wider bg-white/15 px-3 py-1 rounded-full text-[#E9B44C]">
                            Gelombang Aktif &bull; {{ activeWave.academic_year }}
                        </span>
                        <h2 class="font-serif-display font-bold text-2xl sm:text-3xl mt-3">{{ activeWave.name }}</h2>
                        <div class="mt-4 grid sm:grid-cols-2 gap-3 text-xs sm:text-sm text-[#D8EAE0]">
                            <p class="flex items-center gap-2">
                                <Calendar class="w-4 h-4 text-[#E9B44C]" aria-hidden="true" />
                                Pendaftaran: {{ activeWave.start_date }} s.d. {{ activeWave.end_date }}
                            </p>
                            <p class="flex items-center gap-2">
                                <CheckCircle2 class="w-4 h-4 text-[#E9B44C]" aria-hidden="true" />
                                Kuota: {{ activeWave.quota }} Peserta Didik
                            </p>
                        </div>
                        <div class="mt-6">
                            <Link
                                href="/ppdb/daftar"
                                class="inline-flex items-center gap-2 rounded-full bg-white text-[#122E22] px-6 py-3 text-sm font-bold hover:bg-[#FBF8F1] transition"
                            >
                                <span>Daftar Sekarang</span>
                            </Link>
                        </div>
                    </div>

                    <div v-else class="bg-[#FBF0D4] border border-amber-200 rounded-3xl p-6 text-sm text-[#122E22]">
                        Saat ini belum ada gelombang pendaftaran PPDB yang dibuka.
                    </div>

                    <div v-if="waves && waves.length > 0" class="bg-white border border-stone-200 rounded-3xl p-6 shadow-sm">
                        <h3 class="font-serif-display font-bold text-xl text-[#122E22] mb-4">Jadwal Seluruh Gelombang</h3>
                        <div class="divide-y divide-stone-100">
                            <div v-for="w in waves" :key="w.id" class="py-3 flex items-center justify-between gap-4 text-sm">
                                <div>
                                    <p class="font-bold text-[#122E22]">{{ w.name }}</p>
                                    <p class="text-xs text-stone-500">{{ w.start_date }} – {{ w.end_date }}</p>
                                </div>
                                <span
                                    class="rounded-full px-3 py-1 text-xs font-bold"
                                    :class="w.is_active ? 'bg-[#EDF5F0] text-[#1B4332]' : 'bg-stone-100 text-stone-500'"
                                >
                                    {{ w.is_active ? 'Dibuka' : 'Tutup' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Check Status -->
                <div class="lg:col-span-5 space-y-6">
                    <div class="bg-white border border-stone-200 rounded-3xl p-6 sm:p-7 shadow-sm print:hidden">
                        <h2 class="font-serif-display font-bold text-2xl text-[#122E22]">Cek Status Pendaftaran</h2>
                        <p class="text-xs sm:text-sm text-stone-500 mt-1">Masukkan nomor pendaftaran dan NISN calon siswa.</p>

                        <form @submit.prevent="checkStatus" class="mt-5 space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-stone-700 mb-1">Nomor Pendaftaran</label>
                                <input
                                    v-model="regNumber"
                                    type="text"
                                    required
                                    placeholder="PPDB-2026-XXXX"
                                    class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm focus:border-[#1B4332] focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-stone-700 mb-1">NISN</label>
                                <input
                                    v-model="nisn"
                                    type="text"
                                    required
                                    placeholder="10 digit NISN"
                                    class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm focus:border-[#1B4332] focus:outline-none"
                                />
                            </div>
                            <button
                                type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-full bg-[#1B4332] hover:bg-[#122E22] py-3 text-sm font-bold text-white transition"
                            >
                                <Search class="w-4 h-4" aria-hidden="true" />
                                <span>Periksa Status</span>
                            </button>
                        </form>
                    </div>

                    <div v-if="checkResult" class="bg-white border border-stone-200 rounded-3xl p-6 shadow-sm space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-xs font-bold text-stone-500">{{ checkResult.registration_number }}</span>
                            <span
                                class="rounded-full px-3 py-1 text-xs font-bold"
                                :class="statusLabel[checkResult.status]?.cls || 'bg-stone-100 text-stone-700'"
                            >
                                {{ statusLabel[checkResult.status]?.text || checkResult.status }}
                            </span>
                        </div>
                        <div>
                            <h3 class="font-serif-display font-bold text-xl text-[#122E22]">{{ checkResult.full_name }}</h3>
                            <p class="text-xs text-stone-500">NISN: {{ checkResult.nisn }} &bull; Jalur {{ checkResult.entry_track }}</p>
                            <p class="text-xs text-stone-600 mt-1">Asal Sekolah: {{ checkResult.previous_school_name }}</p>
                        </div>
                        <p v-if="checkResult.verification_notes" class="rounded-2xl bg-[#FBF8F1] p-3 text-xs text-stone-700">
                            Catatan Panitia: {{ checkResult.verification_notes }}
                        </p>
                        <button
                            type="button"
                            @click="printCard"
                            class="print:hidden inline-flex items-center gap-2 rounded-full border border-stone-300 px-4 py-2 text-xs font-bold text-[#122E22] hover:bg-[#F4EFE4] transition"
                        >
                            <Printer class="w-3.5 h-3.5" aria-hidden="true" /> Cetak Bukti
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </DefaultLayout>
</template>
