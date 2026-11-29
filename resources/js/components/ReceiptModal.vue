<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Printer, X } from '@lucide/vue';
import { computed } from 'vue';

export interface ReceiptInvoiceData {
    invoice_number: string;
    title: string;
    type?: string;
    amount: number;
    payments?: Array<{
        payment_number?: string;
        payment_method?: string;
        paid_at?: string | null;
    }>;
}

const props = defineProps<{
    invoice: ReceiptInvoiceData | null;
    studentName?: string;
    studentNis?: string;
}>();

const emit = defineEmits<{
    close: [];
}>();

const page = usePage();
const school = computed<Record<string, string | null>>(() => (page.props.schoolSettings as Record<string, string | null>) ?? {});

const formatRp = (val: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);

const formatDate = (raw?: string | null) => {
    const d = raw ? new Date(raw) : new Date();
    if (Number.isNaN(d.getTime())) return '-';
    return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }).format(d);
};

const toWordsId = (num: number): string => {
    const units = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
    const n = Math.floor(Math.abs(num));
    if (n === 0) return 'Nol';
    if (n < 12) return units[n];
    if (n < 20) return `${units[n - 10]} Belas`;
    if (n < 100) return `${units[Math.floor(n / 10)]} Puluh ${toWordsId(n % 10)}`.trim();
    if (n < 200) return `Seratus ${toWordsId(n - 100)}`.trim();
    if (n < 1000) return `${units[Math.floor(n / 100)]} Ratus ${toWordsId(n % 100)}`.trim();
    if (n < 2000) return `Seribu ${toWordsId(n - 1000)}`.trim();
    if (n < 1_000_000) return `${toWordsId(Math.floor(n / 1000))} Ribu ${toWordsId(n % 1000)}`.trim();
    if (n < 1_000_000_000) return `${toWordsId(Math.floor(n / 1_000_000))} Juta ${toWordsId(n % 1_000_000)}`.trim();
    return `${toWordsId(Math.floor(n / 1_000_000_000))} Miliar ${toWordsId(n % 1_000_000_000)}`.trim();
};

const terbilang = computed(() => (props.invoice ? `${toWordsId(props.invoice.amount)} Rupiah` : ''));

const printReceipt = () => window.print();
</script>

<template>
    <Teleport to="body">
        <div
            v-if="invoice"
            id="receipt-print-root"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs print:static print:block print:bg-white print:p-0"
        >
        <div
            class="w-full max-w-xl overflow-hidden rounded-xl border bg-white text-slate-900 shadow-2xl print:max-w-none print:rounded-none print:border print:border-slate-300 print:shadow-none"
        >
            <!-- Top Dialog Bar (Hidden when printing) -->
            <div class="flex items-center justify-between border-b bg-slate-50 px-5 py-3 print:hidden">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">Pratinjau Kuitansi Pembayaran</span>
                <button type="button" class="rounded-md p-1 text-slate-500 hover:bg-slate-200" aria-label="Tutup" @click="emit('close')">
                    <X class="h-4 w-4" />
                </button>
            </div>

            <!-- Printable Receipt Body -->
            <div class="space-y-5 p-6 sm:p-7">
                <!-- Kop Surat / Identitas Sekolah -->
                <div v-if="school.school_letterhead_path" class="border-b-2 border-slate-900 pb-3">
                    <img :src="school.school_letterhead_path" alt="Kop Sekolah" class="max-h-20 w-full object-contain" />
                </div>
                <div v-else class="flex items-center gap-3.5 border-b-2 border-slate-900 pb-3.5">
                    <img
                        v-if="school.school_logo_path"
                        :src="school.school_logo_path"
                        alt="Logo Sekolah"
                        class="h-12 w-12 shrink-0 object-contain"
                    />
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base font-bold uppercase tracking-tight text-slate-900">
                            {{ school.school_name || 'Sekolah Menengah' }}
                        </h2>
                        <p v-if="school.school_npsn" class="font-mono text-[11px] text-slate-600">NPSN: {{ school.school_npsn }}</p>
                        <p class="text-[11px] text-slate-600">
                            {{ school.school_address || '-' }}
                            <span v-if="school.school_phone"> &middot; Telp: {{ school.school_phone }}</span>
                        </p>
                    </div>
                </div>

                <!-- Judul & Stempel Lunas -->
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">Bukti Pembayaran Resmi</p>
                        <h3 class="text-lg font-extrabold tracking-tight text-slate-900">KUITANSI PEMBAYARAN</h3>
                    </div>
                    <div class="rounded border-2 border-emerald-600 px-3 py-1 font-mono text-xs font-extrabold tracking-widest text-emerald-700">
                        LUNAS
                    </div>
                </div>

                <!-- Tabel Detail Transaksi -->
                <div class="overflow-hidden rounded-lg border border-slate-200">
                    <table class="w-full text-left text-xs">
                        <tbody class="divide-y divide-slate-200">
                            <tr>
                                <th class="w-40 bg-slate-50 px-3 py-2 font-medium text-slate-600">No. Kuitansi</th>
                                <td class="px-3 py-2 font-mono font-semibold text-slate-900">
                                    {{ invoice.payments?.[0]?.payment_number || invoice.invoice_number }}
                                </td>
                            </tr>
                            <tr>
                                <th class="bg-slate-50 px-3 py-2 font-medium text-slate-600">No. Invoice</th>
                                <td class="px-3 py-2 font-mono text-slate-700">{{ invoice.invoice_number }}</td>
                            </tr>
                            <tr>
                                <th class="bg-slate-50 px-3 py-2 font-medium text-slate-600">Telah Terima Dari</th>
                                <td class="px-3 py-2 font-semibold text-slate-900">
                                    {{ studentName || '-' }}
                                    <span v-if="studentNis" class="ml-1 font-mono text-[11px] font-normal text-slate-500">({{ studentNis }})</span>
                                </td>
                            </tr>
                            <tr>
                                <th class="bg-slate-50 px-3 py-2 font-medium text-slate-600">Untuk Pembayaran</th>
                                <td class="px-3 py-2 font-medium text-slate-900">
                                    {{ invoice.title }}
                                    <span v-if="invoice.type" class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] uppercase text-slate-600">
                                        {{ invoice.type }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th class="bg-slate-50 px-3 py-2 font-medium text-slate-600">Tanggal &amp; Metode</th>
                                <td class="px-3 py-2 text-slate-700">
                                    {{ formatDate(invoice.payments?.[0]?.paid_at) }} &middot;
                                    <span class="font-mono uppercase">{{ invoice.payments?.[0]?.payment_method || 'Tunai' }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Kotak Nominal & Terbilang -->
                <div class="flex flex-col justify-between gap-2 rounded-lg border border-slate-300 bg-slate-50 px-4 py-3 sm:flex-row sm:items-center">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Terbilang</p>
                        <p class="text-xs font-semibold italic text-slate-800">{{ terbilang }}</p>
                    </div>
                    <div class="sm:text-right">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Jumlah Dibayar</p>
                        <p class="font-mono text-lg font-extrabold tracking-tight text-emerald-700">{{ formatRp(invoice.amount) }}</p>
                    </div>
                </div>

                <!-- Footer & Tanda Tangan -->
                <div class="flex items-end justify-between gap-4 pt-2 text-[11px] text-slate-500">
                    <p class="max-w-xs leading-relaxed">
                        Kuitansi ini sah dan diterbitkan secara elektronik oleh sistem keuangan {{ school.school_name || 'sekolah' }}.
                    </p>
                    <div class="text-center">
                        <p>Diterima oleh,</p>
                        <div class="h-10" />
                        <p class="border-t border-slate-400 pt-1 font-semibold text-slate-800">
                            {{ school.bank_account_holder || 'Bendahara Sekolah' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Action Buttons (Hidden when printing) -->
            <div class="flex justify-end gap-2 border-t bg-slate-50 px-5 py-3 print:hidden">
                <button type="button" class="h-8 rounded-lg border bg-white px-3.5 text-xs font-medium text-slate-700 hover:bg-slate-100" @click="emit('close')">
                    Tutup
                </button>
                <button
                    type="button"
                    class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-slate-900 px-4 text-xs font-medium text-white hover:bg-slate-800"
                    @click="printReceipt"
                >
                    <Printer class="h-3.5 w-3.5" /> Cetak Kuitansi
                </button>
            </div>
        </div>
        </div>
    </Teleport>
</template>

<style>
@media print {
    body > *:not(#receipt-print-root) {
        display: none !important;
    }

    #receipt-print-root {
        position: static !important;
        inset: auto !important;
        display: block !important;
        background: #ffffff !important;
        padding: 0 !important;
    }
}
</style>
