<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Bold,
    Code2,
    Eye,
    Heading2,
    Heading3,
    ImagePlus,
    Italic,
    List,
    ListOrdered,
    Minus,
    Quote,
    Save,
    Trash2,
    Type,
    Underline,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Berita & Prestasi', href: '/admin/posts' },
            { title: 'Form Konten', href: '#' },
        ],
    },
});

const props = defineProps<{
    post?: {
        id: number;
        title: string;
        category_id: number | null;
        type: string;
        status: string;
        excerpt: string | null;
        content: string;
        thumbnail: string | null;
    };
    categories: Array<{ id: number; name: string }>;
}>();

const isEdit = computed(() => Boolean(props.post));
const editorMode = ref<'visual' | 'html'>('visual');
const editorRef = ref<HTMLElement | null>(null);
const fileInputRef = ref<HTMLInputElement | null>(null);
const showUrlInput = ref(false);
const localPreviewUrl = ref<string | null>(null);

// Notion Bubble Toolbar (on text selection)
const bubbleVisible = ref(false);
const bubblePos = ref({ top: 0, left: 0 });

// Notion Slash Command Menu (on typing '/')
const slashVisible = ref(false);
const slashPos = ref({ top: 0, left: 0 });
const slashIdx = ref(0);

const slashItems = [
    { label: 'Paragraf', desc: 'Teks biasa', icon: Type, cmd: 'formatBlock', val: 'P' },
    { label: 'Heading 2', desc: 'Subjudul besar', icon: Heading2, cmd: 'formatBlock', val: 'H2' },
    { label: 'Heading 3', desc: 'Subjudul sedang', icon: Heading3, cmd: 'formatBlock', val: 'H3' },
    { label: 'Bullet List', desc: 'Daftar berpoin', icon: List, cmd: 'insertUnorderedList', val: undefined },
    { label: 'Numbered List', desc: 'Daftar bernomor', icon: ListOrdered, cmd: 'insertOrderedList', val: undefined },
    { label: 'Kutipan', desc: 'Blok kutipan editorial', icon: Quote, cmd: 'formatBlock', val: 'BLOCKQUOTE' },
    { label: 'Garis Pemisah', desc: 'Pembatas antar bagian', icon: Minus, cmd: 'insertHorizontalRule', val: undefined },
];

const form = useForm({
    _method: props.post ? 'put' : 'post',
    title: props.post?.title ?? '',
    category_id: props.post?.category_id ?? '',
    type: props.post?.type ?? 'news',
    status: props.post?.status ?? 'published',
    excerpt: props.post?.excerpt ?? '',
    content: props.post?.content ?? '<p></p>',
    thumbnail: props.post?.thumbnail ?? '',
    thumbnail_file: null as File | null,
});

const previewImage = computed(() => localPreviewUrl.value || form.thumbnail || null);

const wordCount = computed(() => {
    const plain = form.content.replace(/<[^>]+>/g, ' ').trim();
    return plain ? plain.split(/\s+/).length : 0;
});

onMounted(() => {
    document.execCommand('defaultParagraphSeparator', false, 'p');
    if (editorRef.value) {
        editorRef.value.innerHTML = form.content || '<p><br></p>';
    }
    document.addEventListener('selectionchange', handleSelectionChange);
});

onBeforeUnmount(() => {
    document.removeEventListener('selectionchange', handleSelectionChange);
    if (localPreviewUrl.value) {
        URL.revokeObjectURL(localPreviewUrl.value);
    }
});

const handleSelectionChange = () => {
    if (editorMode.value !== 'visual' || !editorRef.value) {
        bubbleVisible.value = false;
        return;
    }
    const sel = window.getSelection();
    if (!sel || sel.isCollapsed || !sel.toString().trim()) {
        bubbleVisible.value = false;
        return;
    }
    if (!editorRef.value.contains(sel.anchorNode)) {
        bubbleVisible.value = false;
        return;
    }
    const range = sel.getRangeAt(0);
    const rect = range.getBoundingClientRect();
    bubblePos.value = {
        top: Math.max(12, rect.top - 48),
        left: Math.max(16, Math.min(window.innerWidth - 260, rect.left + rect.width / 2 - 110)),
    };
    bubbleVisible.value = true;
};

const onEditorInput = () => {
    if (!editorRef.value) return;
    form.content = editorRef.value.innerHTML;
};

const onEditorKeydown = (e: KeyboardEvent) => {
    if (!slashVisible.value) return;
    if (e.key === 'Escape') {
        e.preventDefault();
        slashVisible.value = false;
    } else if (e.key === 'ArrowDown') {
        e.preventDefault();
        slashIdx.value = (slashIdx.value + 1) % slashItems.length;
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        slashIdx.value = (slashIdx.value - 1 + slashItems.length) % slashItems.length;
    } else if (e.key === 'Enter') {
        e.preventDefault();
        applySlashItem(slashItems[slashIdx.value]);
    } else if (e.key === ' ') {
        slashVisible.value = false;
    }
};

const onEditorKeyup = (e: KeyboardEvent) => {
    if (e.key === '/') {
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0) {
            const rect = sel.getRangeAt(0).getBoundingClientRect();
            slashPos.value = {
                top: Math.min(window.innerHeight - 280, rect.bottom + 8),
                left: Math.max(16, Math.min(window.innerWidth - 260, rect.left)),
            };
            slashIdx.value = 0;
            slashVisible.value = true;
        }
    } else if (slashVisible.value && e.key === 'Backspace') {
        const sel = window.getSelection();
        const text = sel?.anchorNode?.textContent ?? '';
        if (!text.includes('/')) {
            slashVisible.value = false;
        }
    }
};

const applySlashItem = (item: (typeof slashItems)[number]) => {
    slashVisible.value = false;
    const sel = window.getSelection();
    if (sel && sel.rangeCount > 0) {
        const range = sel.getRangeAt(0);
        const node = range.startContainer;
        if (node.nodeType === Node.TEXT_NODE && node.textContent) {
            const idx = node.textContent.lastIndexOf('/');
            if (idx !== -1) {
                node.textContent = node.textContent.slice(0, idx) + node.textContent.slice(idx + 1);
            }
        }
    }
    execFormat(item.cmd, item.val);
};

const switchMode = (mode: 'visual' | 'html') => {
    bubbleVisible.value = false;
    slashVisible.value = false;
    if (mode === 'html' && editorRef.value) {
        form.content = editorRef.value.innerHTML;
    }
    editorMode.value = mode;
    if (mode === 'visual') {
        requestAnimationFrame(() => {
            if (editorRef.value) editorRef.value.innerHTML = form.content || '<p><br></p>';
        });
    }
};

const execFormat = (command: string, value?: string) => {
    if (editorMode.value !== 'visual') return;
    editorRef.value?.focus();
    document.execCommand(command, false, value);
    onEditorInput();
};

const onFileChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0] ?? null;
    form.thumbnail_file = file;
    if (localPreviewUrl.value) {
        URL.revokeObjectURL(localPreviewUrl.value);
        localPreviewUrl.value = null;
    }
    if (file) {
        localPreviewUrl.value = URL.createObjectURL(file);
    }
};

const clearThumbnail = () => {
    form.thumbnail_file = null;
    form.thumbnail = '';
    if (localPreviewUrl.value) {
        URL.revokeObjectURL(localPreviewUrl.value);
        localPreviewUrl.value = null;
    }
};

const submit = () => {
    if (editorMode.value === 'visual' && editorRef.value) {
        form.content = editorRef.value.innerHTML;
    }
    const url = props.post ? `/admin/posts/${props.post.id}` : '/admin/posts';
    form.post(url, { forceFormData: true });
};
</script>

<template>
    <Head :title="isEdit ? 'Edit Konten' : 'Tulis Konten'" />

    <form class="flex w-full flex-1 flex-col divide-y divide-border" @submit.prevent="submit">
        <!-- Minimalist Notion Top Bar -->
        <div class="sticky top-0 z-20 flex flex-wrap items-center justify-between gap-4 bg-card/95 backdrop-blur px-4 py-3 sm:px-6">
            <div class="flex items-center gap-3 min-w-0">
                <Link
                    href="/admin/posts"
                    class="inline-flex h-8 items-center gap-1.5 rounded-md px-2 text-xs font-medium text-muted-foreground hover:bg-muted hover:text-foreground transition"
                >
                    <ArrowLeft class="h-3.5 w-3.5" /> Berita
                </Link>
                <span class="text-xs text-muted-foreground/50">/</span>
                <span class="truncate text-xs font-medium text-muted-foreground">
                    {{ form.title || (isEdit ? 'Edit Konten' : 'Halaman Baru') }}
                </span>
            </div>

            <div class="flex items-center gap-2.5">
                <span class="hidden sm:inline text-[11px] font-mono text-muted-foreground">
                    {{ wordCount }} kata
                </span>
                <div class="flex items-center rounded-md border bg-muted/40 p-0.5 text-xs">
                    <button
                        type="button"
                        @click="switchMode('visual')"
                        class="inline-flex items-center gap-1 rounded px-2 py-1 font-medium transition"
                        :class="editorMode === 'visual' ? 'bg-background text-foreground shadow-2xs' : 'text-muted-foreground hover:text-foreground'"
                    >
                        <Eye class="h-3 w-3" /> Visual
                    </button>
                    <button
                        type="button"
                        @click="switchMode('html')"
                        class="inline-flex items-center gap-1 rounded px-2 py-1 font-medium transition"
                        :class="editorMode === 'html' ? 'bg-background text-foreground shadow-2xs' : 'text-muted-foreground hover:text-foreground'"
                    >
                        <Code2 class="h-3 w-3" /> HTML
                    </button>
                </div>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-8 items-center gap-1.5 rounded-md bg-foreground px-3.5 text-xs font-semibold text-background transition hover:opacity-90 active:scale-[0.98] disabled:opacity-60"
                >
                    <Save class="h-3.5 w-3.5" />
                    {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                </button>
            </div>
        </div>

        <!-- 2-Column Workspace: Borderless Notion Canvas + Properties Sidebar -->
        <div class="grid flex-1 divide-y divide-border lg:grid-cols-12 lg:divide-x lg:divide-y-0">
            <!-- Left: Pure Distraction-Free Notion Document Canvas (8 cols) -->
            <div class="lg:col-span-8 min-w-0 bg-background px-6 py-8 sm:px-12 lg:px-16 lg:py-12">
                <div class="mx-auto max-w-2xl space-y-4">
                    <!-- Borderless Document Title -->
                    <input
                        v-model="form.title"
                        type="text"
                        required
                        placeholder="Judul Konten..."
                        class="w-full border-0 bg-transparent p-0 text-2xl sm:text-4xl font-extrabold tracking-tight text-foreground placeholder:text-muted-foreground/40 focus:outline-none"
                    />
                    <p v-if="form.errors.title" class="text-xs text-destructive">{{ form.errors.title }}</p>

                    <!-- Borderless Excerpt / Lead-in -->
                    <textarea
                        v-model="form.excerpt"
                        rows="2"
                        placeholder="Tambahkan ringkasan singkat (opsional)..."
                        class="w-full resize-none border-0 bg-transparent p-0 text-sm sm:text-base text-muted-foreground placeholder:text-muted-foreground/40 focus:outline-none"
                    />

                    <div class="border-t border-border/70 pt-5">
                        <!-- Helper Hint -->
                        <p v-if="editorMode === 'visual'" class="mb-3 text-[11px] text-muted-foreground/70">
                            Ketik <kbd class="rounded border bg-muted px-1 font-mono text-[10px]">/</kbd> untuk menyisipkan blok, atau blok teks untuk memformat.
                        </p>

                        <!-- Visual Notion Canvas -->
                        <div
                            v-show="editorMode === 'visual'"
                            ref="editorRef"
                            contenteditable="true"
                            data-placeholder="Mulai menulis cerita atau pengumuman sekolah di sini..."
                            class="notion-canvas min-h-[420px] w-full border-0 bg-transparent text-[15px] leading-[1.75] text-foreground focus:outline-none"
                            @input="onEditorInput"
                            @keydown="onEditorKeydown"
                            @keyup="onEditorKeyup"
                        />

                        <!-- Raw HTML Mode -->
                        <textarea
                            v-show="editorMode === 'html'"
                            v-model="form.content"
                            rows="18"
                            required
                            class="w-full rounded-lg border bg-muted/20 p-4 font-mono text-xs leading-relaxed focus:outline-none"
                        />
                        <p v-if="form.errors.content" class="mt-2 text-xs text-destructive">{{ form.errors.content }}</p>
                    </div>
                </div>
            </div>

            <!-- Right: Sticky Thumbnail + Notion-Style Properties Sidebar (4 cols) -->
            <div class="divide-y divide-border bg-muted/20 lg:col-span-4 min-w-0 lg:sticky lg:top-[57px] lg:self-start lg:max-h-[calc(100vh-57px)] lg:overflow-y-auto">
                <div class="space-y-3 p-4 sm:p-6">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Cover / Thumbnail</h2>

                    <input ref="fileInputRef" type="file" accept="image/*" class="hidden" @change="onFileChange" />

                    <div class="group relative overflow-hidden rounded-xl border bg-background aspect-[16/9] flex items-center justify-center">
                        <img v-if="previewImage" :src="previewImage" alt="Preview Thumbnail" class="h-full w-full object-cover" />
                        <div v-else class="flex flex-col items-center gap-1.5 text-muted-foreground">
                            <ImagePlus class="h-6 w-6" />
                            <span class="text-xs">Belum ada cover</span>
                        </div>

                        <!-- Notion-Style Hover Action Overlay -->
                        <div
                            class="absolute inset-0 flex flex-wrap items-center justify-center gap-1.5 bg-zinc-950/60 p-3 backdrop-blur-[1px] transition-opacity duration-150"
                            :class="previewImage ? 'opacity-0 group-hover:opacity-100 focus-within:opacity-100' : 'opacity-100 bg-transparent backdrop-blur-none items-end pb-3'"
                        >
                            <button
                                type="button"
                                class="inline-flex h-7 items-center gap-1 rounded-md bg-white/95 px-2.5 text-[11px] font-semibold text-zinc-900 shadow-sm hover:bg-white transition"
                                @click="fileInputRef?.click()"
                            >
                                <ImagePlus class="h-3 w-3" /> {{ previewImage ? 'Ganti' : 'Unggah' }}
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-7 items-center gap-1 rounded-md bg-white/95 px-2.5 text-[11px] font-semibold text-zinc-900 shadow-sm hover:bg-white transition"
                                @click="showUrlInput = !showUrlInput"
                            >
                                URL
                            </button>
                            <button
                                v-if="previewImage"
                                type="button"
                                class="inline-flex h-7 items-center gap-1 rounded-md bg-red-600/95 px-2.5 text-[11px] font-semibold text-white shadow-sm hover:bg-red-600 transition"
                                @click="clearThumbnail"
                            >
                                <Trash2 class="h-3 w-3" /> Hapus
                            </button>
                        </div>
                    </div>

                    <!-- Inline URL Input (Shown On-Demand) -->
                    <div v-if="showUrlInput" class="flex items-center gap-1.5">
                        <input
                            v-model="form.thumbnail"
                            type="text"
                            placeholder="/images/demo/... atau https://..."
                            class="h-8 flex-1 rounded-md border bg-background px-2.5 font-mono text-xs focus:outline-none"
                        />
                        <button
                            type="button"
                            class="h-8 rounded-md border bg-background px-2.5 text-xs font-medium hover:bg-muted"
                            @click="showUrlInput = false"
                        >
                            OK
                        </button>
                    </div>
                </div>

                <div class="space-y-4 p-4 sm:p-6">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Properti Halaman</h2>
                    <div class="space-y-3.5 text-xs">
                        <!-- Jenis (Notion Segmented Pills) -->
                        <div class="space-y-1.5">
                            <span class="block text-muted-foreground font-medium">Jenis Konten</span>
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="opt in [
                                        { value: 'news', label: 'Berita' },
                                        { value: 'announcement', label: 'Pengumuman' },
                                        { value: 'achievement', label: 'Prestasi' },
                                    ]"
                                    :key="opt.value"
                                    type="button"
                                    @click="form.type = opt.value"
                                    class="rounded-md px-2.5 py-1 font-medium transition"
                                    :class="form.type === opt.value ? 'bg-foreground text-background shadow-2xs' : 'bg-background border text-muted-foreground hover:text-foreground'"
                                >
                                    {{ opt.label }}
                                </button>
                            </div>
                        </div>

                        <!-- Status (Notion Color-Dot Pills) -->
                        <div class="space-y-1.5">
                            <span class="block text-muted-foreground font-medium">Status</span>
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="st in [
                                        { value: 'published', label: 'Published', dot: 'bg-emerald-500', active: 'bg-emerald-50 text-emerald-800 border-emerald-200' },
                                        { value: 'draft', label: 'Draft', dot: 'bg-amber-500', active: 'bg-amber-50 text-amber-800 border-amber-200' },
                                        { value: 'archived', label: 'Archived', dot: 'bg-slate-400', active: 'bg-slate-100 text-slate-700 border-slate-300' },
                                    ]"
                                    :key="st.value"
                                    type="button"
                                    @click="form.status = st.value"
                                    class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 font-medium transition"
                                    :class="form.status === st.value ? st.active : 'bg-background text-muted-foreground hover:text-foreground'"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full" :class="st.dot" />
                                    <span>{{ st.label }}</span>
                                </button>
                            </div>
                        </div>

                        <!-- Kategori (Notion Tag Pills) -->
                        <div class="space-y-1.5">
                            <span class="block text-muted-foreground font-medium">Kategori</span>
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="cat in categories"
                                    :key="cat.id"
                                    type="button"
                                    @click="form.category_id = form.category_id === cat.id ? '' : cat.id"
                                    class="rounded-md border px-2.5 py-1 font-medium transition"
                                    :class="form.category_id === cat.id ? 'bg-blue-50 text-blue-800 border-blue-200' : 'bg-background text-muted-foreground hover:text-foreground'"
                                >
                                    {{ cat.name }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Floating Bubble Toolbar (Appears on Text Selection) -->
        <div
            v-if="bubbleVisible"
            :style="{ top: `${bubblePos.top}px`, left: `${bubblePos.left}px` }"
            class="fixed z-50 flex items-center gap-0.5 rounded-lg bg-zinc-900 px-1.5 py-1 text-white shadow-xl border border-zinc-700"
            @mousedown.prevent
        >
            <button type="button" class="rounded p-1.5 hover:bg-zinc-700" title="Tebal" @click="execFormat('bold')">
                <Bold class="h-3.5 w-3.5" />
            </button>
            <button type="button" class="rounded p-1.5 hover:bg-zinc-700" title="Miring" @click="execFormat('italic')">
                <Italic class="h-3.5 w-3.5" />
            </button>
            <button type="button" class="rounded p-1.5 hover:bg-zinc-700" title="Garis Bawah" @click="execFormat('underline')">
                <Underline class="h-3.5 w-3.5" />
            </button>
            <div class="mx-1 h-4 w-px bg-zinc-700" />
            <button type="button" class="rounded p-1.5 hover:bg-zinc-700" title="Heading 2" @click="execFormat('formatBlock', 'H2')">
                <Heading2 class="h-3.5 w-3.5" />
            </button>
            <button type="button" class="rounded p-1.5 hover:bg-zinc-700" title="Kutipan" @click="execFormat('formatBlock', 'BLOCKQUOTE')">
                <Quote class="h-3.5 w-3.5" />
            </button>
        </div>

        <!-- Slash Command Menu (Appears on Typing '/') -->
        <div
            v-if="slashVisible"
            :style="{ top: `${slashPos.top}px`, left: `${slashPos.left}px` }"
            class="fixed z-50 w-60 rounded-xl border bg-popover p-1.5 text-popover-foreground shadow-xl"
            @mousedown.prevent
        >
            <p class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">Blok Konten</p>
            <button
                v-for="(item, idx) in slashItems"
                :key="item.label"
                type="button"
                @click="applySlashItem(item)"
                class="flex w-full items-center gap-2.5 rounded-lg px-2 py-1.5 text-left text-xs transition"
                :class="slashIdx === idx ? 'bg-muted font-semibold' : 'hover:bg-muted/60'"
            >
                <div class="flex h-7 w-7 items-center justify-center rounded border bg-background shrink-0">
                    <component :is="item.icon" class="h-3.5 w-3.5" />
                </div>
                <div class="min-w-0">
                    <p class="truncate text-foreground">{{ item.label }}</p>
                    <p class="truncate text-[10px] text-muted-foreground">{{ item.desc }}</p>
                </div>
            </button>
        </div>
    </form>
</template>

<style scoped>
.notion-canvas:empty::before {
    content: attr(data-placeholder);
    color: hsl(var(--muted-foreground) / 0.45);
    pointer-events: none;
}
.notion-canvas :deep(> p),
.notion-canvas :deep(> h2),
.notion-canvas :deep(> h3),
.notion-canvas :deep(> ul),
.notion-canvas :deep(> ol),
.notion-canvas :deep(> blockquote) {
    position: relative;
    border-radius: 0.375rem;
    padding: 0.2rem 0.5rem;
    margin-left: -0.5rem;
    margin-right: -0.5rem;
    transition: background-color 0.12s ease;
}
.notion-canvas :deep(> p:hover),
.notion-canvas :deep(> h2:hover),
.notion-canvas :deep(> h3:hover),
.notion-canvas :deep(> ul:hover),
.notion-canvas :deep(> ol:hover),
.notion-canvas :deep(> blockquote:hover) {
    background-color: hsl(var(--muted) / 0.35);
}
.notion-canvas :deep(> p:hover::before),
.notion-canvas :deep(> h2:hover::before),
.notion-canvas :deep(> h3:hover::before),
.notion-canvas :deep(> blockquote:hover::before) {
    content: '⋮⋮';
    position: absolute;
    left: -1.15rem;
    top: 0.25rem;
    font-size: 0.75rem;
    letter-spacing: -1px;
    color: hsl(var(--muted-foreground) / 0.45);
    user-select: none;
}
.notion-canvas :deep(p) {
    margin-bottom: 0.55rem;
}
.notion-canvas :deep(h2) {
    font-size: 1.5rem;
    font-weight: 800;
    letter-spacing: -0.02em;
    margin: 1.4rem 0 0.6rem;
}
.notion-canvas :deep(h3) {
    font-size: 1.2rem;
    font-weight: 700;
    margin: 1.1rem 0 0.45rem;
}
.notion-canvas :deep(ul) {
    list-style-type: disc;
    padding-left: 1.4rem;
    margin-bottom: 0.85rem;
}
.notion-canvas :deep(ol) {
    list-style-type: decimal;
    padding-left: 1.4rem;
    margin-bottom: 0.85rem;
}
.notion-canvas :deep(blockquote) {
    border-left: 3px solid currentColor;
    padding-left: 1rem;
    font-style: italic;
    opacity: 0.85;
    margin: 1rem 0;
}
.notion-canvas :deep(hr) {
    border: 0;
    border-top: 1px solid hsl(var(--border));
    margin: 1.25rem 0;
}
</style>
