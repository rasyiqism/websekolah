<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ImagePlus, Images, Plus, Search, Trash2, Video, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Galeri Sekolah', href: '/admin/galleries' },
        ],
    },
});

const props = defineProps<{
    galleries: Array<{
        id: number;
        title: string;
        cover_image: string | null;
        description: string | null;
        items: Array<{ id: number; type: string; file_path: string | null; video_url: string | null; caption: string | null }>;
    }>;
}>();

const showModal = ref(false);
const selectedAlbumId = ref<number | null>(props.galleries[0]?.id ?? null);
const videoUrl = ref('');
const showVideoInput = ref(false);
const photoInputRef = ref<HTMLInputElement | null>(null);

watch(
    () => props.galleries,
    (list) => {
        if (!list.some((g) => g.id === selectedAlbumId.value)) {
            selectedAlbumId.value = list[0]?.id ?? null;
        }
    },
);

const activeAlbum = computed(() => props.galleries.find((g) => g.id === selectedAlbumId.value) ?? null);
const searchQuery = ref('');

const filteredGalleries = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.galleries;
    return props.galleries.filter(
        (g) => g.title.toLowerCase().includes(q) || (g.description ?? '').toLowerCase().includes(q),
    );
});

const form = useForm({
    title: '',
    description: '',
    cover_image: '',
    cover_file: null as File | null,
});

const submit = () => {
    form.post('/admin/galleries', {
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            showModal.value = false;
        },
    });
};

const uploadPhoto = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file || !activeAlbum.value) return;
    router.post(
        `/admin/galleries/${activeAlbum.value.id}/items`,
        { type: 'photo', photo_file: file },
        {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => {
                if (photoInputRef.value) photoInputRef.value.value = '';
            },
        },
    );
};

const addVideo = () => {
    if (!videoUrl.value.trim() || !activeAlbum.value) return;
    router.post(
        `/admin/galleries/${activeAlbum.value.id}/items`,
        { type: 'video', video_url: videoUrl.value.trim() },
        {
            preserveScroll: true,
            onSuccess: () => {
                videoUrl.value = '';
                showVideoInput.value = false;
            },
        },
    );
};

const youtubeThumb = (url: string | null) => {
    const m = url?.match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{6,})/);
    return m ? `https://img.youtube.com/vi/${m[1]}/hqdefault.jpg` : null;
};
</script>

<template>
    <Head title="Galeri Sekolah" />

    <PageHeaderActions>
        <button
            type="button"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3 text-xs font-semibold text-background transition hover:opacity-90 active:scale-[0.98]"
            @click="showModal = true"
        >
            <Plus class="h-3.5 w-3.5" /> Buat Album
        </button>
    </PageHeaderActions>

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <div class="flex items-center bg-card px-4 py-3 sm:px-6">
            <div class="relative flex-1">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Cari album galeri..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>
        </div>

        <!-- 2-Column Asymmetric Hairline Workspace -->
        <div class="grid flex-1 divide-y divide-border lg:grid-cols-12 lg:divide-x lg:divide-y-0">
            <!-- Left: Album List (5 cols) -->
            <div class="lg:col-span-5 divide-y divide-border bg-card min-w-0">
                <div v-if="filteredGalleries.length === 0" class="p-8 text-center text-sm text-muted-foreground">
                    Belum ada album galeri.
                </div>

                <div
                    v-for="album in filteredGalleries"
                    :key="album.id"
                    role="button"
                    tabindex="0"
                    @click="selectedAlbumId = album.id"
                    @keydown.enter="selectedAlbumId = album.id"
                    class="flex items-center justify-between gap-3 p-4 transition cursor-pointer"
                    :class="selectedAlbumId === album.id ? 'bg-muted/60' : 'hover:bg-muted/30'"
                >
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="h-12 w-16 shrink-0 overflow-hidden rounded-lg border bg-muted flex items-center justify-center">
                            <img v-if="album.cover_image" :src="album.cover_image" :alt="album.title" class="h-full w-full object-cover" />
                            <Images v-else class="h-5 w-5 text-muted-foreground" />
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-foreground">{{ album.title }}</p>
                            <p class="text-xs text-muted-foreground font-mono">{{ album.items.length }} item</p>
                        </div>
                    </div>

                    <button
                        type="button"
                        aria-label="Hapus album"
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-muted-foreground hover:bg-destructive/10 hover:text-destructive transition"
                        @click.stop="router.delete(`/admin/galleries/${album.id}`)"
                    >
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>
            </div>

            <!-- Right: Active Album Media Grid (7 cols) -->
            <div class="lg:col-span-7 bg-muted/20 p-4 sm:p-6 min-w-0">
                <div v-if="activeAlbum" class="space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-border pb-4">
                        <div class="min-w-0">
                            <h2 class="text-base sm:text-lg font-bold tracking-tight truncate">{{ activeAlbum.title }}</h2>
                            <p v-if="activeAlbum.description" class="mt-0.5 text-xs text-muted-foreground">
                                {{ activeAlbum.description }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <input ref="photoInputRef" type="file" accept="image/*" class="hidden" @change="uploadPhoto" />
                            <button
                                type="button"
                                class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3 text-xs font-semibold text-background hover:opacity-90 transition"
                                @click="photoInputRef?.click()"
                            >
                                <ImagePlus class="h-3.5 w-3.5" /> Unggah Foto
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-8 items-center gap-1.5 rounded-lg border bg-background px-3 text-xs font-medium hover:bg-muted transition"
                                @click="showVideoInput = !showVideoInput"
                            >
                                <Video class="h-3.5 w-3.5" /> Video YouTube
                            </button>
                        </div>
                    </div>

                    <!-- Inline Video URL Input -->
                    <form v-if="showVideoInput" class="flex gap-2 rounded-xl border bg-card p-3" @submit.prevent="addVideo">
                        <input
                            v-model="videoUrl"
                            type="url"
                            required
                            placeholder="Tempel URL YouTube (https://youtube.com/watch?v=...)..."
                            class="h-8 flex-1 rounded-md border bg-background px-3 text-xs focus:outline-none"
                        />
                        <button type="submit" class="h-8 rounded-md bg-foreground px-3 text-xs font-semibold text-background">
                            Tambah
                        </button>
                    </form>

                    <!-- Visual Media Grid -->
                    <div v-if="activeAlbum.items.length > 0" class="grid grid-cols-2 sm:grid-cols-3 gap-3.5">
                        <div
                            v-for="item in activeAlbum.items"
                            :key="item.id"
                            class="group relative aspect-[4/3] overflow-hidden rounded-xl border bg-card"
                        >
                            <img
                                v-if="item.type === 'photo' && item.file_path"
                                :src="item.file_path"
                                :alt="item.caption || activeAlbum.title"
                                class="h-full w-full object-cover"
                            />
                            <img
                                v-else-if="item.type === 'video' && youtubeThumb(item.video_url)"
                                :src="youtubeThumb(item.video_url)!"
                                alt="YouTube Video"
                                class="h-full w-full object-cover"
                            />
                            <div v-else class="flex h-full w-full items-center justify-center bg-muted text-xs text-muted-foreground">
                                {{ item.type === 'video' ? 'Video' : 'Foto' }}
                            </div>

                            <span
                                v-if="item.type === 'video'"
                                class="absolute left-2 top-2 inline-flex items-center gap-1 rounded bg-black/75 px-1.5 py-0.5 text-[10px] font-semibold text-white"
                            >
                                <Video class="h-3 w-3" /> Video
                            </span>

                            <button
                                type="button"
                                aria-label="Hapus item"
                                class="absolute right-2 top-2 inline-flex h-7 w-7 items-center justify-center rounded-md bg-red-600/90 text-white opacity-0 shadow transition group-hover:opacity-100 focus:opacity-100"
                                @click="router.delete(`/admin/galleries/items/${item.id}`, { preserveScroll: true })"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>

                    <div v-else class="flex flex-col items-center justify-center rounded-xl border border-dashed bg-card p-10 text-center">
                        <Images class="h-8 w-8 text-muted-foreground/50 mb-2" />
                        <p class="text-sm font-medium text-muted-foreground">Album ini masih kosong</p>
                        <p class="mt-0.5 text-xs text-muted-foreground/80">Klik Unggah Foto atau Video YouTube di atas.</p>
                    </div>
                </div>

                <div v-else class="flex h-full min-h-[260px] items-center justify-center text-sm text-muted-foreground">
                    Pilih salah satu album di sebelah kiri untuk mengelola foto &amp; video.
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Buat Album (Mobile Bottom Sheet / Desktop Modal) -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-0 sm:p-4" @click.self="showModal = false">
        <div class="w-full bg-card shadow-xl max-sm:fixed max-sm:bottom-0 max-sm:rounded-t-2xl sm:max-w-lg sm:rounded-xl sm:border">
            <div class="flex items-center justify-between border-b px-5 py-4">
                <h2 class="text-sm font-bold">Buat Album Galeri</h2>
                <button type="button" class="rounded-md p-1 hover:bg-muted" @click="showModal = false">
                    <X class="h-4 w-4" />
                </button>
            </div>
            <form class="space-y-4 p-5" @submit.prevent="submit">
                <div>
                    <label class="mb-1 block text-xs font-medium">Judul Album</label>
                    <input v-model="form.title" type="text" placeholder="Contoh: Kegiatan MPLS 2026" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Cover Album</label>
                    <input type="file" accept="image/*" class="w-full rounded-lg border bg-background px-2.5 py-1.5 text-xs" @change="(e) => (form.cover_file = (e.target as HTMLInputElement).files?.[0] ?? null)" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Deskripsi Singkat</label>
                    <textarea v-model="form.description" rows="2" placeholder="Deskripsi singkat..." class="w-full rounded-lg border bg-background px-3 py-2 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium hover:bg-muted" @click="showModal = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-semibold text-background hover:opacity-90">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
