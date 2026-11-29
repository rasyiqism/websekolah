<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Download, FileDown, FileUp, Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppModal from '@/components/AppModal.vue';
import AppTable, { type TableColumn } from '@/components/AppTable.vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import Pagination, { type PaginationLink } from '@/components/Pagination.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Data Siswa', href: '/admin/academic/students' },
        ],
    },
});

interface StudentItem {
    id: number;
    nis: string;
    nisn: string;
    gender: string;
    birth_place: string;
    birth_date: string;
    religion: string;
    parent_name: string | null;
    parent_phone: string | null;
    status: string;
    user?: { name: string; email: string };
    classes?: Array<{ id: number; name: string }>;
}

const props = defineProps<{
    students: {
        data: StudentItem[];
        total?: number;
        links?: PaginationLink[];
    };
    classes: Array<{ id: number; name: string }>;
    filters?: { search?: string; class_id?: string };
}>();

const showCreateModal = ref(false);
const showImportModal = ref(false);
const editingId = ref<number | null>(null);
const search = ref(props.filters?.search ?? '');
const classFilter = ref(props.filters?.class_id || 'all');
const selectedIds = ref<Array<string | number>>([]);
const bulkClassId = ref<string | number>('');

const studentColumns: TableColumn[] = [
    { key: 'nis_nisn', label: 'NIS / NISN', cellClass: 'font-mono text-[11px] text-muted-foreground' },
    { key: 'name', label: 'Nama Siswa', cellClass: 'text-[13px] font-medium' },
    { key: 'classes', label: 'Kelas' },
    { key: 'parent_phone', label: 'WA Ortu', cellClass: 'font-mono text-[11px]' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const stats = computed<StatItem[]>(() => [
    { label: 'Total Siswa', value: props.students.total ?? props.students.data.length },
    { label: 'Siswa Aktif', value: props.students.data.filter((s) => s.status === 'aktif').length, tone: 'emerald' },
    { label: 'Laki-laki (L)', value: props.students.data.filter((s) => s.gender === 'L').length },
    { label: 'Perempuan (P)', value: props.students.data.filter((s) => s.gender === 'P').length },
    { label: 'Belum Masuk Kelas', value: props.students.data.filter((s) => !s.classes || s.classes.length === 0).length, tone: 'amber' },
]);

const filter = () => {
    selectedIds.value = [];
    router.get(
        '/admin/academic/students',
        { search: search.value || undefined, class_id: classFilter.value === 'all' ? undefined : classFilter.value },
        { preserveState: true, replace: true },
    );
};

const submitBulkAssign = () => {
    if (!bulkClassId.value || selectedIds.value.length === 0) return;
    router.post(
        '/admin/academic/students/bulk-assign-class',
        { student_ids: selectedIds.value, class_id: bulkClassId.value },
        {
            onSuccess: () => {
                selectedIds.value = [];
                bulkClassId.value = '';
            },
        },
    );
};

const form = useForm({
    name: '',
    email: '',
    nis: '',
    nisn: '',
    gender: 'L',
    birth_place: '',
    birth_date: '',
    religion: 'Islam',
    parent_name: '',
    parent_phone: '',
    status: 'aktif',
    class_id: '' as string | number,
});

const importForm = useForm({
    csv_file: null as File | null,
    class_id: '',
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.gender = 'L';
    form.religion = 'Islam';
    form.status = 'aktif';
    showCreateModal.value = true;
};

const openEdit = (s: StudentItem) => {
    editingId.value = s.id;
    form.name = s.user?.name ?? '';
    form.email = s.user?.email ?? '';
    form.nis = s.nis;
    form.nisn = s.nisn;
    form.gender = s.gender;
    form.birth_place = s.birth_place;
    form.birth_date = s.birth_date;
    form.religion = s.religion;
    form.parent_name = s.parent_name ?? '';
    form.parent_phone = s.parent_phone ?? '';
    form.status = s.status;
    form.class_id = s.classes?.[0]?.id ?? '';
    showCreateModal.value = true;
};

const submitStudent = () => {
    if (editingId.value) {
        form.put(`/admin/academic/students/${editingId.value}`, {
            onSuccess: () => {
                form.reset();
                showCreateModal.value = false;
            },
        });
    } else {
        form.post('/admin/academic/students', {
            onSuccess: () => {
                form.reset();
                showCreateModal.value = false;
            },
        });
    }
};

const deleteTarget = ref<{ id: number; name: string } | null>(null);

const deleteStudent = (id: number, name: string) => {
    deleteTarget.value = { id, name };
};

const confirmDeleteStudent = () => {
    if (!deleteTarget.value) return;
    router.delete(`/admin/academic/students/${deleteTarget.value.id}`, {
        onSuccess: () => {
            deleteTarget.value = null;
        },
    });
};

const submitImport = () => {
    importForm.post('/admin/academic/students/import', {
        forceFormData: true,
        onSuccess: () => {
            importForm.reset();
            showImportModal.value = false;
        },
    });
};
</script>

<template>
    <Head title="Data Siswa" />

    <PageHeaderActions>
        <a
            href="/admin/academic/students/export"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg border bg-background px-2.5 text-xs font-medium hover:bg-muted"
        >
            <Download class="h-3.5 w-3.5" /> Export
        </a>
        <button
            type="button"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg border bg-background px-2.5 text-xs font-medium hover:bg-muted"
            @click="showImportModal = true"
        >
            <FileUp class="h-3.5 w-3.5" /> Import
        </button>
        <button
            type="button"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3 text-xs font-medium text-background hover:opacity-90"
            @click="openCreate"
        >
            <Plus class="h-3.5 w-3.5" /> Tambah
        </button>
    </PageHeaderActions>

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <StatsRail :items="stats" />

        <form class="flex flex-col gap-2 bg-card px-4 py-3 sm:flex-row sm:items-center sm:px-6" @submit.prevent="filter">
            <div class="relative flex-1">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    v-model="search"
                    type="search"
                    placeholder="Cari nama, NIS, NISN..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>
            <Select v-model="classFilter" @update:model-value="filter">
                <SelectTrigger class="h-9 min-w-44 rounded-lg bg-background text-xs">
                    <SelectValue placeholder="Semua Kelas" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Semua Kelas</SelectItem>
                    <SelectItem value="unassigned">Belum Masuk Kelas</SelectItem>
                    <SelectItem v-for="c in classes" :key="c.id" :value="String(c.id)">{{ c.name }}</SelectItem>
                </SelectContent>
            </Select>
        </form>

        <div v-if="selectedIds.length > 0" class="flex flex-wrap items-center justify-between gap-3 bg-muted/40 px-4 py-2.5 sm:px-6">
            <span class="font-mono text-xs font-medium text-muted-foreground">{{ selectedIds.length }} siswa dipilih</span>
            <div class="flex flex-wrap items-center gap-2">
                <select v-model="bulkClassId" class="h-8 rounded-lg border bg-background px-2.5 text-xs">
                    <option value="">-- Pilih Kelas Tujuan --</option>
                    <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <button
                    type="button"
                    :disabled="!bulkClassId"
                    class="h-8 rounded-lg bg-foreground px-3 text-xs font-medium text-background disabled:opacity-40"
                    @click="submitBulkAssign"
                >
                    Masukkan ke Kelas
                </button>
            </div>
        </div>

        <AppTable
            v-model:selected-ids="selectedIds"
            :columns="studentColumns"
            :items="students.data"
            selectable
            empty-text="Belum ada data siswa."
        >
            <template #cell-nis_nisn="{ item }">{{ item.nis }} / {{ item.nisn }}</template>
            <template #cell-name="{ item }">{{ item.user?.name }}</template>
            <template #cell-classes="{ item }">{{ item.classes?.map((c) => c.name).join(', ') || '-' }}</template>
            <template #cell-parent_phone="{ item }">{{ item.parent_phone || '-' }}</template>
            <template #cell-status="{ item }">
                <span class="rounded bg-emerald-500/15 px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase text-emerald-700">
                    {{ item.status }}
                </span>
            </template>
            <template #cell-actions="{ item }">
                <div class="inline-flex items-center gap-0.5">
                    <button type="button" aria-label="Edit siswa" class="inline-flex h-7 w-7 items-center justify-center rounded-md hover:bg-muted" @click="openEdit(item)">
                        <Pencil class="h-3.5 w-3.5" aria-hidden="true" />
                    </button>
                    <button type="button" aria-label="Hapus siswa" class="inline-flex h-7 w-7 items-center justify-center rounded-md text-destructive hover:bg-destructive/10" @click="deleteStudent(item.id, item.user?.name || '')">
                        <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                    </button>
                </div>
            </template>
        </AppTable>
        <Pagination :links="students.links" />
    </div>

    <!-- Modal Tambah / Edit Siswa -->
    <AppModal :open="showCreateModal" :title="editingId ? 'Edit Data Siswa' : 'Tambah Siswa'" max-width-class="sm:max-w-2xl" @close="showCreateModal = false">
        <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submitStudent">
            <input v-model="form.name" type="text" placeholder="Nama Lengkap" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <input v-model="form.email" type="email" placeholder="Email" spellcheck="false" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <input v-model="form.nis" type="text" placeholder="NIS" spellcheck="false" required class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
            <input v-model="form.nisn" type="text" placeholder="NISN" spellcheck="false" required class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
            <select v-model="form.gender" class="h-9 rounded-lg border bg-background px-3 text-sm">
                <option value="L">Laki-laki</option>
                <option value="P">Perempuan</option>
            </select>
            <select v-model="form.class_id" class="h-9 rounded-lg border bg-background px-3 text-sm">
                <option value="">-- Pilih Kelas --</option>
                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <input v-model="form.birth_place" type="text" placeholder="Tempat Lahir" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <input v-model="form.birth_date" type="date" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <input v-model="form.religion" type="text" placeholder="Agama" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <input v-model="form.parent_name" type="text" placeholder="Nama Orang Tua / Wali" class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <input v-model="form.parent_phone" type="tel" placeholder="No. WA Orang Tua (628…)" class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
            <select v-if="editingId" v-model="form.status" class="h-9 rounded-lg border bg-background px-3 text-sm">
                <option value="aktif">Aktif</option>
                <option value="lulus">Lulus</option>
                <option value="mutasi">Mutasi</option>
                <option value="drop_out">Drop Out</option>
            </select>
            <div class="flex justify-end gap-2 pt-2 sm:col-span-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showCreateModal = false">Batal</button>
                <button type="submit" :disabled="form.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
            </div>
        </form>
    </AppModal>

    <!-- Modal Import Excel / CSV -->
    <AppModal :open="showImportModal" title="Import Excel / CSV (Dapodik / EMIS 4.0)" @close="showImportModal = false">
        <form class="space-y-4" @submit.prevent="submitImport">
            <div class="flex items-start justify-between gap-2">
                <p class="text-[11px] leading-relaxed text-muted-foreground">
                    Unggah langsung file <strong>.xlsx</strong> / <strong>.csv</strong> hasil unduhan <em>Daftar Peserta Didik</em> Dapodik atau <em>Daftar Siswa</em> EMIS 4.0, atau gunakan template standar.
                </p>
                <a
                    href="/admin/academic/students/template"
                    class="inline-flex shrink-0 items-center gap-1 rounded border px-2 py-1 text-[11px] font-medium hover:bg-muted"
                >
                    <FileDown class="h-3 w-3" aria-hidden="true" /> Template
                </a>
            </div>
            <input
                type="file"
                accept=".xlsx,.csv,.txt"
                required
                class="w-full text-xs"
                @change="(e) => (importForm.csv_file = (e.target as HTMLInputElement).files?.[0] ?? null)"
            />
            <select v-model="importForm.class_id" class="h-9 w-full rounded-lg border bg-background px-3 text-sm">
                <option value="">-- Masukkan ke Kelas (Opsional) --</option>
                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <div class="flex justify-end gap-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showImportModal = false">Batal</button>
                <button type="submit" :disabled="importForm.processing" class="h-9 rounded-lg bg-emerald-600 px-4 text-xs font-medium text-white">Import</button>
            </div>
        </form>
    </AppModal>

    <AppModal :open="deleteTarget !== null" title="Hapus Data Siswa" @close="deleteTarget = null">
        <div class="space-y-4 text-sm">
            <p class="text-muted-foreground">
                Yakin ingin menghapus data siswa <strong class="text-foreground">{{ deleteTarget?.name }}</strong>?
            </p>
            <div class="flex justify-end gap-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="deleteTarget = null">Batal</button>
                <button type="button" class="h-9 rounded-lg bg-destructive px-4 text-xs font-medium text-white" @click="confirmDeleteStudent">Hapus</button>
            </div>
        </div>
    </AppModal>
</template>
