<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { FileDown, FileUp, Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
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
            { title: 'Data Guru', href: '/admin/academic/teachers' },
        ],
    },
});

interface TeacherItem {
    id: number;
    nip: string | null;
    nuptk: string | null;
    gender: string;
    phone: string | null;
    major: string | null;
    employment_status: string;
    user?: { name: string; email: string };
}

const props = defineProps<{
    teachers: {
        data: TeacherItem[];
        total?: number;
        links?: PaginationLink[];
    };
}>();

const showModal = ref(false);
const showImportModal = ref(false);
const editingId = ref<number | null>(null);
const searchQuery = ref('');

const filteredTeachers = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.teachers.data;
    return props.teachers.data.filter(
        (t) =>
            (t.user?.name ?? '').toLowerCase().includes(q) ||
            (t.nip ?? '').toLowerCase().includes(q) ||
            (t.major ?? '').toLowerCase().includes(q) ||
            t.employment_status.toLowerCase().includes(q),
    );
});

const teacherColumns: TableColumn[] = [
    { key: 'name', label: 'Nama Guru', headerClass: 'sm:pl-4', cellClass: 'text-[13px] font-medium sm:pl-4' },
    { key: 'nip', label: 'NIP', cellClass: 'font-mono text-[11px] text-muted-foreground' },
    { key: 'major', label: 'Bidang Studi' },
    { key: 'employment_status', label: 'Status', cellClass: 'font-mono text-[11px] font-semibold' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const stats = computed<StatItem[]>(() => [
    { label: 'Total Guru & Tendik', value: props.teachers.total ?? props.teachers.data.length },
    { label: 'PNS', value: props.teachers.data.filter((t) => t.employment_status === 'PNS').length, tone: 'emerald' },
    { label: 'PPPK', value: props.teachers.data.filter((t) => t.employment_status === 'PPPK').length, tone: 'emerald' },
    { label: 'GTT / Honorer', value: props.teachers.data.filter((t) => t.employment_status === 'GTT').length, tone: 'amber' },
    { label: 'Yayasan / Staf', value: props.teachers.data.filter((t) => ['Yayasan', 'Staf'].includes(t.employment_status)).length },
]);

const importForm = useForm({
    csv_file: null as File | null,
});

const form = useForm({
    name: '',
    email: '',
    nip: '',
    nuptk: '',
    gender: 'L',
    phone: '',
    major: '',
    employment_status: 'GTT',
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.gender = 'L';
    form.employment_status = 'GTT';
    showModal.value = true;
};

const openEdit = (t: TeacherItem) => {
    editingId.value = t.id;
    form.name = t.user?.name ?? '';
    form.email = t.user?.email ?? '';
    form.nip = t.nip ?? '';
    form.nuptk = t.nuptk ?? '';
    form.gender = t.gender || 'L';
    form.phone = t.phone ?? '';
    form.major = t.major ?? '';
    form.employment_status = t.employment_status || 'GTT';
    showModal.value = true;
};

const submit = () => {
    if (editingId.value) {
        form.put(`/admin/academic/teachers/${editingId.value}`, {
            onSuccess: () => {
                form.reset();
                showModal.value = false;
            },
        });
    } else {
        form.post('/admin/academic/teachers', {
            onSuccess: () => {
                form.reset();
                showModal.value = false;
            },
        });
    }
};

const deleteTarget = ref<{ id: number; name: string } | null>(null);

const deleteTeacher = (id: number, name: string) => {
    deleteTarget.value = { id, name };
};

const confirmDeleteTeacher = () => {
    if (!deleteTarget.value) return;
    router.delete(`/admin/academic/teachers/${deleteTarget.value.id}`, {
        onSuccess: () => {
            deleteTarget.value = null;
        },
    });
};

const submitImport = () => {
    importForm.post('/admin/academic/teachers/import', {
        forceFormData: true,
        onSuccess: () => {
            importForm.reset();
            showImportModal.value = false;
        },
    });
};
</script>

<template>
    <Head title="Data Guru" />

    <PageHeaderActions>
        <button
            type="button"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg border bg-background px-3 text-xs font-medium hover:bg-muted"
            @click="showImportModal = true"
        >
            <FileUp class="h-3.5 w-3.5" aria-hidden="true" /> Import CSV
        </button>
        <button
            type="button"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3 text-xs font-medium text-background hover:opacity-90"
            @click="openCreate"
        >
            <Plus class="h-3.5 w-3.5" aria-hidden="true" /> Tambah
        </button>
    </PageHeaderActions>

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <StatsRail :items="stats" />

        <div class="flex items-center bg-card px-4 py-3 sm:px-6">
            <div class="relative flex-1">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Cari nama guru, NIP, bidang studi..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>
        </div>

        <AppTable :columns="teacherColumns" :items="filteredTeachers" empty-text="Belum ada data guru.">
            <template #cell-name="{ item }">{{ item.user?.name }}</template>
            <template #cell-nip="{ item }">{{ item.nip || '-' }}</template>
            <template #cell-major="{ item }">{{ item.major || '-' }}</template>
            <template #cell-actions="{ item }">
                <div class="inline-flex items-center gap-0.5">
                    <button type="button" aria-label="Edit guru" class="inline-flex h-7 w-7 items-center justify-center rounded-md hover:bg-muted" @click="openEdit(item)">
                        <Pencil class="h-3.5 w-3.5" aria-hidden="true" />
                    </button>
                    <button type="button" aria-label="Hapus guru" class="inline-flex h-7 w-7 items-center justify-center rounded-md text-destructive hover:bg-destructive/10" @click="deleteTeacher(item.id, item.user?.name || '')">
                        <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                    </button>
                </div>
            </template>
        </AppTable>
        <Pagination :links="teachers.links" />
    </div>

    <!-- Modal Tambah / Edit Guru -->
    <AppModal :open="showModal" :title="editingId ? 'Edit Guru / Staf' : 'Tambah Guru / Staf'" @close="showModal = false">
        <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submit">
            <input v-model="form.name" type="text" placeholder="Nama & Gelar" required class="h-9 rounded-lg border bg-background px-3 text-sm sm:col-span-2" />
            <input v-model="form.email" type="email" placeholder="Email" spellcheck="false" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <input v-model="form.nip" type="text" placeholder="NIP (Opsional)" spellcheck="false" class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
            <input v-model="form.major" type="text" placeholder="Bidang Studi" class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <select v-model="form.gender" class="h-9 rounded-lg border bg-background px-3 text-sm">
                <option value="L">Laki-laki</option>
                <option value="P">Perempuan</option>
            </select>
            <input v-model="form.phone" type="tel" placeholder="No. HP / WA" class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
            <select v-model="form.employment_status" class="h-9 rounded-lg border bg-background px-3 text-sm">
                <option value="PNS">PNS</option>
                <option value="PPPK">PPPK</option>
                <option value="GTT">GTT / Honorer</option>
                <option value="Yayasan">Guru Yayasan</option>
                <option value="Staf">Staf TU</option>
            </select>
            <div class="flex justify-end gap-2 pt-2 sm:col-span-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showModal = false">Batal</button>
                <button type="submit" :disabled="form.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
            </div>
        </form>
    </AppModal>

    <!-- Modal Import Excel / CSV Guru -->
    <AppModal :open="showImportModal" title="Import Excel / CSV Guru (Dapodik / EMIS / SIMPATIKA)" @close="showImportModal = false">
        <form class="space-y-4" @submit.prevent="submitImport">
            <div class="flex items-start justify-between gap-2">
                <p class="text-[11px] leading-relaxed text-muted-foreground">
                    Unggah langsung file <strong>.xlsx</strong> / <strong>.csv</strong> hasil unduhan <em>Daftar GTK</em> Dapodik atau ekspor EMIS GTK / SIMPATIKA, atau gunakan template standar.
                </p>
                <a
                    href="/admin/academic/teachers/template"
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
            <div class="flex justify-end gap-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showImportModal = false">Batal</button>
                <button type="submit" :disabled="importForm.processing" class="h-9 rounded-lg bg-emerald-600 px-4 text-xs font-medium text-white">Import</button>
            </div>
        </form>
    </AppModal>

    <AppModal :open="deleteTarget !== null" title="Hapus Data Guru" @close="deleteTarget = null">
        <div class="space-y-4 text-sm">
            <p class="text-muted-foreground">
                Yakin ingin menghapus data guru <strong class="text-foreground">{{ deleteTarget?.name }}</strong>?
            </p>
            <div class="flex justify-end gap-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="deleteTarget = null">Batal</button>
                <button type="button" class="h-9 rounded-lg bg-destructive px-4 text-xs font-medium text-white" @click="confirmDeleteTeacher">Hapus</button>
            </div>
        </div>
    </AppModal>
</template>
