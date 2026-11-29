<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    Code2,
    Compass,
    Home,
    Mail,
    Palette,
} from '@lucide/vue';
import DefaultLayout from '../default/layouts/DefaultLayout.vue';

interface Props {
    themeId?: string;
    pageName?: string;
    [key: string]: any;
}

const props = withDefaults(defineProps<Props>(), {
    themeId: 'custom',
    pageName: 'Halaman',
});
</script>

<template>
    <Head :title="`Halaman Belum Tersedia - ${pageName}`" />

    <DefaultLayout>
        <section class="min-h-[560px] flex items-center justify-center py-16 px-4 sm:px-6 lg:px-8 bg-[#FAF9F6]">
            <div class="w-full max-w-xl text-center">
                <!-- Status Badge -->
                <div class="inline-flex items-center gap-2 rounded-full border border-amber-200 bg-amber-50 px-3.5 py-1 text-xs font-semibold text-amber-800 shadow-2xs">
                    <AlertCircle class="h-3.5 w-3.5 text-amber-600" aria-hidden="true" />
                    <span>Template 404 &bull; Halaman Belum Diimplementasikan</span>
                </div>

                <!-- Main Illustration Icon Box -->
                <div class="mx-auto mt-6 flex h-20 w-20 items-center justify-center rounded-3xl bg-white border border-slate-200/80 shadow-md">
                    <Palette class="h-10 w-10 text-[#1D4ED8]" aria-hidden="true" />
                </div>

                <!-- Heading -->
                <h1 class="mt-6 font-heading text-2xl sm:text-3xl font-extrabold tracking-tight text-[#0F294A]">
                    Halaman Belum Disediakan Tema Ini
                </h1>

                <!-- Explanatory Copy -->
                <p class="mt-3 text-sm sm:text-base leading-relaxed text-slate-600 max-w-md mx-auto">
                    Halaman <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-bold text-slate-800">{{ pageName }}</code> belum disediakan oleh paket tema aktif (<strong class="text-slate-800">{{ themeId }}</strong>).
                </p>

                <!-- Navigation CTAs -->
                <div class="mt-8 flex flex-wrap items-center justify-center gap-3 sm:gap-4">
                    <Link
                        href="/"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#0E4C87] px-5 py-3 text-sm font-bold text-white shadow-sm transition-all duration-150 hover:bg-[#0B3B69] hover:scale-[1.02] active:scale-[0.98]"
                    >
                        <Home class="h-4 w-4" aria-hidden="true" />
                        <span>Kembali ke Beranda</span>
                    </Link>

                    <Link
                        href="/kontak"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-bold text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 hover:scale-[1.02] active:scale-[0.98]"
                    >
                        <Mail class="h-4 w-4 text-slate-500" aria-hidden="true" />
                        <span>Hubungi Sekolah</span>
                    </Link>
                </div>

                <!-- Developer / School Admin Guide Card -->
                <div class="mt-10 rounded-2xl border border-slate-200 bg-white p-5 text-left shadow-xs">
                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-500">
                        <Code2 class="h-4 w-4 text-[#1D4ED8]" aria-hidden="true" />
                        <span>Petunjuk Pengembang Tema</span>
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-600">
                        Untuk mengaktifkan halaman ini di tema <code class="font-mono text-blue-700 font-semibold">{{ themeId }}</code>, buat file komponen Vue di lokasi berikut:
                    </p>
                    <div class="mt-2 rounded-lg bg-slate-900 p-3 font-mono text-xs text-blue-200 overflow-x-auto">
                        themes/{{ themeId }}/pages/{{ pageName }}.vue
                    </div>
                </div>
            </div>
        </section>
    </DefaultLayout>
</template>
