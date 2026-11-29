<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus, Search, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppTable, { type TableColumn } from '@/components/AppTable.vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Gelombang PPDB', href: '/admin/ppdb/waves' },
        ],
    },
});

const props = defineProps<{
    waves: Array<{
        id: number;
        name: string;
        academic_year: string;
        start_date: string;
        end_date: string;
        announcement_date: string;
        quota: number;
        is_active: boolean;
        registrations_count: number;
    }>;
}>();

const showModal = ref(false);
const searchQuery = ref('');

const filteredWaves = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.waves;
    return props.waves.filter(
        (w) => w.name.toLowerCase().includes(q) || w.academic_year.toLowerCase().includes(q),
    );
});

const form = useForm({
    name: '',
    academic_year: '2026/2027',
    start_date: '',
    end_date: '',
    announcement_date: '',
    quota: 200,
    is_active: true,
});

const submit = () => {
    form.post('/admin/ppdb/waves', {
        onSuccess: () => {
            form.reset();
            showModal.value = false;
        },
    });
};

const columns: TableColumn[] = [
    { key: 'name', label: 'Nama Gelombang', headerClass: 'sm:pl-4', cellClass: 'text-[13px] font-medium sm:pl-4' },
    { key: 'period', label: 'Periode', cellClass: 'font-mono text-[11px]' },
    { key: 'quota', label: 'Pendaftar / Kuota', cellClass: 'font-mono font-semibold' },
    { key: 'status', label: 'Status', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const stats = computed<StatItem[]>(() => [
    { label: 'Total Gelombang', value: props.waves.length },
    { label: 'Gelombang Aktif', value: props.waves.filter((w) => w.is_active).length, tone: 'emerald' },
    { label: 'Nonaktif', value: props.waves.filter((w) => !w.is_active).length, tone: 'amber' },
    { label: 'Total Pendaftar', value: props.waves.reduce((sum, w) => sum + w.registrations_count, 0) },
    { label: 'Total Kuota', value: props.waves.reduce((sum, w) => sum + w.quota, 0) },
]);
</script>

<template>
    <Head title="Gelombang PPDB" />

    <PageHeaderActions>
        <button
            type="button"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3 text-xs font-medium text-background hover:opacity-90"
            @click="showModal = true"
        >
            <Plus class="h-3.5 w-3.5" /> Tambah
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
                    placeholder="Cari nama gelombang atau tahun ajaran..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>
        </div>

        <AppTable :columns="columns" :items="filteredWaves" empty-text="Belum ada gelombang PPDB.">
            <template #cell-name="{ item }">
                {{ item.name }}
                <span class="ml-1 font-mono text-[11px] text-muted-foreground">({{ item.academic_year }})</span>
            </template>
            <template #cell-period="{ item }">{{ item.start_date }} — {{ item.end_date }}</template>
            <template #cell-quota="{ item }">{{ item.registrations_count }} / {{ item.quota }}</template>
            <template #cell-status="{ item }">
                <button
                    type="button"
                    class="rounded px-2 py-0.5 font-mono text-[10px] font-semibold uppercase"
                    :class="item.is_active ? 'bg-emerald-500/15 text-emerald-700' : 'bg-muted text-muted-foreground'"
                    @click="router.patch(`/admin/ppdb/waves/${item.id}/toggle`)"
                >
                    {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                </button>
            </template>
        </AppTable>
    </div>

    <!-- Modal / Bottom Sheet: Tambah Gelombang -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-0 sm:p-4">
        <div class="w-full bg-card shadow-xl max-sm:fixed max-sm:bottom-0 max-sm:rounded-t-2xl sm:max-w-lg sm:rounded-xl sm:border">
            <div class="flex items-center justify-between border-b px-5 py-4">
                <h2 class="text-sm font-bold">Tambah Gelombang PPDB</h2>
                <button type="button" class="rounded-md p-1 hover:bg-muted" @click="showModal = false">
                    <X class="h-4 w-4" />
                </button>
            </div>
            <form class="grid gap-3 p-5 sm:grid-cols-2" @submit.prevent="submit">
                <input v-model="form.name" type="text" placeholder="Nama Gelombang" required class="h-9 rounded-lg border bg-background px-3 text-sm sm:col-span-2" />
                <input v-model="form.academic_year" type="text" placeholder="2026/2027" required class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
                <input v-model="form.quota" type="number" min="1" placeholder="Kuota" required class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
                <div>
                    <label class="mb-1 block text-xs font-medium">Tanggal Buka</label>
                    <input v-model="form.start_date" type="date" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Tanggal Tutup</label>
                    <input v-model="form.end_date" type="date" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium">Tanggal Pengumuman</label>
                    <input v-model="form.announcement_date" type="date" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2 sm:col-span-2">
                    <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showModal = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</template>
