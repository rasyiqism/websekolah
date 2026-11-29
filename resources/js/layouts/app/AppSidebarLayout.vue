<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    Calendar,
    CalendarCheck,
    FileDown,
    FileText,
    Globe,
    GraduationCap,
    Image as ImageIcon,
    Images,
    LayoutGrid,
    Link2,
    LogOut,
    Menu,
    MessageSquare,
    Newspaper,
    School,
    Settings,
    ShieldAlert,
    UserCog,
    UserPlus,
    Users,
    Wallet,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage();
const mobileOpen = ref(false);
const user = computed(() => page.props.auth?.user);
const roles = computed<string[]>(() => page.props.auth?.roles ?? []);
const settings = computed(() => page.props.schoolSettings ?? {});
const hasAnyRole = (allowed: string[]) => allowed.some((r) => roles.value.includes(r));

interface NavGroup {
    label: string;
    items: Array<{ title: string; href: string; icon: unknown }>;
}

const navGroups = computed<NavGroup[]>(() => {
    const groups: NavGroup[] = [
        {
            label: 'Utama',
            items: [{ title: 'Dashboard', href: '/dashboard', icon: LayoutGrid }],
        },
    ];

    if (hasAnyRole(['super-admin', 'operator'])) {
        groups.push({
            label: 'Portal CMS',
            items: [
                { title: 'Profil & Beranda', href: '/admin/profile', icon: School },
                { title: 'Berita & Prestasi', href: '/admin/posts', icon: Newspaper },
                { title: 'Banner Slider', href: '/admin/banners', icon: ImageIcon },
                { title: 'Galeri Sekolah', href: '/admin/galleries', icon: Images },
                { title: 'Unduhan Publik', href: '/admin/downloads', icon: FileDown },
                { title: 'Pesan Masuk', href: '/admin/feedback', icon: MessageSquare },
            ],
        });
    }

    if (hasAnyRole(['super-admin', 'panitia-ppdb'])) {
        groups.push({
            label: 'PPDB Online',
            items: [
                { title: 'Gelombang', href: '/admin/ppdb/waves', icon: GraduationCap },
                { title: 'Pendaftar', href: '/admin/ppdb/registrations', icon: Users },
            ],
        });
    }

    const academicItems = [];
    if (hasAnyRole(['super-admin', 'operator'])) {
        academicItems.push(
            { title: 'Master Akademik', href: '/admin/academic/master', icon: School },
            { title: 'Data Siswa', href: '/admin/academic/students', icon: Users },
            { title: 'Data Guru', href: '/admin/academic/teachers', icon: GraduationCap },
        );
    }
    if (hasAnyRole(['super-admin', 'guru', 'wali-kelas', 'operator'])) {
        academicItems.push(
            { title: 'Jadwal Mengajar', href: '/admin/academic/my-schedule', icon: Calendar },
            { title: 'Presensi Guru', href: '/admin/academic/teacher-attendance', icon: CalendarCheck },
            { title: 'Presensi Siswa', href: '/admin/academic/attendance', icon: CalendarCheck },
            { title: 'Izin (Guru & Siswa)', href: '/admin/academic/leaves', icon: FileText },
            { title: 'Disiplin & BK', href: '/admin/academic/discipline', icon: ShieldAlert },
        );
    }
    if (academicItems.length > 0) {
        groups.push({ label: 'Akademik', items: academicItems });
    }

    if (hasAnyRole(['super-admin', 'bendahara', 'operator']) && settings.value.module_finance !== '0') {
        groups.push({
            label: 'Keuangan',
            items: [
                { title: 'Tagihan & Biaya', href: '/admin/finance?tab=invoices', icon: Wallet },
                { title: 'RAB & Realisasi', href: '/admin/finance?tab=rab', icon: Wallet },
                { title: 'Laporan Keuangan', href: '/admin/finance?tab=report', icon: Wallet },
            ],
        });
    }

    if (hasAnyRole(['super-admin', 'pustakawan']) && settings.value.module_library !== '0') {
        groups.push({
            label: 'Perpustakaan',
            items: [
                { title: 'Katalog Buku', href: '/admin/library?tab=books', icon: BookOpen },
                { title: 'Sirkulasi Pinjam', href: '/admin/library?tab=loans', icon: BookOpen },
            ],
        });
    }

    if (hasAnyRole(['siswa', 'orang-tua', 'super-admin'])) {
        const portalItems = [
            { title: 'Ringkasan & Jadwal', href: '/portal?tab=overview', icon: GraduationCap },
            { title: 'Presensi & Izin', href: '/portal?tab=attendance', icon: CalendarCheck },
        ];
        if (settings.value.module_finance !== '0') {
            portalItems.push({ title: 'Keuangan & SPP', href: '/portal?tab=finance', icon: Wallet });
        }
        if (settings.value.module_library !== '0') {
            portalItems.push({ title: 'Perpustakaan', href: '/portal?tab=library', icon: BookOpen });
        }
        groups.push({
            label: 'Portal Siswa',
            items: portalItems,
        });
    }

    if (hasAnyRole(['calon-siswa'])) {
        groups.push({
            label: 'PPDB',
            items: [{ title: 'Formulir Saya', href: '/ppdb/daftar', icon: UserPlus }],
        });
    }

    const systemItems = [];
    if (hasAnyRole(['super-admin', 'operator', 'guru', 'wali-kelas'])) {
        systemItems.push({ title: 'App Launcher', href: '/admin/integrations', icon: Link2 });
    }
    if (hasAnyRole(['super-admin'])) {
        systemItems.push(
            { title: 'Manajemen User', href: '/admin/users', icon: UserCog },
            { title: 'Pengaturan', href: '/admin/settings', icon: Settings },
        );
    }
    if (systemItems.length > 0) {
        groups.push({ label: 'Sistem', items: systemItems });
    }

    return groups;
});

const isActive = (href: string) => {
    if (href === '/dashboard') {
        return page.url === '/dashboard';
    }
    if (href.includes('?tab=')) {
        const [basePath, query] = href.split('?');
        const currentPath = page.url.split('?')[0];
        if (currentPath !== basePath) return false;
        const isDefaultTab = query === 'tab=overview' || query === 'tab=invoices' || query === 'tab=books';
        if (isDefaultTab && !page.url.includes('tab=')) {
            return true;
        }
        return page.url === href;
    }
    return page.url.startsWith(href);
};

const logout = () => {
    router.post('/logout');
};
</script>

<template>
    <div class="flex min-h-screen w-full bg-background text-foreground antialiased">
        <!-- Desktop Docked Sticky Hairline Sidebar -->
        <aside class="sticky top-0 hidden h-screen w-60 shrink-0 flex-col border-r border-border bg-card lg:flex">
            <div class="flex h-14 items-center border-b border-border px-4">
                <Link href="/dashboard" class="w-full">
                    <AppLogo />
                </Link>
            </div>

            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
                <div v-for="group in navGroups" :key="group.label">
                    <p class="mb-1.5 px-2.5 text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">
                        {{ group.label }}
                    </p>
                    <div class="space-y-0.5">
                        <Link
                            v-for="item in group.items"
                            :key="item.href"
                            :href="item.href"
                            class="flex h-9 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium transition active:scale-[0.98]"
                            :class="
                                isActive(item.href)
                                    ? 'bg-foreground text-background'
                                    : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                            "
                        >
                            <component :is="item.icon" class="h-4 w-4 shrink-0" />
                            <span class="truncate">{{ item.title }}</span>
                        </Link>
                    </div>
                </div>
            </nav>

            <!-- Sidebar Footer -->
            <div class="border-t border-border p-3">
                <div class="flex items-center justify-between gap-2 rounded-lg border border-border bg-background px-2.5 py-2">
                    <Link href="/settings/profile" class="min-w-0 flex-1">
                        <p class="truncate text-xs font-semibold">{{ user?.name }}</p>
                        <p class="truncate font-mono text-[10px] text-muted-foreground">{{ roles[0] || 'user' }}</p>
                    </Link>
                    <button
                        type="button"
                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-destructive"
                        title="Keluar"
                        @click="logout"
                    >
                        <LogOut class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </aside>

        <!-- Mobile Drawer -->
        <div v-if="mobileOpen" class="fixed inset-0 z-50 flex lg:hidden">
            <div class="fixed inset-0 bg-black/50 backdrop-blur-xs" @click="mobileOpen = false" />
            <aside class="relative z-10 flex w-72 flex-col border-r border-border bg-card">
                <div class="flex h-14 items-center justify-between border-b border-border px-4">
                    <AppLogo />
                    <button type="button" class="flex h-9 w-9 items-center justify-center rounded-lg hover:bg-muted" @click="mobileOpen = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
                    <div v-for="group in navGroups" :key="group.label">
                        <p class="mb-1.5 px-2.5 text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">
                            {{ group.label }}
                        </p>
                        <div class="space-y-0.5">
                            <Link
                                v-for="item in group.items"
                                :key="item.href"
                                :href="item.href"
                                class="flex h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium"
                                :class="
                                    isActive(item.href)
                                        ? 'bg-foreground text-background'
                                        : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                                "
                                @click="mobileOpen = false"
                            >
                                <component :is="item.icon" class="h-4 w-4 shrink-0" />
                                <span class="truncate">{{ item.title }}</span>
                            </Link>
                        </div>
                    </div>
                </nav>
            </aside>
        </div>

        <!-- Main Workspace -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex min-h-14 shrink-0 flex-wrap items-center justify-between gap-2 border-b border-border bg-card/95 px-4 py-2 backdrop-blur-sm sm:px-6">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="flex h-9 w-9 items-center justify-center rounded-lg border border-border hover:bg-muted lg:hidden"
                        aria-label="Menu"
                        @click="mobileOpen = true"
                    >
                        <Menu class="h-4 w-4" />
                    </button>
                    <Breadcrumbs v-if="breadcrumbs && breadcrumbs.length > 0" :breadcrumbs="breadcrumbs" />
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <div id="page-header-actions" class="flex flex-wrap items-center gap-2" />
                    <Link
                        href="/"
                        class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-border px-3 text-xs font-medium text-muted-foreground transition hover:bg-muted hover:text-foreground"
                    >
                        <Globe class="h-3.5 w-3.5" /> Web Publik
                    </Link>
                </div>
            </header>

            <main class="flex flex-1 flex-col">
                <slot />
            </main>
        </div>
        <Toaster />
    </div>
</template>
