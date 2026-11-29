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
            { title: 'Banner Slider', href: '/admin/banners' },
        ],
    },
});

const props = defineProps<{
    banners: Array<{
        id: number;
        title: string;
        subtitle: string | null;
        image_path: string;
        button_text: string | null;
        button_link: string | null;
        order_index: number;
        is_active: boolean;
    }>;
}>();

const showModal = ref(false);
const searchQuery = ref('');

const filteredBanners = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.banners;
    return props.banners.filter(
        (b) => b.title.toLowerCase().includes(q) || (b.subtitle ?? '').toLowerCase().includes(q),
    );
});

const form = useForm({
    title: '',
    subtitle: '',
    image_path: '',
    image_file: null as File | null,
    button_text: '',
    button_link: '',
    order_index: 1,
    is_active: true,
});

const submit = () => {
    form.post('/admin/banners', {
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            showModal.value = false;
        },
    });
};

const columns: TableColumn[] = [
    { key: 'preview', label: 'Preview', headerClass: 'sm:pl-4', cellClass: 'sm:pl-4' },
    { key: 'title', label: 'Judul & Subjudul' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const stats = computed<StatItem[]>(() => [
    { label: 'Total Banner', value: props.banners.length },
    { label: 'Aktif', value: props.banners.filter((b) => b.is_active).length, tone: 'emerald' },
    { label: 'Nonaktif', value: props.banners.filter((b) => !b.is_active).length },
]);
</script>

<template>
    <Head title="Banner Slider" />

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
                    placeholder="Cari judul atau subjudul banner..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>
        </div>

        <AppTable :columns="columns" :items="filteredBanners" empty-text="Belum ada banner.">
            <template #cell-preview="{ item }">
                <img :src="item.image_path" :alt="item.title" class="h-10 w-16 rounded border object-cover" />
            </template>
            <template #cell-title="{ item }">
                <p class="text-[13px] font-medium">{{ item.title }}</p>
                <p class="line-clamp-1 text-[11px] text-muted-foreground">{{ item.subtitle }}</p>
            </template>
            <template #cell-status="{ item }">
                <button
                    type="button"
                    class="rounded px-2 py-0.5 font-mono text-[10px] font-semibold uppercase"
                    :class="item.is_active ? 'bg-emerald-500/15 text-emerald-700' : 'bg-muted text-muted-foreground'"
                    @click="router.patch(`/admin/banners/${item.id}/toggle`)"
                >
                    {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                </button>
            </template>
            <template #cell-actions="{ item }">
                <button type="button" class="inline-flex h-7 w-7 items-center justify-center rounded-md text-destructive hover:bg-destructive/10" @click="router.delete(`/admin/banners/${item.id}`)">
                    <Trash2 class="h-3.5 w-3.5" />
                </button>
            </template>
        </AppTable>
    </div>

    <!-- Modal / Bottom Sheet: Tambah Banner -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-0 sm:p-4">
        <div class="w-full bg-card shadow-xl max-sm:fixed max-sm:bottom-0 max-sm:rounded-t-2xl sm:max-w-lg sm:rounded-xl sm:border">
            <div class="flex items-center justify-between border-b px-5 py-4">
                <h2 class="text-sm font-bold">Tambah Banner</h2>
                <button type="button" class="rounded-md p-1 hover:bg-muted" @click="showModal = false">
                    <X class="h-4 w-4" />
                </button>
            </div>
            <form class="grid gap-3 p-5 sm:grid-cols-2" @submit.prevent="submit">
                <input v-model="form.title" type="text" placeholder="Judul Banner" required class="h-9 rounded-lg border bg-background px-3 text-sm sm:col-span-2" />
                <input v-model="form.subtitle" type="text" placeholder="Subjudul" class="h-9 rounded-lg border bg-background px-3 text-sm sm:col-span-2" />
                <div>
                    <label class="mb-1 block text-xs font-medium">Upload Gambar</label>
                    <input type="file" accept="image/*" class="w-full text-xs" @change="(e) => (form.image_file = (e.target as HTMLInputElement).files?.[0] ?? null)" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Atau URL Gambar</label>
                    <input v-model="form.image_path" type="text" placeholder="https://..." class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                </div>
                <input v-model="form.button_text" type="text" placeholder="Teks Tombol" class="h-9 rounded-lg border bg-background px-3 text-sm" />
                <input v-model="form.button_link" type="text" placeholder="Link (/ppdb)" class="h-9 rounded-lg border bg-background px-3 text-sm" />
                <div class="flex justify-end gap-2 pt-2 sm:col-span-2">
                    <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showModal = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</template>
