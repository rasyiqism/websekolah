<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Download, Eye, Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppTable, { type TableColumn } from '@/components/AppTable.vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Pendaftar PPDB', href: '/admin/ppdb/registrations' },
        ],
    },
});

const props = defineProps<{
    registrations: {
        data: Array<{
            id: number;
            registration_number: string;
            full_name: string;
            nisn: string;
            entry_track: string;
            previous_school_name: string;
            final_score: number;
            status: string;
        }>;
    };
    filters: { search?: string; status?: string; entry_track?: string };
}>();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status || 'all');
const entryTrack = ref(props.filters.entry_track || 'all');

const filter = () => {
    router.get(
        '/admin/ppdb/registrations',
        {
            search: search.value || undefined,
            status: status.value === 'all' ? undefined : status.value,
            entry_track: entryTrack.value === 'all' ? undefined : entryTrack.value,
        },
        { preserveState: true, replace: true },
    );
};

const columns: TableColumn[] = [
    { key: 'registration_number', label: 'No. Daftar', headerClass: 'sm:pl-4', cellClass: 'font-mono text-[11px] text-muted-foreground sm:pl-4' },
    { key: 'candidate', label: 'Calon Siswa' },
    { key: 'entry_track', label: 'Jalur', cellClass: 'uppercase' },
    { key: 'final_score', label: 'Skor', cellClass: 'font-mono font-semibold' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const stats = computed<StatItem[]>(() => [
    { label: 'Total Pendaftar', value: props.registrations.data.length },
    { label: 'Lolos (Passed)', value: props.registrations.data.filter((r) => r.status === 'passed').length, tone: 'emerald' },
    { label: 'Terverifikasi', value: props.registrations.data.filter((r) => r.status === 'verified').length },
    { label: 'Pending', value: props.registrations.data.filter((r) => r.status === 'pending').length, tone: 'amber' },
    { label: 'Cadangan / Ditolak', value: props.registrations.data.filter((r) => ['reserve', 'rejected'].includes(r.status)).length, tone: 'red' },
]);
</script>

<template>
    <Head title="Pendaftar PPDB" />

    <PageHeaderActions>
        <a
            href="/admin/ppdb/registrations/export"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg border bg-background px-3 text-xs font-medium hover:bg-accent"
        >
            <Download class="h-3.5 w-3.5" /> Ekspor
        </a>
    </PageHeaderActions>

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <StatsRail :items="stats" />

        <form class="flex flex-col gap-2 bg-card px-4 py-3 sm:flex-row sm:items-center sm:px-6" @submit.prevent="filter">
            <div class="relative flex-1">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    v-model="search"
                    type="search"
                    placeholder="Cari nama, no daftar, NISN..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>

            <div class="flex items-center gap-2">
                <Select v-model="entryTrack" @update:model-value="filter">
                    <SelectTrigger class="h-9 min-w-36 rounded-lg bg-background text-xs">
                        <SelectValue placeholder="Semua Jalur" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Semua Jalur</SelectItem>
                        <SelectItem value="zonasi">Zonasi</SelectItem>
                        <SelectItem value="prestasi">Prestasi</SelectItem>
                        <SelectItem value="afirmasi">Afirmasi</SelectItem>
                        <SelectItem value="mutasi">Mutasi</SelectItem>
                    </SelectContent>
                </Select>

                <Select v-model="status" @update:model-value="filter">
                    <SelectTrigger class="h-9 min-w-36 rounded-lg bg-background text-xs">
                        <SelectValue placeholder="Semua Status" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Semua Status</SelectItem>
                        <SelectItem value="pending">Pending</SelectItem>
                        <SelectItem value="verified">Verified</SelectItem>
                        <SelectItem value="passed">Passed</SelectItem>
                        <SelectItem value="reserve">Reserve</SelectItem>
                        <SelectItem value="rejected">Rejected</SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </form>

        <AppTable :columns="columns" :items="registrations.data" empty-text="Belum ada pendaftar PPDB.">
            <template #cell-candidate="{ item }">
                <p class="text-[13px] font-medium">{{ item.full_name }}</p>
                <p class="font-mono text-[11px] text-muted-foreground">{{ item.nisn }} &middot; {{ item.previous_school_name }}</p>
            </template>
            <template #cell-status="{ item }">
                <span
                    class="rounded px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase"
                    :class="item.status === 'passed' ? 'bg-emerald-500/15 text-emerald-700' : 'bg-muted text-muted-foreground'"
                >
                    {{ item.status }}
                </span>
            </template>
            <template #cell-actions="{ item }">
                <Link :href="`/admin/ppdb/registrations/${item.id}`" class="inline-flex h-7 items-center gap-1 rounded-md border px-2 text-[11px] font-medium hover:bg-muted">
                    <Eye class="h-3 w-3" /> Periksa
                </Link>
            </template>
        </AppTable>
    </div>
</template>
