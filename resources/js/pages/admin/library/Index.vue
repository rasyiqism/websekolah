<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { BookOpen, Pencil, Plus, RotateCcw, Search, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AppModal from '@/components/AppModal.vue';
import AppTable, { type TableColumn } from '@/components/AppTable.vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import Pagination, { type PaginationLink } from '@/components/Pagination.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Perpustakaan', href: '/admin/library' },
        ],
    },
});

const props = defineProps<{
    initialTab?: string;
    books: {
        data: Array<{
            id: number;
            code: string;
            isbn: string | null;
            title: string;
            author: string;
            publisher: string | null;
            year: number | null;
            category: string;
            stock: number;
            available_stock: number;
            description: string | null;
        }>;
        links?: PaginationLink[];
    };
    loans: Array<{
        id: number;
        loan_code: string;
        loan_date: string;
        due_date: string;
        returned_at: string | null;
        status: string;
        fine_amount: number;
        notes: string | null;
        book?: { id: number; code: string; title: string };
        borrower?: { id: number; name: string };
    }>;
    availableBooks: Array<{ id: number; code: string; title: string; available_stock: number }>;
    borrowers: Array<{ id: number; name: string; email: string }>;
    summary: {
        total_titles: number;
        total_stock: number;
        available_stock: number;
        active_loans: number;
        overdue_loans: number;
    };
    finePerDay: number;
    filters?: { search?: string };
}>();

const activeTab = ref<'books' | 'loans'>(props.initialTab === 'loans' ? 'loans' : 'books');
watch(
    () => props.initialTab,
    (val) => {
        if (val === 'books' || val === 'loans') {
            activeTab.value = val;
        }
    },
);
const search = ref(props.filters?.search ?? '');
const showBookModal = ref(false);
const showLoanModal = ref(false);
const editingBookId = ref<number | null>(null);
const deleteBookTarget = ref<{ id: number; title: string } | null>(null);

const bookForm = useForm({
    code: '',
    isbn: '',
    title: '',
    author: '',
    publisher: '',
    year: '' as number | '',
    category: 'Pelajaran',
    stock: 1,
    description: '',
});

const today = new Date().toISOString().slice(0, 10);
const nextWeek = new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 10);

const loanForm = useForm({
    book_id: props.availableBooks[0]?.id ?? ('' as number | ''),
    borrower_user_id: props.borrowers[0]?.id ?? ('' as number | ''),
    loan_date: today,
    due_date: nextWeek,
    notes: '',
});

const applySearch = () => {
    router.get('/admin/library', { search: search.value || undefined }, { preserveState: true, replace: true });
};

const openCreateBook = () => {
    editingBookId.value = null;
    bookForm.reset();
    showBookModal.value = true;
};

const openEditBook = (b: (typeof props.books.data)[number]) => {
    editingBookId.value = b.id;
    bookForm.code = b.code;
    bookForm.isbn = b.isbn ?? '';
    bookForm.title = b.title;
    bookForm.author = b.author;
    bookForm.publisher = b.publisher ?? '';
    bookForm.year = b.year ?? '';
    bookForm.category = b.category;
    bookForm.stock = b.stock;
    bookForm.description = b.description ?? '';
    showBookModal.value = true;
};

const submitBook = () => {
    if (editingBookId.value) {
        bookForm.put(`/admin/library/books/${editingBookId.value}`, {
            onSuccess: () => {
                editingBookId.value = null;
                showBookModal.value = false;
            },
        });
        return;
    }
    bookForm.post('/admin/library/books', {
        onSuccess: () => {
            bookForm.reset();
            showBookModal.value = false;
        },
    });
};

const confirmDeleteBook = () => {
    if (!deleteBookTarget.value) return;
    router.delete(`/admin/library/books/${deleteBookTarget.value.id}`, {
        onSuccess: () => {
            deleteBookTarget.value = null;
        },
    });
};

const submitLoan = () => {
    loanForm.post('/admin/library/loans', {
        onSuccess: () => {
            loanForm.reset('notes');
            showLoanModal.value = false;
        },
    });
};

const returnLoan = (loanId: number) => {
    router.patch(`/admin/library/loans/${loanId}/return`, { status: 'returned' });
};

const stats = computed<StatItem[]>(() => [
    { label: 'Judul Buku', value: props.summary.total_titles },
    { label: 'Total Eksemplar', value: props.summary.total_stock },
    { label: 'Tersedia', value: props.summary.available_stock, tone: 'emerald' },
    { label: 'Sedang Dipinjam', value: props.summary.active_loans, tone: 'amber' },
    { label: 'Terlambat', value: props.summary.overdue_loans, tone: props.summary.overdue_loans > 0 ? 'red' : 'default' },
]);

const bookColumns: TableColumn[] = [
    { key: 'code', label: 'Kode', headerClass: 'sm:pl-4', cellClass: 'font-mono text-[11px] text-muted-foreground sm:pl-4' },
    { key: 'title', label: 'Judul & Pengarang' },
    { key: 'category', label: 'Kategori', cellClass: 'text-xs' },
    { key: 'stock', label: 'Tersedia / Total', align: 'center', cellClass: 'font-mono text-xs' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const loanColumns: TableColumn[] = [
    { key: 'loan_code', label: 'Kode Pinjam', headerClass: 'sm:pl-4', cellClass: 'font-mono text-[11px] text-muted-foreground sm:pl-4' },
    { key: 'book', label: 'Buku' },
    { key: 'borrower', label: 'Peminjam' },
    { key: 'dates', label: 'Pinjam / Jatuh Tempo', cellClass: 'font-mono text-[11px]' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const formatRp = (val: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);
</script>

<template>
    <Head title="Perpustakaan" />

    <PageHeaderActions>
        <button
            v-if="activeTab === 'books'"
            type="button"
            class="inline-flex h-8 items-center gap-1 rounded-lg bg-foreground px-3 text-xs font-medium text-background"
            @click="openCreateBook"
        >
            <Plus class="h-3.5 w-3.5" /> Tambah Buku
        </button>
        <button
            v-else
            type="button"
            class="inline-flex h-8 items-center gap-1 rounded-lg bg-foreground px-3 text-xs font-medium text-background"
            @click="showLoanModal = true"
        >
            <BookOpen class="h-3.5 w-3.5" /> Catat Peminjaman
        </button>
    </PageHeaderActions>

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <StatsRail :items="stats" />

        <template v-if="activeTab === 'books'">
            <form class="flex gap-2 bg-card px-4 py-3 sm:px-6" @submit.prevent="applySearch">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari judul, pengarang, kode rak, atau ISBN..."
                        class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs"
                    />
                </div>
                <button type="submit" class="h-9 rounded-lg border px-3 text-xs font-medium hover:bg-muted">Cari</button>
            </form>

            <AppTable :columns="bookColumns" :items="books.data" empty-text="Belum ada koleksi buku.">
                <template #cell-title="{ item }">
                    <p class="text-[13px] font-semibold">{{ item.title }}</p>
                    <p class="text-[11px] text-muted-foreground">{{ item.author }} {{ item.year ? `(${item.year})` : '' }}</p>
                </template>
                <template #cell-stock="{ item }">
                    <span :class="item.available_stock === 0 ? 'font-bold text-destructive' : 'font-semibold text-emerald-700'">
                        {{ item.available_stock }}
                    </span>
                    / {{ item.stock }}
                </template>
                <template #cell-actions="{ item }">
                    <div class="inline-flex items-center gap-1">
                        <button
                            type="button"
                            class="inline-flex h-7 w-7 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground"
                            @click="openEditBook(item)"
                        >
                            <Pencil class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            class="inline-flex h-7 w-7 items-center justify-center rounded-md text-destructive hover:bg-destructive/10"
                            @click="deleteBookTarget = { id: item.id, title: item.title }"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </template>
            </AppTable>
            <Pagination :links="books.links" />
        </template>

        <template v-else>
            <div class="bg-muted/20 px-4 py-2.5 text-xs text-muted-foreground sm:px-6">
                Tarif denda keterlambatan: <strong class="font-mono text-foreground">{{ formatRp(finePerDay) }}/hari</strong> (dapat diubah di Pengaturan Sekolah).
            </div>
            <AppTable :columns="loanColumns" :items="loans" empty-text="Belum ada transaksi peminjaman.">
                <template #cell-book="{ item }">
                    <p class="text-[13px] font-medium">{{ item.book?.title || '-' }}</p>
                    <p class="font-mono text-[11px] text-muted-foreground">{{ item.book?.code }}</p>
                </template>
                <template #cell-borrower="{ item }">{{ item.borrower?.name || '-' }}</template>
                <template #cell-dates="{ item }">{{ item.loan_date }} &rarr; {{ item.due_date }}</template>
                <template #cell-status="{ item }">
                    <span
                        class="rounded px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase"
                        :class="item.status === 'returned' ? 'bg-emerald-500/15 text-emerald-700' : 'bg-amber-500/15 text-amber-700'"
                    >
                        {{ item.status === 'borrowed' ? 'Dipinjam' : item.status === 'returned' ? 'Kembali' : 'Hilang' }}
                    </span>
                    <span v-if="item.fine_amount > 0" class="ml-1 font-mono text-[11px] text-destructive">
                        ({{ formatRp(item.fine_amount) }})
                    </span>
                </template>
                <template #cell-actions="{ item }">
                    <button
                        v-if="item.status === 'borrowed'"
                        type="button"
                        class="inline-flex items-center gap-1 rounded border px-2 py-1 text-[11px] font-medium hover:bg-muted"
                        @click="returnLoan(item.id)"
                    >
                        <RotateCcw class="h-3 w-3" /> Kembalikan
                    </button>
                    <span v-else class="font-mono text-[11px] text-muted-foreground">{{ item.returned_at || '-' }}</span>
                </template>
            </AppTable>
        </template>
    </div>

    <AppModal :open="showBookModal" :title="editingBookId ? 'Edit Data Buku' : 'Tambah Buku Baru'" @close="showBookModal = false">
        <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submitBook">
            <input v-model="bookForm.code" type="text" placeholder="Kode Rak / Eksemplar" required class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
            <input v-model="bookForm.isbn" type="text" placeholder="ISBN (Opsional)" class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
            <input v-model="bookForm.title" type="text" placeholder="Judul Buku" required class="h-9 rounded-lg border bg-background px-3 text-sm sm:col-span-2" />
            <input v-model="bookForm.author" type="text" placeholder="Pengarang" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <input v-model="bookForm.publisher" type="text" placeholder="Penerbit (Opsional)" class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <input v-model="bookForm.category" type="text" placeholder="Kategori (Pelajaran/Fiksi/Agama)" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <div class="grid grid-cols-2 gap-2">
                <input v-model="bookForm.year" type="number" placeholder="Tahun" class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
                <input v-model="bookForm.stock" type="number" min="1" placeholder="Stok" required class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
            </div>
            <textarea v-model="bookForm.description" rows="2" placeholder="Sinopsis / Keterangan (Opsional)" class="rounded-lg border bg-background p-3 text-sm sm:col-span-2" />
            <div class="flex justify-end gap-2 pt-2 sm:col-span-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showBookModal = false">Batal</button>
                <button type="submit" :disabled="bookForm.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
            </div>
        </form>
    </AppModal>

    <AppModal :open="showLoanModal" title="Catat Peminjaman Buku" @close="showLoanModal = false">
        <form class="space-y-3" @submit.prevent="submitLoan">
            <div>
                <label class="mb-1 block text-xs font-medium">Pilih Buku Tersedia</label>
                <select v-model="loanForm.book_id" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm">
                    <option v-for="b in availableBooks" :key="b.id" :value="b.id">{{ b.code }} — {{ b.title }} (Stok: {{ b.available_stock }})</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium">Peminjam (Siswa / Guru)</label>
                <select v-model="loanForm.borrower_user_id" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm">
                    <option v-for="u in borrowers" :key="u.id" :value="u.id">{{ u.name }} ({{ u.email }})</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="mb-1 block text-xs font-medium">Tanggal Pinjam</label>
                    <input v-model="loanForm.loan_date" type="date" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Jatuh Tempo</label>
                    <input v-model="loanForm.due_date" type="date" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                </div>
            </div>
            <input v-model="loanForm.notes" type="text" placeholder="Catatan (Opsional)" class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showLoanModal = false">Batal</button>
                <button type="submit" :disabled="loanForm.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
            </div>
        </form>
    </AppModal>

    <AppModal :open="deleteBookTarget !== null" title="Hapus Buku" @close="deleteBookTarget = null">
        <div class="space-y-4 text-sm">
            <p class="text-muted-foreground">Hapus buku <strong class="text-foreground">{{ deleteBookTarget?.title }}</strong> dari katalog?</p>
            <div class="flex justify-end gap-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="deleteBookTarget = null">Batal</button>
                <button type="button" class="h-9 rounded-lg bg-destructive px-4 text-xs font-medium text-white" @click="confirmDeleteBook">Hapus</button>
            </div>
        </div>
    </AppModal>
</template>
