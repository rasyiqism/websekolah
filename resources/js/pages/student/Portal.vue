<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { CalendarCheck, Printer, QrCode, Receipt, ShieldAlert, Upload, Wallet } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import ReceiptModal from '@/components/ReceiptModal.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import PortalLeaveSection from '@/components/student/PortalLeaveSection.vue';
import PortalLibrarySection from '@/components/student/PortalLibrarySection.vue';
import PortalScheduleSection from '@/components/student/PortalScheduleSection.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Portal Siswa & SPP', href: '/portal' },
        ],
    },
});

interface InvoiceItem {
    id: number;
    invoice_number: string;
    title: string;
    amount: number;
    due_date: string;
    status: string;
    payments?: Array<{
        payment_number: string;
        payment_method: string;
        paid_at: string;
        status: string;
        rejection_reason: string | null;
    }>;
}

const props = defineProps<{
    initialTab?: string;
    todayDayName?: string;
    todayHoliday?: { is_holiday: boolean; reason: string; type: string } | null;
    student: {
        id: number;
        nis: string;
        nisn: string;
        user?: { name: string };
        classes?: Array<{ name: string }>;
    } | null;
    children?: Array<{ id: number; nisn: string; user?: { name: string } }>;
    schedules: Array<{
        id: number;
        day_of_week: string;
        period_start?: number;
        period_count?: number;
        start_time: string;
        end_time: string;
        room?: string | null;
        subject?: { name: string };
        teacher?: { user?: { name: string } };
    }>;
    attendances: Array<{
        id: number;
        date: string;
        period_start?: number;
        period_count?: number;
        status: string;
        notes: string | null;
        schedule?: { subject?: { name: string } } | null;
    }>;
    invoices: InvoiceItem[];
    disciplineRecords?: Array<{
        id: number;
        occurred_at: string;
        notes: string | null;
        rule?: { name: string; type: string; points: number };
    }>;
    leaveRequests?: Array<{
        id: number;
        type: string;
        start_date: string;
        end_date: string;
        reason: string;
        attachment_path: string | null;
        status: string;
        review_notes: string | null;
        reviewer?: { name: string } | null;
    }>;
    libraryLoans?: Array<{
        id: number;
        loan_code: string;
        loan_date: string;
        due_date: string;
        returned_at: string | null;
        status: string;
        fine_amount: number;
        book?: { code: string; title: string; author: string };
    }>;
    libraryBooks?: Array<{
        id: number;
        code: string;
        title: string;
        author: string;
        category: string;
        available_stock: number;
    }>;
}>();

const page = usePage();
const settings = computed(() => page.props.schoolSettings ?? {});
const activeTab = ref<'overview' | 'finance' | 'attendance' | 'library'>(
    (['overview', 'finance', 'attendance', 'library'].includes(props.initialTab ?? '') ? props.initialTab : 'overview') as
        | 'overview'
        | 'finance'
        | 'attendance'
        | 'library',
);
watch(
    () => props.initialTab,
    (val) => {
        if (val && ['overview', 'finance', 'attendance', 'library'].includes(val)) {
            activeTab.value = val as typeof activeTab.value;
        }
    },
);
const switchTab = (tab: typeof activeTab.value) => {
    activeTab.value = tab;
    const url = new URL(window.location.href);
    url.searchParams.set('tab', tab);
    window.history.replaceState({}, '', url.toString());
};
const selectedInvoiceId = ref<number | null>(null);
const receiptInvoice = ref<InvoiceItem | null>(null);

const payForm = useForm({
    payment_method: 'qris_static',
    proof_file: null as File | null,
    notes: '',
});

const submitPayment = () => {
    if (!selectedInvoiceId.value) return;
    payForm.post(`/portal/invoices/${selectedInvoiceId.value}/pay`, {
        forceFormData: true,
        onSuccess: () => {
            selectedInvoiceId.value = null;
            payForm.reset();
        },
    });
};

const attendanceStats = computed(() => {
    const counts = { hadir: 0, sakit: 0, izin: 0, alpa: 0 };
    for (const a of props.attendances) {
        if (a.status in counts) {
            counts[a.status as keyof typeof counts]++;
        }
    }
    return counts;
});

const stats = computed<StatItem[]>(() => {
    const paid = props.invoices.filter((i) => i.status === 'paid').length;
    const unpaid = props.invoices.filter((i) => i.status !== 'paid').length;
    return [
        { label: 'Tagihan Lunas', value: paid, tone: 'emerald' },
        { label: 'Belum Bayar', value: unpaid, tone: unpaid > 0 ? 'amber' : 'default' },
        { label: 'Hadir (30h)', value: attendanceStats.value.hadir, tone: 'emerald' },
        { label: 'Sakit / Izin', value: attendanceStats.value.sakit + attendanceStats.value.izin },
        { label: 'Alpa (30h)', value: attendanceStats.value.alpa, tone: attendanceStats.value.alpa > 0 ? 'red' : 'default' },
    ];
});

const formatRp = (val: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);

const statusLabel: Record<string, string> = {
    unpaid: 'Belum Bayar',
    pending_verification: 'Menunggu Verifikasi',
    paid: 'Lunas',
};

const printPage = () => window.print();
</script>

<template>
    <Head title="Portal Siswa" />

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <div v-if="!student" class="p-8 text-center text-sm text-muted-foreground">
            Akun Anda belum terhubung ke data induk siswa. Hubungi operator sekolah untuk penautan NISN.
        </div>

        <template v-else>
            <PageHeaderActions>
                <span class="hidden font-mono text-xs text-muted-foreground md:inline">
                    {{ student.user?.name || page.props.auth?.user?.name }} &middot; NIS {{ student.nis }} &middot;
                    {{ student.classes?.map((c) => c.name).join(', ') || '-' }}
                </span>
                <select
                    v-if="children && children.length > 1"
                    :value="student.id"
                    class="h-8 rounded-lg border bg-background px-2.5 text-xs"
                    @change="(e) => router.get('/portal', { student_id: (e.target as HTMLSelectElement).value })"
                >
                    <option v-for="child in children" :key="child.id" :value="child.id">{{ child.user?.name }}</option>
                </select>
                <button
                    type="button"
                    class="inline-flex h-8 items-center gap-1.5 rounded-lg border bg-background px-3 text-xs font-medium hover:bg-accent"
                    @click="printPage"
                >
                    <Printer class="h-3.5 w-3.5" /> Cetak Ringkasan
                </button>
            </PageHeaderActions>

            <StatsRail :items="stats" />

            <!-- Tab 2: Tagihan SPP & QRIS Statis -->
            <div v-show="activeTab === 'finance'" v-if="settings.module_finance !== '0'" class="bg-card p-4 sm:p-6">
                <div class="mb-4 flex items-center gap-2 text-sm font-bold">
                    <Wallet class="h-4 w-4 text-emerald-600" />
                    <h2>Tagihan SPP (QRIS Statis)</h2>
                </div>

                <div v-if="invoices.length > 0" class="divide-y divide-border overflow-hidden rounded-xl border">
                    <div
                        v-for="inv in invoices"
                        :key="inv.id"
                        class="flex flex-wrap items-center justify-between gap-4 p-4 text-sm"
                    >
                        <div>
                            <p class="font-mono text-xs text-muted-foreground">{{ inv.invoice_number }} &middot; {{ inv.due_date }}</p>
                            <p class="font-semibold">{{ inv.title }}</p>
                            <p v-if="inv.status === 'unpaid' && inv.payments?.[0]?.status === 'rejected'" class="mt-0.5 text-xs text-destructive">
                                Bukti sebelumnya ditolak: {{ inv.payments[0].rejection_reason || 'Silakan unggah ulang.' }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="font-mono font-bold">{{ formatRp(inv.amount) }}</span>
                            <span
                                class="rounded px-2 py-0.5 font-mono text-[11px] font-semibold uppercase"
                                :class="inv.status === 'paid' ? 'bg-emerald-500/15 text-emerald-700' : inv.status === 'pending_verification' ? 'bg-amber-500/15 text-amber-700' : 'bg-muted text-muted-foreground'"
                            >
                                {{ statusLabel[inv.status] ?? inv.status }}
                            </span>
                            <button
                                v-if="inv.status === 'unpaid'"
                                type="button"
                                class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-primary px-3 text-xs font-medium text-primary-foreground print:hidden"
                                @click="selectedInvoiceId = inv.id"
                            >
                                <QrCode class="h-3.5 w-3.5" /> Bayar
                            </button>
                            <button
                                v-if="inv.status === 'paid'"
                                type="button"
                                class="inline-flex h-8 items-center gap-1.5 rounded-lg border px-3 text-xs font-medium hover:bg-muted print:hidden"
                                @click="receiptInvoice = inv"
                            >
                                <Receipt class="h-3.5 w-3.5" /> Kuitansi
                            </button>
                        </div>
                    </div>
                </div>
                <p v-else class="text-xs text-muted-foreground">Tidak ada tagihan aktif.</p>

                <!-- Panel QRIS Statis -->
                <div v-if="selectedInvoiceId" class="mt-5 rounded-xl border bg-muted/20 p-5 print:hidden">
                    <h3 class="text-sm font-bold">Pembayaran QRIS Statis / Transfer</h3>
                    <div class="mt-4 grid gap-6 md:grid-cols-2">
                        <div class="space-y-3 text-xs">
                            <div class="rounded-lg border bg-card p-3 font-mono">
                                <p>Bank: {{ settings.bank_name || '-' }}</p>
                                <p>Rek: {{ settings.bank_account_number || '-' }}</p>
                                <p>A.N: {{ settings.bank_account_holder || '-' }}</p>
                            </div>
                            <img
                                v-if="settings.qris_image_path"
                                :src="settings.qris_image_path"
                                alt="QRIS Statis"
                                class="max-h-52 rounded-lg border bg-white p-2"
                            />
                            <p v-else class="text-amber-600">Gambar QRIS Statis belum diunggah admin.</p>
                        </div>

                        <form class="space-y-3" @submit.prevent="submitPayment">
                            <div>
                                <label for="pay-method" class="mb-1 block text-xs font-medium">Metode Pembayaran</label>
                                <select id="pay-method" v-model="payForm.payment_method" class="h-9 w-full rounded-lg border bg-background px-3 text-sm">
                                    <option value="qris_static">QRIS Statis</option>
                                    <option value="bank_transfer">Transfer Bank</option>
                                </select>
                                <p v-if="payForm.errors.payment_method" class="mt-1 text-xs text-destructive">{{ payForm.errors.payment_method }}</p>
                            </div>
                            <div>
                                <label for="pay-proof" class="mb-1 block text-xs font-medium">Foto / Bukti Transfer (Maks. 4 MB)</label>
                                <input
                                    id="pay-proof"
                                    type="file"
                                    accept="image/*"
                                    required
                                    class="w-full text-xs"
                                    @change="(e) => (payForm.proof_file = (e.target as HTMLInputElement).files?.[0] ?? null)"
                                />
                                <p v-if="payForm.errors.proof_file" class="mt-1 text-xs text-destructive">{{ payForm.errors.proof_file }}</p>
                            </div>
                            <div>
                                <input v-model="payForm.notes" type="text" placeholder="Catatan (opsional)" class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                                <p v-if="payForm.errors.notes" class="mt-1 text-xs text-destructive">{{ payForm.errors.notes }}</p>
                            </div>
                            <div class="flex gap-2">
                                <button type="submit" :disabled="payForm.processing" class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-4 text-xs font-medium text-primary-foreground">
                                    <Upload class="h-3.5 w-3.5" /> Kirim
                                </button>
                                <button type="button" class="h-9 rounded-lg border px-4 text-xs" @click="selectedInvoiceId = null">Batal</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tab 1: Ringkasan, Jadwal & Catatan Disiplin -->
            <div v-show="activeTab === 'overview'" class="grid flex-1 divide-y divide-border bg-card lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                <PortalScheduleSection :schedules="schedules" :today-day-name="todayDayName" :today-holiday="todayHoliday" />

                <div class="p-4 sm:p-6">
                    <div class="mb-3 flex items-center gap-2 text-sm font-bold">
                        <ShieldAlert class="h-4 w-4 text-amber-600" />
                        <h2>Catatan Kedisiplinan & Prestasi (BK)</h2>
                    </div>
                    <div v-if="disciplineRecords && disciplineRecords.length > 0" class="max-h-80 divide-y divide-border overflow-y-auto text-xs print:max-h-none print:overflow-visible">
                        <div v-for="rec in disciplineRecords" :key="rec.id" class="flex items-center justify-between py-2">
                            <div>
                                <p class="font-medium">{{ rec.rule?.name }}</p>
                                <p class="text-muted-foreground">{{ rec.occurred_at }} {{ rec.notes ? `· ${rec.notes}` : '' }}</p>
                            </div>
                            <span class="font-mono font-bold" :class="rec.rule?.type === 'achievement' ? 'text-emerald-600' : 'text-destructive'">
                                {{ rec.rule?.type === 'achievement' ? '+' : '-' }}{{ rec.rule?.points }}
                            </span>
                        </div>
                    </div>
                    <p v-else class="text-xs text-muted-foreground">Belum ada catatan kedisiplinan.</p>
                </div>
            </div>

            <!-- Tab 3: Presensi & Surat Izin Self-Service -->
            <div v-show="activeTab === 'attendance'" class="grid flex-1 divide-y divide-border bg-card lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                <div class="p-4 sm:p-6">
                    <div class="mb-3 flex items-center justify-between">
                        <div class="flex items-center gap-2 text-sm font-bold">
                            <CalendarCheck class="h-4 w-4 text-blue-600" />
                            <h2>Riwayat Presensi (30 Terakhir)</h2>
                        </div>
                        <div class="flex gap-2 font-mono text-[11px]">
                            <span class="rounded bg-emerald-500/10 px-1.5 py-0.5 text-emerald-700">H: {{ attendanceStats.hadir }}</span>
                            <span class="rounded bg-amber-500/10 px-1.5 py-0.5 text-amber-700">S: {{ attendanceStats.sakit }}</span>
                            <span class="rounded bg-blue-500/10 px-1.5 py-0.5 text-blue-700">I: {{ attendanceStats.izin }}</span>
                            <span class="rounded bg-red-500/10 px-1.5 py-0.5 text-red-700">A: {{ attendanceStats.alpa }}</span>
                        </div>
                    </div>
                    <div v-if="attendances.length > 0" class="max-h-96 divide-y divide-border overflow-y-auto text-xs print:max-h-none print:overflow-visible">
                        <div v-for="att in attendances" :key="att.id" class="flex items-center justify-between py-2">
                            <div>
                                <span class="font-mono">{{ att.date }}</span>
                                <span class="ml-1.5 text-muted-foreground">
                                    {{ att.schedule?.subject?.name ? `${att.schedule.subject.name} (${att.period_count ?? 1} JP)` : 'Harian' }}
                                </span>
                            </div>
                            <span class="font-semibold uppercase">{{ att.status }}</span>
                        </div>
                    </div>
                    <p v-else class="text-xs text-muted-foreground">Belum ada catatan presensi.</p>
                </div>

                <!-- Surat Izin Siswa -->
                <PortalLeaveSection :student-id="student?.id" :leave-requests="leaveRequests" />

                <!-- Tab 4: Perpustakaan -->
            </div>
            <PortalLibrarySection
                v-show="activeTab === 'library'"
                v-if="settings.module_library !== '0'"
                :library-loans="libraryLoans"
                :library-books="libraryBooks"
            />
        </template>
    </div>

    <!-- Modal Kuitansi Pembayaran Lunas -->
    <ReceiptModal
        :invoice="receiptInvoice"
        :student-name="student?.user?.name"
        :student-nis="student?.nis"
        @close="receiptInvoice = null"
    />
</template>
