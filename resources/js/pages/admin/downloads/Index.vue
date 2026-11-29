<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus, Search, Trash2, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppTable, { type TableColumn } from '@/components/AppTable.vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Unduhan Publik', href: '/admin/downloads' },
        ],
    },
});

const props = defineProps<{
    downloads: Array<{ id: number; title: string; file_size: string | null; file_path: string }>;
}>();

const showModal = ref(false);
const searchQuery = ref('');

const filteredDownloads = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.downloads;
    return props.downloads.filter((d) => d.title.toLowerCase().includes(q));
});

const form = useForm({
    title: '',
    description: '',
    file: null as File | null,
});

const submit = () => {
    form.post('/admin/downloads', {
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            showModal.value = false;
        },
    });
};

const columns: TableColumn[] = [
    { key: 'title', label: 'Nama Dokumen', headerClass: 'sm:pl-4', cellClass: 'text-[13px] font-medium sm:pl-4' },
    { key: 'file_size', label: 'Ukuran', cellClass: 'font-mono text-[11px] text-muted-foreground' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const stats = computed<StatItem[]>(() => [
    { label: 'Total Dokumen Publik', value: props.downloads.length },
    { label: 'Status Akses', value: 'Publik', tone: 'emerald' },
]);
</script>

<template>
    <Head title="Unduhan Publik" />

    <PageHeaderActions>
        <button
            type="button"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3 text-xs font-medium text-background hover:opacity-90"
            @click="showModal = true"
        >
            <Plus class="h-3.5 w-3.5" /> Unggah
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
                    placeholder="Cari nama dokumen..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>
        </div>

        <AppTable :columns="columns" :items="filteredDownloads" empty-text="Belum ada dokumen unduhan.">
            <template #cell-file_size="{ item }">{{ item.file_size || '-' }}</template>
            <template #cell-actions="{ item }">
                <button type="button" class="inline-flex h-7 w-7 items-center justify-center rounded-md text-destructive hover:bg-destructive/10" @click="router.delete(`/admin/downloads/${item.id}`)">
                    <Trash2 class="h-3.5 w-3.5" />
                </button>
            </template>
        </AppTable>
    </div>

    <!-- Modal / Bottom Sheet: Unggah Dokumen -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-0 sm:p-4">
        <div class="w-full bg-card shadow-xl max-sm:fixed max-sm:bottom-0 max-sm:rounded-t-2xl sm:max-w-lg sm:rounded-xl sm:border">
            <div class="flex items-center justify-between border-b px-5 py-4">
                <h2 class="text-sm font-bold">Unggah Dokumen</h2>
                <button type="button" class="rounded-md p-1 hover:bg-muted" @click="showModal = false">
                    <X class="h-4 w-4" />
                </button>
            </div>
            <form class="space-y-4 p-5" @submit.prevent="submit">
                <input v-model="form.title" type="text" placeholder="Judul Dokumen" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                <input v-model="form.description" type="text" placeholder="Keterangan (opsional)" class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                <div>
                    <label class="mb-1 block text-xs font-medium">File (PDF/Doc/Image, max 10MB)</label>
                    <input type="file" required class="w-full text-xs" @change="(e) => (form.file = (e.target as HTMLInputElement).files?.[0] ?? null)" />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showModal = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</template>
