<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Database, QrCode, RefreshCw, Save } from '@lucide/vue';
import { computed, ref } from 'vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { getInstalledThemes } from '@/lib/themeLoader';
import { dashboard } from '@/routes';

const installedThemes = getInstalledThemes();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Pengaturan Sekolah', href: '/admin/settings' },
        ],
    },
});

const props = defineProps<{
    settings: Record<string, string | null>;
}>();

const form = useForm({
    school_name: props.settings.school_name ?? '',
    school_tagline: props.settings.school_tagline ?? '',
    school_npsn: props.settings.school_npsn ?? '',
    school_accreditation: props.settings.school_accreditation ?? '',
    school_affiliation: props.settings.school_affiliation ?? 'kemendikdasmen',
    school_address: props.settings.school_address ?? '',
    school_phone: props.settings.school_phone ?? '',
    whatsapp_number: props.settings.whatsapp_number ?? '',
    school_email: props.settings.school_email ?? '',
    school_latitude: props.settings.school_latitude ?? '',
    school_longitude: props.settings.school_longitude ?? '',
    primary_color: props.settings.primary_color ?? '#059669',
    active_theme: props.settings.active_theme ?? 'default',
    social_facebook: props.settings.social_facebook ?? '',
    social_instagram: props.settings.social_instagram ?? '',
    social_youtube: props.settings.social_youtube ?? '',
    social_tiktok: props.settings.social_tiktok ?? '',
    library_url: props.settings.library_url ?? '',
    cbt_lms_url: props.settings.cbt_lms_url ?? '',
    ppdb_is_open: props.settings.ppdb_is_open ?? '1',
    module_ppdb: props.settings.module_ppdb ?? '1',
    module_finance: props.settings.module_finance ?? '1',
    module_library: props.settings.module_library ?? '1',
    module_gallery: props.settings.module_gallery ?? '1',
    module_downloads: props.settings.module_downloads ?? '1',
    library_fine_per_day: props.settings.library_fine_per_day ?? '1000',
    bank_name: props.settings.bank_name ?? '',
    bank_account_number: props.settings.bank_account_number ?? '',
    bank_account_holder: props.settings.bank_account_holder ?? '',
    qris_image_file: null as File | null,
    school_logo_file: null as File | null,
    school_favicon_file: null as File | null,
    school_letterhead_file: null as File | null,
});

const activeTab = ref<'general' | 'appearance' | 'finance'>('general');

const activeModulesCount = computed(
    () => [form.module_ppdb, form.module_gallery, form.module_downloads, form.module_finance, form.module_library].filter((v) => v === '1').length,
);

const stats = computed<StatItem[]>(() => [
    { label: 'NPSN', value: form.school_npsn || '-' },
    { label: 'Naungan', value: form.school_affiliation === 'kemenag' ? 'Kemenag' : 'Kemendikdasmen' },
    { label: 'Status PPDB', value: form.ppdb_is_open === '1' ? 'Dibuka' : 'Ditutup', tone: form.ppdb_is_open === '1' ? 'emerald' : 'amber' },
    { label: 'Tema Aktif', value: installedThemes.find((t) => t.id === form.active_theme)?.name ?? form.active_theme },
    { label: 'Modul Publik', value: `${activeModulesCount.value} / 5 Aktif`, tone: 'emerald' },
]);

const submit = () => {
    form.post('/admin/settings', { forceFormData: true });
};

const clearCache = () => {
    router.post('/admin/settings/clear-cache');
};
</script>

<template>
    <Head title="Pengaturan" />

    <PageHeaderActions>
        <div class="flex rounded-lg border p-0.5 text-xs">
            <button
                v-for="tab in [
                    { id: 'general', label: 'Umum' },
                    { id: 'appearance', label: 'Tampilan' },
                    { id: 'finance', label: 'Keuangan' },
                ]"
                :key="tab.id"
                type="button"
                class="rounded-md px-2.5 py-1 font-medium transition"
                :class="activeTab === tab.id ? 'bg-foreground text-background' : 'text-muted-foreground hover:text-foreground'"
                @click="activeTab = tab.id as typeof activeTab"
            >
                {{ tab.label }}
            </button>
        </div>
        <a
            href="/admin/settings/backup"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg border bg-background px-2.5 text-xs font-medium hover:bg-muted"
        >
            <Database class="h-3.5 w-3.5" /> Backup
        </a>
        <button
            type="button"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg border bg-background px-2.5 text-xs font-medium hover:bg-muted"
            @click="clearCache"
        >
            <RefreshCw class="h-3.5 w-3.5" /> Cache
        </button>
        <button
            type="button"
            :disabled="form.processing"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3.5 text-xs font-medium text-background transition hover:opacity-90 active:scale-[0.98] disabled:opacity-60"
            @click="submit"
        >
            <Save class="h-3.5 w-3.5" />
            {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
        </button>
    </PageHeaderActions>

    <form class="flex w-full flex-1 flex-col divide-y divide-border" @submit.prevent="submit">
        <StatsRail :items="stats" />

        <!-- Tab 1: Umum (Identitas, Kontak, Medsos & Tautan) -->
        <div v-show="activeTab === 'general'" class="grid flex-1 divide-y divide-border lg:grid-cols-12 lg:divide-x lg:divide-y-0">
            <div class="space-y-4 p-4 sm:p-6 lg:col-span-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Identitas Sekolah</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium">Nama Sekolah</label>
                        <input v-model="form.school_name" type="text" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium">Tagline</label>
                        <input v-model="form.school_tagline" type="text" class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium">NPSN</label>
                        <input v-model="form.school_npsn" type="text" class="h-9 w-full rounded-lg border bg-background px-3 font-mono text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium">Naungan</label>
                        <select v-model="form.school_affiliation" class="h-9 w-full rounded-lg border bg-background px-3 text-sm">
                            <option value="kemendikdasmen">Kemendikdasmen</option>
                            <option value="kemenag">Kemenag</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium">Akreditasi</label>
                        <input v-model="form.school_accreditation" type="text" class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium">Status PPDB</label>
                        <select v-model="form.ppdb_is_open" class="h-9 w-full rounded-lg border bg-background px-3 text-sm">
                            <option value="1">Dibuka</option>
                            <option value="0">Ditutup</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Alamat</label>
                    <textarea v-model="form.school_address" rows="2" class="w-full rounded-lg border bg-background px-3 py-2 text-sm" />
                </div>
            </div>

            <div class="space-y-4 p-4 sm:p-6 lg:col-span-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Kontak, Medsos &amp; Sistem Pelengkap</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium">Telepon</label>
                        <input v-model="form.school_phone" type="text" class="h-9 w-full rounded-lg border bg-background px-3 font-mono text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium">WhatsApp (628...)</label>
                        <input v-model="form.whatsapp_number" type="text" class="h-9 w-full rounded-lg border bg-background px-3 font-mono text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium">Email</label>
                        <input v-model="form.school_email" type="email" class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium">Latitude</label>
                            <input v-model="form.school_latitude" type="text" class="h-9 w-full rounded-lg border bg-background px-2.5 font-mono text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium">Longitude</label>
                            <input v-model="form.school_longitude" type="text" class="h-9 w-full rounded-lg border bg-background px-2.5 font-mono text-xs" />
                        </div>
                    </div>
                    <input v-model="form.social_instagram" type="text" placeholder="URL Instagram" class="h-9 rounded-lg border bg-background px-3 text-xs" />
                    <input v-model="form.social_youtube" type="text" placeholder="URL YouTube" class="h-9 rounded-lg border bg-background px-3 text-xs" />
                    <input v-model="form.social_facebook" type="text" placeholder="URL Facebook" class="h-9 rounded-lg border bg-background px-3 text-xs" />
                    <input v-model="form.social_tiktok" type="text" placeholder="URL TikTok" class="h-9 rounded-lg border bg-background px-3 text-xs" />
                    <input v-model="form.cbt_lms_url" type="url" placeholder="URL CBT / LMS Sekolah (Opsional)" class="h-9 rounded-lg border bg-background px-3 text-xs sm:col-span-2" />
                </div>
            </div>
        </div>

        <!-- Tab 2: Tampilan & Modul -->
        <div v-show="activeTab === 'appearance'" class="grid flex-1 divide-y divide-border lg:grid-cols-12 lg:divide-x lg:divide-y-0">
            <div class="space-y-4 p-4 sm:p-6 lg:col-span-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Tema Publik &amp; Branding</h2>
                <div>
                    <label class="mb-1 block text-xs font-medium">Tema Website Aktif</label>
                    <select v-model="form.active_theme" class="h-9 w-full rounded-lg border bg-background px-3 text-sm font-medium">
                        <option v-for="t in installedThemes" :key="t.id" :value="t.id">
                            {{ t.name }} ({{ t.tier }})
                        </option>
                    </select>
                </div>
                <div class="flex items-center gap-3">
                    <label class="text-xs font-medium">Warna Aksen</label>
                    <input v-model="form.primary_color" type="color" class="h-8 w-12 cursor-pointer rounded border bg-background p-0.5" />
                    <span class="font-mono text-xs">{{ form.primary_color }}</span>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium">Logo Sekolah</label>
                        <img v-if="settings.school_logo_path" :src="settings.school_logo_path" alt="Logo" class="mb-1.5 h-10 rounded border bg-white p-1" />
                        <input type="file" accept="image/*" class="w-full text-xs" @change="(e) => (form.school_logo_file = (e.target as HTMLInputElement).files?.[0] ?? null)" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium">Favicon</label>
                        <img v-if="settings.school_favicon_path" :src="settings.school_favicon_path" alt="Favicon" class="mb-1.5 h-8 w-8 rounded border bg-white p-0.5 object-contain" />
                        <input type="file" accept="image/*" class="w-full text-xs" @change="(e) => (form.school_favicon_file = (e.target as HTMLInputElement).files?.[0] ?? null)" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium">Kop Surat Digital</label>
                        <img v-if="settings.school_letterhead_path" :src="settings.school_letterhead_path" alt="Kop Surat" class="mb-1.5 max-h-16 rounded border bg-white p-1 object-contain" />
                        <input type="file" accept="image/*" class="w-full text-xs" @change="(e) => (form.school_letterhead_file = (e.target as HTMLInputElement).files?.[0] ?? null)" />
                    </div>
                </div>
            </div>

            <div class="space-y-3 p-4 sm:p-6 lg:col-span-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Aktivasi Modul Publik</h2>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <label class="flex items-center justify-between rounded border bg-card px-3 py-2">
                        <span>PPDB</span>
                        <select v-model="form.module_ppdb" class="bg-transparent font-semibold">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </label>
                    <label class="flex items-center justify-between rounded border bg-card px-3 py-2">
                        <span>Galeri</span>
                        <select v-model="form.module_gallery" class="bg-transparent font-semibold">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </label>
                    <label class="flex items-center justify-between rounded border bg-card px-3 py-2">
                        <span>Unduhan</span>
                        <select v-model="form.module_downloads" class="bg-transparent font-semibold">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </label>
                    <label class="flex items-center justify-between rounded border bg-card px-3 py-2">
                        <span>Keuangan</span>
                        <select v-model="form.module_finance" class="bg-transparent font-semibold">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </label>
                    <label class="flex items-center justify-between rounded border bg-card px-3 py-2">
                        <span>Perpustakaan</span>
                        <select v-model="form.module_library" class="bg-transparent font-semibold">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </label>
                    <div class="col-span-2 flex items-center justify-between rounded border bg-card px-3 py-2">
                        <span>Denda Perpustakaan / Hari (Rp)</span>
                        <input v-model="form.library_fine_per_day" type="number" min="0" class="w-28 rounded border bg-background px-2 py-1 text-right font-mono text-xs" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab 3: Keuangan & QRIS -->
        <div v-show="activeTab === 'finance'" class="grid flex-1 divide-y divide-border lg:grid-cols-12 lg:divide-x lg:divide-y-0">
            <div class="space-y-4 p-4 sm:p-6 lg:col-span-6">
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-emerald-600">
                    <QrCode class="h-4 w-4" />
                    <span>Rekening Bank Sekolah</span>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Nama Bank</label>
                    <input v-model="form.bank_name" type="text" class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">No. Rekening</label>
                    <input v-model="form.bank_account_number" type="text" class="h-9 w-full rounded-lg border bg-background px-3 font-mono text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Atas Nama</label>
                    <input v-model="form.bank_account_holder" type="text" class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                </div>
            </div>

            <div class="space-y-4 p-4 sm:p-6 lg:col-span-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Gambar QRIS Statis</h2>
                <div v-if="settings.qris_image_path" class="flex justify-center rounded-xl border bg-white p-4">
                    <img :src="settings.qris_image_path" alt="QRIS Statis" class="max-h-48 object-contain" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Unggah Gambar QRIS</label>
                    <input
                        type="file"
                        accept="image/*"
                        class="w-full text-xs"
                        @change="(e) => (form.qris_image_file = (e.target as HTMLInputElement).files?.[0] ?? null)"
                    />
                </div>
            </div>
        </div>
    </form>
</template>
