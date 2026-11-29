<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Inbox, Mail, Phone, Search, Send, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AppModal from '@/components/AppModal.vue';
import Pagination, { type PaginationLink } from '@/components/Pagination.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Pesan Masuk', href: '/admin/feedback' },
        ],
    },
});

interface FeedbackItem {
    id: number;
    ticket_number: string;
    name: string;
    email: string;
    phone: string | null;
    subject: string;
    message: string;
    type: 'guestbook' | 'contact' | 'complaint' | 'suggestion';
    status: 'unread' | 'read' | 'responded' | 'closed';
    admin_response: string | null;
    created_at: string;
}

const props = defineProps<{
    messages: {
        data: FeedbackItem[];
        links?: PaginationLink[];
    };
    filters: {
        search: string;
        status: string;
        type: string;
    };
    summary: {
        total: number;
        unread: number;
        read: number;
        responded: number;
        closed: number;
    };
}>();

const searchInput = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status || 'all');
const typeFilter = ref(props.filters.type || 'all');

const applyFilters = () => {
    router.get(
        '/admin/feedback',
        {
            search: searchInput.value || undefined,
            status: statusFilter.value === 'all' ? undefined : statusFilter.value,
            type: typeFilter.value === 'all' ? undefined : typeFilter.value,
        },
        { preserveState: true, replace: true },
    );
};

const stats = computed<StatItem[]>(() => [
    { label: 'Total Pesan', value: props.summary.total },
    { label: 'Belum Dibaca', value: props.summary.unread, tone: props.summary.unread > 0 ? 'amber' : 'default' },
    { label: 'Sudah Dibaca', value: props.summary.read },
    { label: 'Sudah Dibalas', value: props.summary.responded, tone: 'emerald' },
    { label: 'Selesai', value: props.summary.closed },
]);

const typeMeta: Record<FeedbackItem['type'], { label: string; badge: string }> = {
    contact: { label: 'Kontak', badge: 'bg-blue-500/10 text-blue-700 dark:text-blue-300' },
    guestbook: { label: 'Buku Tamu', badge: 'bg-purple-500/10 text-purple-700 dark:text-purple-300' },
    suggestion: { label: 'Saran', badge: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' },
    complaint: { label: 'Keluhan', badge: 'bg-red-500/10 text-red-700 dark:text-red-300' },
};

const statusMeta: Record<FeedbackItem['status'], { label: string; badge: string }> = {
    unread: { label: 'Belum Dibaca', badge: 'bg-amber-500/15 text-amber-700 dark:text-amber-300' },
    read: { label: 'Dibaca', badge: 'bg-muted text-muted-foreground' },
    responded: { label: 'Dibalas', badge: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' },
    closed: { label: 'Selesai', badge: 'bg-zinc-500/15 text-zinc-700 dark:text-zinc-300' },
};

const selectedId = ref<number | null>(props.messages.data[0]?.id ?? null);

const selectedMessage = computed<FeedbackItem | null>(
    () => props.messages.data.find((m) => m.id === selectedId.value) ?? props.messages.data[0] ?? null,
);

const replyForm = useForm({
    status: 'responded' as FeedbackItem['status'],
    admin_response: '',
});

watch(
    selectedMessage,
    (msg) => {
        if (!msg) return;
        selectedId.value = msg.id;
        replyForm.status = msg.status === 'unread' ? 'responded' : msg.status;
        replyForm.admin_response = msg.admin_response ?? '';
    },
    { immediate: true },
);

const selectMessage = (msg: FeedbackItem) => {
    selectedId.value = msg.id;
};

const submitReply = () => {
    if (!selectedMessage.value) return;
    replyForm.patch(`/admin/feedback/${selectedMessage.value.id}`, {
        preserveScroll: true,
    });
};

const quickUpdateStatus = (msg: FeedbackItem, status: string) => {
    router.patch(
        `/admin/feedback/${msg.id}`,
        { status, admin_response: msg.admin_response ?? '' },
        { preserveScroll: true },
    );
};

const deleteTarget = ref<FeedbackItem | null>(null);

const deleteMessage = (msg: FeedbackItem) => {
    deleteTarget.value = msg;
};

const confirmDeleteMessage = () => {
    const msg = deleteTarget.value;
    if (!msg) return;
    router.delete(`/admin/feedback/${msg.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
            if (selectedId.value === msg.id) {
                selectedId.value = props.messages.data.find((m) => m.id !== msg.id)?.id ?? null;
            }
        },
    });
};

const formatDate = (iso: string) =>
    new Date(iso).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
</script>

<template>
    <Head title="Pesan Masuk & Buku Tamu" />

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <StatsRail :items="stats" />

        <form class="flex flex-col gap-2 bg-card px-4 py-3 sm:flex-row sm:items-center sm:px-6" @submit.prevent="applyFilters">
            <div class="relative flex-1">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    v-model="searchInput"
                    type="search"
                    placeholder="Cari tiket, nama, subjek..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>
            <div class="flex items-center gap-2">
                <Select v-model="statusFilter" @update:model-value="applyFilters">
                    <SelectTrigger class="h-9 min-w-36 rounded-lg bg-background text-xs">
                        <SelectValue placeholder="Semua Status" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Semua Status</SelectItem>
                        <SelectItem value="unread">Belum Dibaca</SelectItem>
                        <SelectItem value="read">Dibaca</SelectItem>
                        <SelectItem value="responded">Dibalas</SelectItem>
                        <SelectItem value="closed">Selesai</SelectItem>
                    </SelectContent>
                </Select>
                <Select v-model="typeFilter" @update:model-value="applyFilters">
                    <SelectTrigger class="h-9 min-w-36 rounded-lg bg-background text-xs">
                        <SelectValue placeholder="Semua Tipe" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Semua Tipe</SelectItem>
                        <SelectItem value="contact">Kontak</SelectItem>
                        <SelectItem value="guestbook">Buku Tamu</SelectItem>
                        <SelectItem value="suggestion">Saran</SelectItem>
                        <SelectItem value="complaint">Keluhan</SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </form>

        <!-- Master-Detail Inbox (Kiri: Daftar, Kanan: Isi & Balasan) -->
        <div
            v-if="messages.data.length > 0"
            class="grid flex-1 divide-y divide-border bg-card lg:grid-cols-[380px_minmax(0,1fr)] lg:divide-x lg:divide-y-0"
        >
            <!-- Kiri: Daftar Pesan -->
            <div class="flex flex-col divide-y divide-border">
                <div class="max-h-[68vh] divide-y divide-border overflow-y-auto">
                    <button
                        v-for="msg in messages.data"
                        :key="msg.id"
                        type="button"
                        class="flex w-full flex-col gap-0.5 px-4 py-3 text-left transition-colors hover:bg-muted/40"
                        :class="selectedMessage?.id === msg.id ? 'bg-muted/70' : ''"
                        @click="selectMessage(msg)"
                    >
                        <p class="line-clamp-1 text-xs font-semibold text-foreground">{{ msg.subject }}</p>
                        <div class="flex items-center gap-1.5">
                            <span
                                v-if="msg.status === 'unread'"
                                class="h-1.5 w-1.5 shrink-0 rounded-full bg-amber-500"
                            />
                            <span class="truncate text-[11px] text-muted-foreground">{{ msg.name }}</span>
                        </div>
                    </button>
                </div>

                <div v-if="messages.links && messages.links.length > 3" class="px-4 py-3">
                    <Pagination :links="messages.links" />
                </div>
            </div>

            <!-- Kanan: Isi Pesan & Balasan Admin -->
            <div v-if="selectedMessage" class="flex flex-col divide-y divide-border">
                <div class="flex flex-wrap items-start justify-between gap-3 px-4 py-4 sm:px-6">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded border bg-muted/50 px-2 py-0.5 font-mono text-xs font-medium">
                                {{ selectedMessage.ticket_number }}
                            </span>
                            <span class="rounded px-2 py-0.5 text-[11px] font-medium" :class="typeMeta[selectedMessage.type]?.badge">
                                {{ typeMeta[selectedMessage.type]?.label ?? selectedMessage.type }}
                            </span>
                            <span class="rounded px-2 py-0.5 text-[11px] font-medium" :class="statusMeta[selectedMessage.status]?.badge">
                                {{ statusMeta[selectedMessage.status]?.label ?? selectedMessage.status }}
                            </span>
                        </div>
                        <h2 class="text-base font-bold tracking-tight">{{ selectedMessage.subject }}</h2>
                    </div>

                    <div class="flex items-center gap-2">
                        <select
                            :value="selectedMessage.status"
                            aria-label="Ubah status pesan"
                            class="h-8 rounded-lg border bg-background px-2.5 text-xs"
                            @change="(e) => quickUpdateStatus(selectedMessage!, (e.target as HTMLSelectElement).value)"
                        >
                            <option value="unread">Belum Dibaca</option>
                            <option value="read">Dibaca</option>
                            <option value="responded">Dibalas</option>
                            <option value="closed">Selesai</option>
                        </select>
                        <button
                            type="button"
                            title="Hapus pesan"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-destructive/20 text-destructive transition-colors hover:bg-destructive/10"
                            @click="deleteMessage(selectedMessage)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-x-5 gap-y-1 bg-muted/20 px-4 py-2.5 text-xs text-muted-foreground sm:px-6">
                    <span class="font-semibold text-foreground">{{ selectedMessage.name }}</span>
                    <span class="inline-flex items-center gap-1.5">
                        <Mail class="h-3.5 w-3.5" /> {{ selectedMessage.email }}
                    </span>
                    <span v-if="selectedMessage.phone" class="inline-flex items-center gap-1.5 font-mono">
                        <Phone class="h-3.5 w-3.5" /> {{ selectedMessage.phone }}
                    </span>
                    <span class="ml-auto font-mono text-[11px]">{{ formatDate(selectedMessage.created_at) }}</span>
                </div>

                <div class="flex-1 px-4 py-5 sm:px-6">
                    <p class="whitespace-pre-line text-sm leading-relaxed text-foreground/90">
                        {{ selectedMessage.message }}
                    </p>
                </div>

                <form class="space-y-3 bg-muted/10 px-4 py-4 sm:px-6" @submit.prevent="submitReply">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-semibold">Balasan Resmi Admin</label>
                        <select v-model="replyForm.status" class="h-8 rounded-lg border bg-background px-2.5 text-xs">
                            <option value="unread">Belum Dibaca</option>
                            <option value="read">Dibaca</option>
                            <option value="responded">Dibalas</option>
                            <option value="closed">Selesai</option>
                        </select>
                    </div>

                    <textarea
                        v-model="replyForm.admin_response"
                        rows="4"
                        placeholder="Tulis balasan resmi yang dapat dilacak pengirim menggunakan nomor tiket..."
                        class="w-full rounded-lg border bg-background p-3 text-xs leading-relaxed focus:outline-none focus:ring-1 focus:ring-ring"
                    />
                    <p v-if="replyForm.errors.admin_response" class="text-[11px] text-destructive">{{ replyForm.errors.admin_response }}</p>

                    <div class="flex justify-end">
                        <button
                            type="submit"
                            :disabled="replyForm.processing"
                            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-foreground px-4 text-xs font-medium text-background hover:opacity-90 disabled:opacity-50"
                        >
                            <Send class="h-3.5 w-3.5" /> Simpan Balasan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div v-else class="flex flex-1 flex-col items-center justify-center gap-2 bg-card py-16 text-center">
            <Inbox class="h-8 w-8 text-muted-foreground/50" />
            <p class="text-sm font-medium">Tidak ada pesan masuk</p>
            <p class="text-xs text-muted-foreground">Coba ubah kata kunci pencarian atau filter status.</p>
        </div>
    </div>

    <AppModal :open="deleteTarget !== null" title="Hapus Pesan Masuk" @close="deleteTarget = null">
        <div class="space-y-4 text-sm">
            <p class="text-muted-foreground">
                Yakin ingin menghapus pesan <strong class="font-mono text-foreground">{{ deleteTarget?.ticket_number }}</strong> dari <strong class="text-foreground">{{ deleteTarget?.name }}</strong>?
            </p>
            <div class="flex justify-end gap-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="deleteTarget = null">Batal</button>
                <button type="button" class="h-9 rounded-lg bg-destructive px-4 text-xs font-medium text-white" @click="confirmDeleteMessage">Hapus</button>
            </div>
        </div>
    </AppModal>
</template>
