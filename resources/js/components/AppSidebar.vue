<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    Calendar,
    CalendarCheck,
    FileDown,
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
        if (settings.value.module_finance !== '0') {
            items.push({ title: 'Keuangan & SPP', href: '/admin/finance', icon: Wallet });
        }
    }

    if (hasAnyRole(['super-admin', 'guru', 'wali-kelas'])) {
        items.push(
            { title: 'Presensi Harian', href: '/admin/academic/attendance', icon: CalendarCheck },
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
        items.push({ title: 'Portal Siswa & SPP', href: '/portal', icon: GraduationCap });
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
