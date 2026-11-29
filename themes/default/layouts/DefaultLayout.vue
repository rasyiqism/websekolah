<script setup lang="ts">
import '../theme.css';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, ArrowUpRight, Calendar } from '@lucide/vue';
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
    <div class="theme-linen-bg min-h-screen overflow-x-clip antialiased selection:bg-[#FBF0D4] selection:text-[#122E22] flex flex-col">
        <!-- Full-Edge Mobile -> Floating Pill Navigation on Desktop -->
        <header class="sticky top-0 sm:top-3 z-40 px-0 sm:px-6 lg:px-8 pt-0 sm:pt-3">
            <div class="max-w-6xl mx-auto bg-white/95 backdrop-blur-md border-b sm:border border-stone-200/90 rounded-none sm:rounded-full px-4 sm:px-6 py-2.5 shadow-sm flex items-center justify-between gap-2 sm:gap-4">
                <Link href="/" class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-full bg-[#1B4332] text-[#E9B44C] flex items-center justify-center shadow-2xs shrink-0">
                        <img
                            v-if="settings.school_logo_path"
                            :src="settings.school_logo_path"
                            :alt="settings.school_name || 'Logo'"
                            class="w-7 h-7 rounded-full object-cover"
                        />
                        <svg v-else class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 22v-7" />
                            <path d="M12 15c-4.5 0-7-3-7-7 3.5 0 6 1.5 7 5 1-3.5 3.5-5 7-5 0 4-2.5 7-7 7Z" />
                        </svg>
                    </div>
                    <div class="leading-tight min-w-0">
                        <span class="font-serif-display font-bold text-sm sm:text-lg text-[#122E22] block truncate">
                            {{ settings.school_name || 'Portal Sekolah' }}
                        </span>
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-[#D95D39] block truncate">
                            {{ settings.school_accreditation ? `Akreditasi ${settings.school_accreditation}` : 'Resmi & Terpadu' }}
                        </span>
                    </div>
                </Link>

                <nav class="hidden lg:flex items-center gap-5 text-sm font-medium text-stone-600">
                    <Link
                        v-for="item in navLinks"
                        :key="item.href"
                        :href="item.href"
                        class="transition-colors hover:text-[#1B4332]"
                        :class="isActive(item.href) ? 'font-bold text-[#1B4332]' : ''"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="flex items-center gap-2">
                    <Link
                        :href="user ? '/dashboard' : '/login'"
                        class="hidden sm:inline-flex items-center gap-1.5 text-xs font-semibold text-[#1B4332] bg-[#EDF5F0] hover:bg-[#D8EAE0] px-3.5 py-2 rounded-full transition"
                    >
                        <Calendar class="w-3.5 h-3.5" aria-hidden="true" />
                        <span>{{ user ? 'Dashboard' : 'Portal' }}</span>
                    </Link>
                    <Link
                        v-if="settings.ppdb_is_open === '1' && settings.module_ppdb !== '0'"
                        href="/ppdb"
                        class="inline-flex items-center gap-1.5 bg-[#D95D39] hover:bg-[#BE4A28] text-white font-semibold text-xs sm:text-sm px-4 sm:px-5 py-2 rounded-full shadow-sm transition active:scale-[0.98]"
                    >
                        <span>Daftar PPDB</span>
                        <ArrowUpRight class="w-3.5 h-3.5" aria-hidden="true" />
                    </Link>
                </div>
            </div>

            <!-- Mobile Horizontal Scroll Navigation Rail (Full-Edge with Left/Right Breathing Space) -->
            <nav
                aria-label="Navigasi mobile"
                class="lg:hidden flex items-center gap-2 overflow-x-auto no-scrollbar scroll-px-4 bg-white/95 backdrop-blur-md border-b border-stone-200/90 px-4 py-2.5"
            >
                <Link
                    v-for="item in navLinks"
                    :key="item.href"
                    :href="item.href"
                    class="shrink-0 px-3.5 py-1.5 rounded-full text-xs font-semibold transition"
                    :class="isActive(item.href) ? 'bg-[#1B4332] text-white shadow-2xs' : 'bg-[#F4EFE4] text-stone-700 hover:bg-[#EDF5F0]'"
                >
                    {{ item.label }}
                </Link>
                <Link
                    :href="user ? '/dashboard' : '/login'"
                    class="shrink-0 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#EDF5F0] text-[#1B4332] border border-[#D8EAE0]"
                >
                    {{ user ? 'Dashboard' : 'Portal' }}
                </Link>
            </nav>
        </header>

        <!-- Main Page Content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Curved Invitation Banner + Footer -->
        <footer class="bg-[#122E22] text-stone-300 pt-16 pb-10 mt-12">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Invitation Card (Full-Edge on Mobile) -->
                <div class="-mx-4 sm:mx-0 bg-[#D95D39] text-white rounded-none sm:rounded-3xl p-6 sm:p-10 mb-12 sm:mb-14 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6 shadow-xl">
                    <div class="max-w-xl space-y-2">
                        <span class="font-hand text-2xl text-[#FBF0D4] block">Pintu sekolah kami selalu terbuka</span>
                        <h2 class="font-serif-display font-bold text-2xl sm:text-3xl leading-tight">
                            Pendaftaran Peserta Didik Baru &amp; Kunjungan Sekolah
                        </h2>
                        <p class="text-sm text-[#FDF1ED]">
                            Lihat langsung lingkungan belajar, kenali program unggulan, dan konsultasikan kebutuhan pendidikan bersama tim kami.
                        </p>
                    </div>
                    <Link
                        v-if="settings.module_ppdb !== '0'"
                        href="/ppdb"
                        class="bg-white hover:bg-[#FBF8F1] text-[#122E22] font-bold text-sm sm:text-base px-6 py-3.5 rounded-full shadow-md transition shrink-0 inline-flex items-center gap-2 hover:scale-[1.02] active:scale-[0.98]"
                    >
                        <span>Informasi PPDB</span>
                        <ArrowRight class="w-4 h-4" aria-hidden="true" />
                    </Link>
                    <Link
                        v-else
                        href="/kontak"
                        class="bg-white hover:bg-[#FBF8F1] text-[#122E22] font-bold text-sm sm:text-base px-6 py-3.5 rounded-full shadow-md transition shrink-0 inline-flex items-center gap-2 hover:scale-[1.02] active:scale-[0.98]"
                    >
                        <span>Hubungi Kami</span>
                        <ArrowRight class="w-4 h-4" aria-hidden="true" />
                    </Link>
                </div>

                <!-- Footer Columns -->
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-8 pb-8 border-b border-white/10 text-xs sm:text-sm">
                    <div class="space-y-2">
                        <span class="font-serif-display font-bold text-lg text-white block">
                            {{ settings.school_name || 'Portal Sekolah' }}
                        </span>
                        <p class="text-stone-400 leading-relaxed">
                            {{ settings.school_tagline || 'Mendampingi tumbuh kembang generasi cerdas, kreatif, dan berkarakter.' }}
                        </p>
                    </div>
                    <div>
                        <h4 class="font-bold text-white mb-2.5">Navigasi</h4>
                        <ul class="space-y-1.5 text-stone-400">
                            <li><Link href="/" class="hover:text-white transition">Beranda</Link></li>
                            <li><Link href="/profil" class="hover:text-white transition">Profil Sekolah</Link></li>
                            <li><Link href="/berita" class="hover:text-white transition">Warta &amp; Prestasi</Link></li>
                            <li v-if="settings.module_gallery !== '0'"><Link href="/galeri" class="hover:text-white transition">Galeri Kegiatan</Link></li>
                            <li v-if="settings.module_downloads !== '0'"><Link href="/unduhan" class="hover:text-white transition">Pusat Unduhan</Link></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-bold text-white mb-2.5">Layanan Publik</h4>
                        <ul class="space-y-1.5 text-stone-400">
                            <li v-if="settings.module_ppdb !== '0'"><Link href="/ppdb" class="hover:text-white transition">PPDB Online</Link></li>
                            <li v-if="settings.module_ppdb !== '0'"><Link href="/ppdb/daftar" class="hover:text-white transition">Formulir Pendaftaran</Link></li>
                            <li><Link href="/kontak" class="hover:text-white transition">Buku Tamu &amp; Aduan</Link></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-bold text-white mb-2.5">Alamat &amp; Kontak</h4>
                        <ul class="space-y-1.5 text-stone-400">
                            <li>{{ settings.school_address || 'Alamat sekolah belum diatur' }}</li>
                            <li v-if="settings.school_phone">Telp: {{ settings.school_phone }}</li>
                            <li v-if="settings.school_email">{{ settings.school_email }}</li>
                        </ul>
                    </div>
                </div>

                <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-stone-500">
                    <p>&copy; {{ new Date().getFullYear() }} {{ settings.school_name || 'Portal Sekolah' }}.</p>
                    <p>Tema Default &bull; Tunas Editorial</p>
                </div>
            </div>
        </footer>
    </div>
</template>
