<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, Download, MessageCircle, Plus, Receipt, Search, Trash2, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppModal from '@/components/AppModal.vue';
import AppTable, { type TableColumn } from '@/components/AppTable.vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import Pagination, { type PaginationLink } from '@/components/Pagination.vue';
import ReceiptModal from '@/components/ReceiptModal.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Keuangan & SPP', href: '/admin/finance' },
        ],
    },
});

const props = defineProps<{
    invoices: {
        data: Array<{
            id: number;
            invoice_number: string;
            title: string;
            type: string;
            amount: number;
            due_date: string;
            status: string;
            student?: { nis?: string; parent_phone: string | null; user?: { name: string } };
            payments?: Array<{ payment_number?: string; payment_method: string; payment_proof_path: string | null; paid_at?: string | null; status: string }>;
        }>;
        links?: PaginationLink[];
    };
    classes: Array<{ id: number; name: string }>;
    summary: { total_paid: number; total_unpaid: number; pending_verification: number; paid_count?: number; unpaid_count?: number };
    filters?: { status?: string; search?: string };
}>();

type FinanceInvoice = (typeof props.invoices.data)[number];

const showModal = ref(false);
const receiptInvoice = ref<FinanceInvoice | null>(null);
const rejectModalInvoiceId = ref<number | null>(null);
const rejectionReason = ref('');
const deleteTarget = ref<{ id: number; number: string } | null>(null);
const statusFilter = ref(props.filters?.status || 'all');
const searchQuery = ref(props.filters?.search ?? '');

const defaultSppTitle = `SPP Bulan ${new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(new Date())}`;

const applyFilter = () => {
    router.get('/admin/finance', {
        status: statusFilter.value === 'all' ? undefined : statusFilter.value,
        search: searchQuery.value || undefined,
    }, { preserveState: true, replace: true });
};

const form = useForm({
    class_id: '',
    title: defaultSppTitle,
    type: 'spp',
    amount: 250000,
    due_date: '',
});

const generate = () => {
    form.post('/admin/finance/invoices/generate', {
        onSuccess: () => {
            form.reset('title');
            showModal.value = false;
        },
    });
};

const openRejectModal = (invoiceId: number) => {
    rejectionReason.value = '';
    rejectModalInvoiceId.value = invoiceId;
};

const confirmRejectPayment = () => {
    if (!rejectModalInvoiceId.value) return;
    router.post(
        `/admin/finance/invoices/${rejectModalInvoiceId.value}/confirm`,
        {
            action: 'reject',
            rejection_reason: rejectionReason.value.trim() || undefined,
        },
        {
            onSuccess: () => {
                rejectModalInvoiceId.value = null;
                rejectionReason.value = '';
            },
        },
    );
};

const openDeleteModal = (invoiceId: number, number: string) => {
    deleteTarget.value = { id: invoiceId, number };
};

const confirmDeleteInvoice = () => {
    if (!deleteTarget.value) return;
    router.delete(`/admin/finance/invoices/${deleteTarget.value.id}`, {
        onSuccess: () => {
            deleteTarget.value = null;
        },
    });
};

const statusLabel: Record<string, string> = {
    unpaid: 'Belum Bayar',
    pending_verification: 'Menunggu Verifikasi',
    paid: 'Lunas',
};

const formatRp = (val: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);

const waReminderLink = (phone: string | null | undefined, studentName: string, title: string, amount: number) => {
    if (!phone) return '#';
    const clean = phone.replace(/[^0-9]/g, '').replace(/^0/, '62');
    const text = encodeURIComponent(
        `Assalamu'alaikum Bapak/Ibu Wali dari ${studentName}. Menginformasikan tagihan ${title} sebesar ${formatRp(amount)} dapat dibayarkan melalui QRIS Statis di Portal Siswa. Terima kasih.`,
    );
    return `https://wa.me/${clean}?text=${text}`;
};

const invoiceColumns: TableColumn[] = [
    { key: 'invoice_number', label: 'Invoice', headerClass: 'sm:pl-4', cellClass: 'font-mono text-[11px] text-muted-foreground sm:pl-4' },
    { key: 'student_bill', label: 'Siswa & Tagihan' },
    { key: 'amount', label: 'Nominal', cellClass: 'font-mono font-semibold' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const stats = computed<StatItem[]>(() => [
    { label: 'Kas Masuk (Lunas)', value: formatRp(props.summary.total_paid), tone: 'emerald' },
    { label: 'Tunggakan Aktif', value: formatRp(props.summary.total_unpaid), tone: 'amber' },
    { label: 'Menunggu Verifikasi', value: props.summary.pending_verification },
    { label: 'Tagihan Lunas', value: props.summary.paid_count ?? props.invoices.data.filter((i) => i.status === 'paid').length, tone: 'emerald' },
    { label: 'Belum Bayar', value: props.summary.unpaid_count ?? props.invoices.data.filter((i) => i.status === 'unpaid').length, tone: 'red' },
]);
</script>

<template>
    <Head title="Keuangan & SPP" />

    <PageHeaderActions>
        <a
            href="/admin/finance/export"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg border bg-background px-2.5 text-xs font-medium hover:bg-muted"
        >
            <Download class="h-3.5 w-3.5" /> Export
        </a>
        <button
            type="button"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3 text-xs font-medium text-background hover:opacity-90"
            @click="showModal = true"
        >
            <Plus class="h-3.5 w-3.5" /> Buat Tagihan
        </button>
    </PageHeaderActions>

    <div class="flex w-full flex-1 flex-col divide-y divide-border">

        <!-- Horizontal KPI Rail -->
        <StatsRail :items="stats" />

        <form class="flex flex-col gap-2 bg-card px-4 py-3 sm:flex-row sm:items-center sm:px-6" @submit.prevent="applyFilter">
            <div class="relative flex-1">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Cari siswa / invoice..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>
            <Select v-model="statusFilter" @update:model-value="applyFilter">
                <SelectTrigger class="h-9 min-w-44 rounded-lg bg-background text-xs">
                    <SelectValue placeholder="Semua Status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Semua Status</SelectItem>
                    <SelectItem value="unpaid">Belum Bayar</SelectItem>
                    <SelectItem value="pending_verification">Menunggu Verifikasi</SelectItem>
                    <SelectItem value="paid">Lunas</SelectItem>
                </SelectContent>
            </Select>
        </form>

        <!-- Tabel Tagihan -->
        <AppTable :columns="invoiceColumns" :items="invoices.data" empty-text="Belum ada tagihan.">
            <template #cell-student_bill="{ item }">
                <p class="text-[13px] font-medium">{{ item.student?.user?.name || '-' }}</p>
                <p class="text-[11px] text-muted-foreground">{{ item.title }}</p>
            </template>
            <template #cell-amount="{ item }">{{ formatRp(item.amount) }}</template>
            <template #cell-status="{ item }">
                <span
                    class="rounded px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase"
                    :class="item.status === 'paid' ? 'bg-emerald-500/15 text-emerald-700' : item.status === 'pending_verification' ? 'bg-amber-500/15 text-amber-700' : 'bg-muted text-muted-foreground'"
                >
                    {{ statusLabel[item.status] ?? item.status }}
                </span>
            </template>
            <template #cell-actions="{ item }">
                <div class="inline-flex items-center gap-1">
                    <a
                        v-if="item.payments?.[0]?.payment_proof_path"
                        :href="item.payments[0].payment_proof_path"
                        target="_blank"
                        class="rounded border px-2 py-0.5 text-[11px] hover:bg-muted"
                    >
                        Bukti
                    </a>
                    <button
                        v-if="item.status === 'pending_verification'"
                        type="button"
                        class="inline-flex h-7 w-7 items-center justify-center rounded bg-emerald-600 text-white"
                        title="Setujui"
                        @click="router.post(`/admin/finance/invoices/${item.id}/confirm`, { action: 'approve' })"
                    >
                        <Check class="h-3.5 w-3.5" />
                    </button>
                    <button
                        v-if="item.status === 'pending_verification'"
                        type="button"
                        class="inline-flex h-7 w-7 items-center justify-center rounded bg-destructive text-white"
                        title="Tolak"
                        @click="openRejectModal(item.id)"
                    >
                        <X class="h-3.5 w-3.5" />
                    </button>
                    <button
                        v-if="item.status === 'unpaid'"
                        type="button"
                        class="rounded border px-2 py-0.5 text-[11px] font-medium hover:bg-muted"
                        @click="router.post(`/admin/finance/invoices/${item.id}/confirm`, { action: 'cash' })"
                    >
                        Tunai
                    </button>
                    <a
                        v-if="item.status === 'unpaid' && item.student?.parent_phone"
                        :href="waReminderLink(item.student.parent_phone, item.student.user?.name || '', item.title, item.amount)"
                        target="_blank"
                        class="inline-flex items-center gap-1 rounded bg-emerald-600 px-2 py-0.5 text-[11px] font-medium text-white"
                    >
                        <MessageCircle class="h-3 w-3" /> WA
                    </a>
                    <button
                        v-if="item.status === 'paid'"
                        type="button"
                        class="inline-flex items-center gap-1 rounded border px-2 py-0.5 text-[11px] font-medium hover:bg-muted"
                        @click="receiptInvoice = item"
                    >
                        <Receipt class="h-3 w-3" /> Kuitansi
                    </button>
                    <button
                        v-if="item.status !== 'paid'"
                        type="button"
                        class="inline-flex h-7 w-7 items-center justify-center rounded text-destructive hover:bg-destructive/10"
                        title="Hapus Tagihan"
                        @click="openDeleteModal(item.id, item.invoice_number)"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                    </button>
                </div>
            </template>
        </AppTable>
        <Pagination :links="invoices.links" />
    </div>

    <!-- Modal Buat Tagihan Massal -->
    <AppModal :open="showModal" title="Buat Tagihan Massal" @close="showModal = false">
        <form class="space-y-4" @submit.prevent="generate">
            <div>
                <label for="inv-title" class="mb-1 block text-xs font-medium">Nama Tagihan</label>
                <input id="inv-title" v-model="form.title" type="text" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="inv-class" class="mb-1 block text-xs font-medium">Target Kelas</label>
                    <select id="inv-class" v-model="form.class_id" class="h-9 w-full rounded-lg border bg-background px-3 text-sm">
                        <option value="">Semua Siswa Aktif</option>
                        <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="inv-type" class="mb-1 block text-xs font-medium">Jenis</label>
                    <select id="inv-type" v-model="form.type" class="h-9 w-full rounded-lg border bg-background px-3 text-sm">
                        <option value="spp">SPP Bulanan</option>
                        <option value="gedung">Uang Gedung</option>
                        <option value="seragam">Seragam</option>
                        <option value="kegiatan">Kegiatan</option>
                    </select>
                </div>
                <div>
                    <label for="inv-amount" class="mb-1 block text-xs font-medium">Nominal (Rp)</label>
                    <input id="inv-amount" v-model="form.amount" type="number" min="1000" required class="h-9 w-full rounded-lg border bg-background px-3 font-mono text-sm tabular-nums" />
                </div>
                <div>
                    <label for="inv-due" class="mb-1 block text-xs font-medium">Jatuh Tempo</label>
                    <input id="inv-due" v-model="form.due_date" type="date" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showModal = false">Batal</button>
                <button type="submit" :disabled="form.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
            </div>
        </form>
    </AppModal>

    <!-- Modal Tolak Bukti Pembayaran -->
    <AppModal :open="rejectModalInvoiceId !== null" title="Tolak Bukti Pembayaran" @close="rejectModalInvoiceId = null">
        <form class="space-y-4" @submit.prevent="confirmRejectPayment">
            <div>
                <label for="reject-reason" class="mb-1 block text-xs font-medium">Alasan Penolakan (Opsional)</label>
                <textarea
                    id="reject-reason"
                    v-model="rejectionReason"
                    rows="2"
                    placeholder="Contoh: Nominal transfer tidak sesuai atau foto buram..."
                    class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                />
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="rejectModalInvoiceId = null">Batal</button>
                <button type="submit" class="h-9 rounded-lg bg-destructive px-4 text-xs font-medium text-white">Tolak Bukti</button>
            </div>
        </form>
    </AppModal>

    <!-- Modal Konfirmasi Hapus Tagihan -->
    <AppModal :open="deleteTarget !== null" title="Hapus Tagihan" @close="deleteTarget = null">
        <div class="space-y-4 text-sm">
            <p class="text-muted-foreground">
                Yakin ingin menghapus tagihan <strong class="font-mono text-foreground">{{ deleteTarget?.number }}</strong>? Tindakan ini tidak dapat dibatalkan.
            </p>
            <div class="flex justify-end gap-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="deleteTarget = null">Batal</button>
                <button type="button" class="h-9 rounded-lg bg-destructive px-4 text-xs font-medium text-white" @click="confirmDeleteInvoice">Hapus</button>
            </div>
        </div>
    </AppModal>

    <!-- Modal Kuitansi Pembayaran Lunas -->
    <ReceiptModal
        :invoice="receiptInvoice"
        :student-name="receiptInvoice?.student?.user?.name"
        :student-nis="receiptInvoice?.student?.nis"
        @close="receiptInvoice = null"
    />
</template>
