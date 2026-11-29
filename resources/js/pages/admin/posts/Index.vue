<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppModal from '@/components/AppModal.vue';
import AppTable, { type TableColumn } from '@/components/AppTable.vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Berita & Prestasi', href: '/admin/posts' },
        ],
    },
});

interface PostRow {
    id: number;
    title: string;
    slug: string;
    type: string;
    status: string;
    views_count: number;
    created_at: string;
    category?: { name: string } | null;
    author?: { name: string } | null;
}

const props = defineProps<{
    posts: { data: PostRow[]; links: Array<{ url: string | null; label: string; active: boolean }> };
    filters: { search?: string; type?: string };
}>();

const search = ref(props.filters.search ?? '');
const type = ref(props.filters.type || 'all');

const filter = () => {
    router.get(
        '/admin/posts',
        { search: search.value || undefined, type: type.value === 'all' ? undefined : type.value },
        { preserveState: true, replace: true },
    );
};

const deleteTargetId = ref<number | null>(null);

const destroyPost = (id: number) => {
    deleteTargetId.value = id;
};

const confirmDestroyPost = () => {
    if (!deleteTargetId.value) return;
    router.delete(`/admin/posts/${deleteTargetId.value}`, {
        onSuccess: () => {
            deleteTargetId.value = null;
        },
    });
};

const columns: TableColumn[] = [
    { key: 'title', label: 'Judul', headerClass: 'sm:pl-4', cellClass: 'max-w-xs truncate text-[13px] font-medium sm:pl-4' },
    { key: 'type', label: 'Jenis', cellClass: 'uppercase text-muted-foreground' },
    { key: 'category', label: 'Kategori' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const stats = computed<StatItem[]>(() => [
    { label: 'Total Konten', value: props.posts.data.length },
    { label: 'Published', value: props.posts.data.filter((p) => p.status === 'published').length, tone: 'emerald' },
    { label: 'Berita', value: props.posts.data.filter((p) => p.type === 'news').length },
    { label: 'Pengumuman', value: props.posts.data.filter((p) => p.type === 'announcement').length, tone: 'amber' },
    { label: 'Prestasi', value: props.posts.data.filter((p) => p.type === 'achievement').length, tone: 'emerald' },
]);
</script>

<template>
    <Head title="Berita & Prestasi" />

    <PageHeaderActions>
        <Link
            href="/admin/posts/create"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-primary px-3 text-xs font-medium text-primary-foreground transition hover:bg-primary/90 active:scale-[0.98]"
        >
            <Plus class="h-3.5 w-3.5" /> Tambah
        </Link>
    </PageHeaderActions>

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <StatsRail :items="stats" />

        <form class="flex flex-col gap-2 bg-card px-4 py-3 sm:flex-row sm:items-center sm:px-6" @submit.prevent="filter">
            <div class="relative flex-1">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    v-model="search"
                    type="search"
                    placeholder="Cari judul..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>
            <Select v-model="type" @update:model-value="filter">
                <SelectTrigger class="h-9 min-w-40 rounded-lg bg-background text-xs">
                    <SelectValue placeholder="Semua Jenis" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Semua Jenis</SelectItem>
                    <SelectItem value="news">Berita</SelectItem>
                    <SelectItem value="announcement">Pengumuman</SelectItem>
                    <SelectItem value="achievement">Prestasi</SelectItem>
                </SelectContent>
            </Select>
        </form>

        <!-- Hairline Table -->
        <AppTable :columns="columns" :items="posts.data" empty-text="Belum ada konten.">
            <template #cell-category="{ item }">{{ item.category?.name || '-' }}</template>
            <template #cell-status="{ item }">
                <span
                    class="rounded px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase"
                    :class="item.status === 'published' ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400' : 'bg-muted text-muted-foreground'"
                >
                    {{ item.status }}
                </span>
            </template>
            <template #cell-actions="{ item }">
                <div class="inline-flex items-center gap-0.5">
                    <Link :href="`/admin/posts/${item.id}/edit`" class="inline-flex h-7 w-7 items-center justify-center rounded-md hover:bg-muted" title="Edit">
                        <Pencil class="h-3.5 w-3.5" />
                    </Link>
                    <button type="button" class="inline-flex h-7 w-7 items-center justify-center rounded-md text-destructive hover:bg-destructive/10" title="Hapus" @click="destroyPost(item.id)">
                        <Trash2 class="h-3.5 w-3.5" />
                    </button>
                </div>
            </template>
        </AppTable>
    </div>

    <AppModal :open="deleteTargetId !== null" title="Hapus Konten" @close="deleteTargetId = null">
        <div class="space-y-4 text-sm">
            <p class="text-muted-foreground">Yakin ingin menghapus konten ini? Tindakan ini tidak dapat dibatalkan.</p>
            <div class="flex justify-end gap-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="deleteTargetId = null">Batal</button>
                <button type="button" class="h-9 rounded-lg bg-destructive px-4 text-xs font-medium text-white" @click="confirmDestroyPost">Hapus</button>
            </div>
        </div>
    </AppModal>
</template>
