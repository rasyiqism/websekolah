<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BookOpen, CalendarCheck, CheckCircle2, GraduationCap, MessageSquare, Newspaper, Settings, ShieldAlert, UserPlus, Users, Wallet } from '@lucide/vue';
import { computed } from 'vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const props = defineProps<{
    stats?: {
        published_posts: number | null;
        unread_feedback: number | null;
        total_ppdb: number | null;
        verified_ppdb: number | null;
    };
    recentPosts?: Array<{ id: number; title: string; type: string; status: string }>;
    recentFeedback?: Array<{ id: number; name: string; subject: string; status: string }>;
}>();

const page = usePage();
const roles = computed<string[]>(() => page.props.auth?.roles ?? []);
const schoolName = computed(() => page.props.schoolSettings?.school_name || 'SIM Sekolah');

const canManageContent = computed(() => roles.value.includes('super-admin') || roles.value.includes('operator'));
const canManagePpdb = computed(() => roles.value.includes('super-admin') || roles.value.includes('panitia-ppdb'));
const isTeacher = computed(() => roles.value.includes('guru') || roles.value.includes('wali-kelas'));
const isTreasurer = computed(() => roles.value.includes('bendahara'));
const isLibrarian = computed(() => roles.value.includes('pustakawan'));
const isStudentOrParent = computed(() => roles.value.includes('siswa') || roles.value.includes('orang-tua'));
const isApplicant = computed(() => roles.value.includes('calon-siswa'));

const statCards = computed(() => {
    const cards: Array<{ label: string; value: number; icon: unknown; color: string }> = [];

    if (canManageContent.value) {
        cards.push(
            {
                label: 'Berita Terbit',
                value: props.stats?.published_posts ?? 0,
                icon: Newspaper,
                color: 'text-indigo-600 bg-indigo-50 dark:bg-indigo-950/40 dark:text-indigo-400',
            },
            {
                label: 'Pesan Masuk',
                value: props.stats?.unread_feedback ?? 0,
                icon: MessageSquare,
                color: 'text-amber-600 bg-amber-50 dark:bg-amber-950/40 dark:text-amber-400',
            },
        );
    }

    if (canManagePpdb.value) {
        cards.push(
            {
                label: 'Pendaftar PPDB',
                value: props.stats?.total_ppdb ?? 0,
                icon: Users,
                color: 'text-neutral-700 bg-neutral-100 dark:bg-neutral-800 dark:text-neutral-300',
            },
            {
                label: 'Lolos / Verifikasi',
                value: props.stats?.verified_ppdb ?? 0,
                icon: CheckCircle2,
                color: 'text-emerald-600 bg-emerald-50 dark:bg-emerald-950/40 dark:text-emerald-400',
            },
        );
    }

    return cards;
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex h-full w-full flex-1 flex-col divide-y divide-border">
        <!-- Header-First Strip -->
        <div class="flex flex-col justify-between gap-4 bg-card px-4 py-5 sm:flex-row sm:items-center sm:px-6">
            <div>
                <h1 class="text-lg font-bold tracking-tight">
                    {{ schoolName }}
                </h1>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    {{ page.props.auth?.user?.name }} &middot;
                    <span class="font-mono uppercase">{{ roles.join(', ') || 'user' }}</span>
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link
                    v-if="canManageContent"
                    href="/admin/posts/create"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-3.5 text-xs font-medium text-primary-foreground transition hover:bg-primary/90 active:scale-[0.98]"
                >
                    <Newspaper class="h-3.5 w-3.5" /> Tulis
                </Link>
                <Link
                    v-if="canManagePpdb"
                    href="/admin/ppdb/registrations"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border bg-background px-3.5 text-xs font-medium transition hover:bg-accent active:scale-[0.98]"
                >
                    <GraduationCap class="h-3.5 w-3.5" /> PPDB
                </Link>
                <Link
                    v-if="isTeacher"
                    href="/admin/academic/attendance"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-3.5 text-xs font-medium text-primary-foreground transition hover:bg-primary/90 active:scale-[0.98]"
                >
                    <CalendarCheck class="h-3.5 w-3.5" /> Presensi Harian
                </Link>
                <Link
                    v-if="isTeacher"
                    href="/admin/academic/discipline"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border bg-background px-3.5 text-xs font-medium transition hover:bg-accent active:scale-[0.98]"
                >
                    <ShieldAlert class="h-3.5 w-3.5" /> BK &amp; Disiplin
                </Link>
                <Link
                    v-if="isTeacher"
                    href="/admin/academic/teacher-attendance"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border bg-background px-3.5 text-xs font-medium transition hover:bg-accent active:scale-[0.98]"
                >
                    <CalendarCheck class="h-3.5 w-3.5" /> Presensi Guru
                </Link>
                <Link
                    v-if="isTreasurer"
                    href="/admin/finance"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-3.5 text-xs font-medium text-primary-foreground transition hover:bg-primary/90 active:scale-[0.98]"
                >
                    <Wallet class="h-3.5 w-3.5" /> Keuangan &amp; RAB
                </Link>
                <Link
                    v-if="isLibrarian"
                    href="/admin/library"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-3.5 text-xs font-medium text-primary-foreground transition hover:bg-primary/90 active:scale-[0.98]"
                >
                    <BookOpen class="h-3.5 w-3.5" /> Perpustakaan
                </Link>
                <Link
                    v-if="isStudentOrParent"
                    href="/portal"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-3.5 text-xs font-medium text-primary-foreground transition hover:bg-primary/90 active:scale-[0.98]"
                >
                    <GraduationCap class="h-3.5 w-3.5" /> Buka Portal Siswa
                </Link>
                <Link
                    v-if="isApplicant"
                    href="/ppdb/daftar"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-3.5 text-xs font-medium text-primary-foreground transition hover:bg-primary/90 active:scale-[0.98]"
                >
                    <UserPlus class="h-3.5 w-3.5" /> Formulir PPDB Saya
                </Link>
                <Link
                    v-if="roles.includes('super-admin')"
                    href="/admin/settings"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border bg-background px-3.5 text-xs font-medium transition hover:bg-accent active:scale-[0.98]"
                >
                    <Settings class="h-3.5 w-3.5" /> Pengaturan
                </Link>
            </div>
        </div>

        <!-- Horizontal KPI Rail on Mobile / Hairline Grid on Desktop (Hanya untuk Admin / Humas / PPDB) -->
        <div
            v-if="statCards.length > 0"
            class="flex snap-x snap-mandatory overflow-x-auto divide-x divide-border bg-card sm:grid"
            :class="statCards.length === 2 ? 'sm:grid-cols-2' : 'sm:grid-cols-4'"
        >
            <div
                v-for="card in statCards"
                :key="card.label"
                class="flex min-w-[180px] shrink-0 snap-start items-center gap-3.5 px-5 py-5 sm:min-w-0"
            >
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg" :class="card.color">
                    <component :is="card.icon" class="h-5 w-5" aria-hidden="true" />
                </div>
                <div>
                    <p class="font-mono text-2xl font-bold tracking-tight tabular-nums">{{ card.value }}</p>
                    <p class="text-xs text-muted-foreground">{{ card.label }}</p>
                </div>
            </div>
        </div>

        <!-- Swiss Hairline 2-Column Feed (Khusus Admin & Operator Humas) -->
        <div v-if="canManageContent" class="grid flex-1 divide-y divide-border lg:grid-cols-2 lg:divide-x lg:divide-y-0">
            <div class="p-5 sm:p-6">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-semibold tracking-tight">Konten Terbaru</h2>
                    <Link href="/admin/posts" class="text-xs font-medium text-muted-foreground hover:text-foreground">
                        Semua
                    </Link>
                </div>
                <div v-if="recentPosts && recentPosts.length > 0" class="divide-y divide-border">
                    <div v-for="post in recentPosts" :key="post.id" class="flex items-center justify-between gap-3 py-3 text-sm">
                        <span class="truncate font-medium">{{ post.title }}</span>
                        <span class="shrink-0 rounded bg-muted px-2 py-0.5 font-mono text-[11px] uppercase">
                            {{ post.status }}
                        </span>
                    </div>
                </div>
                <p v-else class="py-8 text-center text-xs text-muted-foreground">Belum ada konten.</p>
            </div>

            <div class="p-5 sm:p-6">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-semibold tracking-tight">Pesan Masuk</h2>
                    <Link href="/admin/feedback" class="text-xs font-medium text-muted-foreground hover:text-foreground">
                        Semua
                    </Link>
                </div>
                <div v-if="recentFeedback && recentFeedback.length > 0" class="divide-y divide-border">
                    <div v-for="msg in recentFeedback" :key="msg.id" class="flex items-center justify-between gap-3 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ msg.subject }}</p>
                            <p class="truncate text-xs text-muted-foreground">{{ msg.name }}</p>
                        </div>
                        <span class="shrink-0 rounded bg-muted px-2 py-0.5 font-mono text-[11px] uppercase">
                            {{ msg.status }}
                        </span>
                    </div>
                </div>
                <p v-else class="py-8 text-center text-xs text-muted-foreground">Belum ada pesan masuk.</p>
            </div>
        </div>

        <!-- Ringkasan Akses Non-Admin -->
        <div v-else class="p-6 text-sm text-muted-foreground">
            Gunakan menu navigasi atau pintasan di atas untuk mengakses fitur sesuai peran Anda.
        </div>
    </div>
</template>
