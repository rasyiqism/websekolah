<script setup lang="ts">
import '../theme.css';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowUpRight, Mail, MapPin, Phone, ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';

const page = usePage();
const settings = computed(() => page.props.schoolSettings ?? {});
const user = computed(() => page.props.auth?.user);

const navLinks = computed(() => {
    const links = [
        { label: 'Beranda', href: '/' },
        { label: 'Profil', href: '/profil' },
    ];
    if (settings.value.module_ppdb !== '0') links.push({ label: 'PPDB', href: '/ppdb' });
    links.push({ label: 'Berita', href: '/berita' });
    if (settings.value.module_gallery !== '0') links.push({ label: 'Galeri', href: '/galeri' });
    if (settings.value.module_downloads !== '0') links.push({ label: 'Unduhan', href: '/unduhan' });
    links.push({ label: 'Kontak', href: '/kontak' });
    return links;
});

const isActive = (href: string) => {
    if (href === '/') return page.url === '/';
    return page.url.startsWith(href);
};
</script>

<template>
    <div class="theme-modern-bg min-h-screen overflow-x-clip flex flex-col antialiased">
        <!-- Top Utility Strip (Desktop) -->
        <div class="hidden sm:block bg-slate-950 text-slate-300 border-b border-slate-800 text-xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-9 flex items-center justify-between gap-4">
                <div class="flex items-center gap-5 truncate">
                    <span v-if="settings.school_npsn" class="font-modern-mono text-[11px] text-emerald-400">
                        NPSN {{ settings.school_npsn }}
                    </span>
                    <span v-if="settings.school_phone" class="inline-flex items-center gap-1.5">
                        <Phone class="w-3 h-3 text-slate-400" aria-hidden="true" />
                        {{ settings.school_phone }}
                    </span>
                    <span v-if="settings.school_email" class="inline-flex items-center gap-1.5">
                        <Mail class="w-3 h-3 text-slate-400" aria-hidden="true" />
                        {{ settings.school_email }}
                    </span>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <span v-if="settings.school_accreditation" class="inline-flex items-center gap-1 text-emerald-400 font-semibold">
                        <ShieldCheck class="w-3.5 h-3.5" aria-hidden="true" />
                        Akreditasi {{ settings.school_accreditation }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Sticky Architectural Navbar -->
        <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <Link href="/" class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-slate-900 text-white flex items-center justify-center shrink-0 overflow-hidden">
                        <img
                            v-if="settings.school_logo_path"
                            :src="settings.school_logo_path"
                            :alt="settings.school_name || 'Logo'"
                            class="w-full h-full object-cover"
                        />
                        <span v-else class="font-modern-display font-extrabold text-base text-emerald-400">
                            {{ (settings.school_name || 'S')[0] }}
                        </span>
                    </div>
                    <div class="min-w-0">
                        <span class="font-modern-display font-bold text-sm sm:text-base text-slate-900 block truncate">
                            {{ settings.school_name || 'Portal Sekolah' }}
                        </span>
                        <span class="text-[10px] font-medium uppercase tracking-wider text-slate-500 block truncate">
                            {{ settings.school_tagline || 'Portal Resmi Akademik' }}
                        </span>
                    </div>
                </Link>

                <nav class="hidden lg:flex items-center gap-1">
                    <Link
                        v-for="item in navLinks"
                        :key="item.href"
                        :href="item.href"
                        class="px-3.5 py-2 rounded-lg text-sm font-medium transition"
                        :class="isActive(item.href) ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="flex items-center gap-2 shrink-0">
                    <Link
                        :href="user ? '/dashboard' : '/login'"
                        class="hidden sm:inline-flex items-center px-3.5 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition"
                    >
                        {{ user ? 'Dashboard' : 'Portal' }}
                    </Link>
                    <Link
                        v-if="settings.ppdb_is_open === '1' && settings.module_ppdb !== '0'"
                        href="/ppdb"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 px-3.5 sm:px-4 py-2 text-xs sm:text-sm font-semibold text-white transition active:scale-[0.98]"
                    >
                        <span>PPDB</span>
                        <ArrowUpRight class="w-3.5 h-3.5" aria-hidden="true" />
                    </Link>
                </div>
            </div>

            <!-- Mobile Horizontal Scroll Nav Rail -->
            <nav
                aria-label="Navigasi mobile"
                class="lg:hidden flex items-center gap-1.5 overflow-x-auto modern-no-scrollbar scroll-px-4 border-t border-slate-100 bg-slate-50/90 px-4 py-2"
            >
                <Link
                    v-for="item in navLinks"
                    :key="item.href"
                    :href="item.href"
                    class="shrink-0 px-3 py-1.5 rounded-md text-xs font-semibold transition"
                    :class="isActive(item.href) ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700'"
                >
                    {{ item.label }}
                </Link>
                <Link
                    :href="user ? '/dashboard' : '/login'"
                    class="shrink-0 px-3 py-1.5 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200"
                >
                    {{ user ? 'Dashboard' : 'Portal' }}
                </Link>
            </nav>
        </header>

        <!-- Main Content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Modern Architectural Footer -->
        <footer class="bg-slate-950 text-slate-400 border-t border-slate-800 mt-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-8 pb-10 border-b border-slate-800 text-xs sm:text-sm">
                    <div class="space-y-3">
                        <span class="font-modern-display font-bold text-lg text-white block">
                            {{ settings.school_name || 'Portal Sekolah' }}
                        </span>
                        <p class="leading-relaxed">
                            {{ settings.school_tagline || 'Membangun generasi unggul, berkarakter, dan siap menghadapi masa depan.' }}
                        </p>
                    </div>
                    <div>
                        <h4 class="font-semibold text-white mb-3">Navigasi</h4>
                        <ul class="space-y-2">
                            <li><Link href="/" class="hover:text-white transition">Beranda</Link></li>
                            <li><Link href="/profil" class="hover:text-white transition">Profil Sekolah</Link></li>
                            <li><Link href="/berita" class="hover:text-white transition">Berita &amp; Prestasi</Link></li>
                            <li v-if="settings.module_gallery !== '0'"><Link href="/galeri" class="hover:text-white transition">Galeri</Link></li>
                            <li v-if="settings.module_downloads !== '0'"><Link href="/unduhan" class="hover:text-white transition">Unduhan</Link></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-semibold text-white mb-3">Layanan</h4>
                        <ul class="space-y-2">
                            <li v-if="settings.module_ppdb !== '0'"><Link href="/ppdb" class="hover:text-white transition">PPDB Online</Link></li>
                            <li v-if="settings.module_ppdb !== '0'"><Link href="/ppdb/daftar" class="hover:text-white transition">Formulir Daftar</Link></li>
                            <li><Link href="/kontak" class="hover:text-white transition">Kontak &amp; Aduan</Link></li>
                        </ul>
                    </div>
                    <div class="space-y-2">
                        <h4 class="font-semibold text-white mb-3">Alamat</h4>
                        <p class="flex items-start gap-2">
                            <MapPin class="w-4 h-4 text-emerald-400 shrink-0 mt-0.5" aria-hidden="true" />
                            <span>{{ settings.school_address || 'Alamat belum diatur' }}</span>
                        </p>
                        <p v-if="settings.school_phone" class="font-modern-mono text-xs">{{ settings.school_phone }}</p>
                        <p v-if="settings.school_email">{{ settings.school_email }}</p>
                    </div>
                </div>
                <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
                    <p>&copy; {{ new Date().getFullYear() }} {{ settings.school_name || 'Portal Sekolah' }}.</p>
                    <p>Tema: Akademia Nusantara</p>
                </div>
            </div>
        </footer>
    </div>
</template>
