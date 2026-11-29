<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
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
    MessageSquare,
    Newspaper,
    School,
    Settings,
    ShieldAlert,
    UserCog,
    UserPlus,
    Users,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const page = usePage();
const roles = computed<string[]>(() => page.props.auth?.roles ?? []);
const settings = computed(() => page.props.schoolSettings ?? {});
const hasAnyRole = (allowed: string[]) => allowed.some((r) => roles.value.includes(r));

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
    ];

    if (hasAnyRole(['super-admin', 'operator'])) {
        items.push(
            { title: 'Profil & Beranda', href: '/admin/profile', icon: School },
            { title: 'Berita & Prestasi', href: '/admin/posts', icon: Newspaper },
            { title: 'Banner Slider', href: '/admin/banners', icon: ImageIcon },
            { title: 'Galeri Sekolah', href: '/admin/galleries', icon: Images },
            { title: 'Agenda & Testimoni', href: '/admin/agendas', icon: Calendar },
            { title: 'Unduhan Publik', href: '/admin/downloads', icon: FileDown },
            { title: 'Pesan Masuk', href: '/admin/feedback', icon: MessageSquare },
            { title: 'Master Akademik', href: '/admin/academic/master', icon: School },
            { title: 'Data Induk Siswa', href: '/admin/academic/students', icon: Users },
            { title: 'Data Induk Guru', href: '/admin/academic/teachers', icon: GraduationCap },
        );
    }

    if (hasAnyRole(['super-admin', 'bendahara', 'operator']) && settings.value.module_finance !== '0') {
        items.push({ title: 'Keuangan & RAB', href: '/admin/finance', icon: Wallet });
    }

    if (hasAnyRole(['super-admin', 'pustakawan']) && settings.value.module_library !== '0') {
        items.push({ title: 'Perpustakaan', href: '/admin/library', icon: BookOpen });
    }

    if (hasAnyRole(['super-admin', 'guru', 'wali-kelas', 'operator'])) {
        items.push(
            { title: 'Jadwal Mengajar', href: '/admin/academic/my-schedule', icon: Calendar },
            { title: 'Presensi Guru', href: '/admin/academic/teacher-attendance', icon: CalendarCheck },
            { title: 'Presensi Siswa', href: '/admin/academic/attendance', icon: CalendarCheck },
            { title: 'Izin (Guru & Siswa)', href: '/admin/academic/leaves', icon: FileText },
            { title: 'BK & Poin Disiplin', href: '/admin/academic/discipline', icon: ShieldAlert },
        );
    }

    if (hasAnyRole(['super-admin', 'panitia-ppdb'])) {
        items.push(
            { title: 'Gelombang PPDB', href: '/admin/ppdb/waves', icon: GraduationCap },
            { title: 'Pendaftar PPDB', href: '/admin/ppdb/registrations', icon: Users },
        );
    }

    if (hasAnyRole(['super-admin', 'operator', 'guru', 'wali-kelas'])) {
        items.push({ title: 'App Launcher & Impor', href: '/admin/integrations', icon: Link2 });
    }

    if (hasAnyRole(['siswa', 'orang-tua', 'super-admin'])) {
        items.push(
            { title: 'Portal: Ringkasan & Jadwal', href: '/portal?tab=overview', icon: GraduationCap },
            { title: 'Portal: Presensi & Izin', href: '/portal?tab=attendance', icon: CalendarCheck },
        );
        if (settings.value.module_finance !== '0') {
            items.push({ title: 'Portal: Keuangan & SPP', href: '/portal?tab=finance', icon: Wallet });
        }
        if (settings.value.module_library !== '0') {
            items.push({ title: 'Portal: Perpustakaan', href: '/portal?tab=library', icon: BookOpen });
        }
    }

    if (hasAnyRole(['calon-siswa'])) {
        items.push({ title: 'Formulir PPDB Saya', href: '/ppdb/daftar', icon: UserPlus });
    }

    if (hasAnyRole(['super-admin'])) {
        items.push(
            { title: 'Manajemen User', href: '/admin/users', icon: UserCog },
            { title: 'Pengaturan Sekolah', href: '/admin/settings', icon: Settings },
        );
    }

    return items;
});

const footerNavItems: NavItem[] = [
    {
        title: 'Lihat Website Publik',
        href: '/',
        icon: Globe,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
