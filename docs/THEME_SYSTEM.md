# Panduan & Spesifikasi Sistem Tema Modular (Theme Engine)
## Sistem Manajemen Tema Multi-Sekolah Berbasis Vue 3 & Inertia.js
**Standar Rekayasa:** `/my-skill` (Modular, Zero-Guesswork Contracts, Mobile-First, Fail-Fast Template 404)  
**Versi:** 2.0.0  
**Terakhir Diperbarui:** 2026-11-28  

---

## 1. Gambaran Umum

Sistem Tema Modular memungkinkan setiap sekolah menggunakan tampilan portal publik yang berbeda (seperti sistem tema WordPress) tanpa mengubah logika backend Laravel, controller, maupun kode inti dashboard admin/siswa.

Pengembang cukup membuat satu folder baru di direktori root **`themes/{id-tema}/`**, mengisi `theme.json`, layout, dan halaman Vue yang dibutuhkan. Vite akan otomatis mendeteksi dan mengompilasinya.

---

## 2. Struktur Direktori Proyek

```text
├── themes/                        # Direktori Root Paket Tema (Sejajar dengan app/, resources/)
│   ├── common/
│   │   └── ThemePageMissing.vue   # Template 404 (Ditampilkan jika halaman belum dibuat oleh tema)
│   └── default/                   # Tema Bawaan Sistem (Tunas Editorial)
│       ├── theme.json             # Manifest metadata tema
│       ├── theme.css              # Font, variabel CSS, dan helper visual tema
│       ├── layouts/
│       │   └── DefaultLayout.vue  # Header, navigasi mobile horizontal scroll, footer
│       └── pages/                 # 10 Halaman Kontrak Publik
│           ├── Home.vue
│           ├── Profile.vue
│           ├── Contact.vue
│           ├── Downloads.vue
│           ├── ppdb/
│           │   ├── Index.vue
│           │   └── Register.vue
│           ├── Posts/
│           │   ├── Index.vue
│           │   └── Show.vue
│           └── Galleries/
│               ├── Index.vue
│               └── Show.vue
│
├── resources/
│   ├── css/
│   │   └── app.css                # Wajib memuat: @source '../../themes';
│   └── js/
│       ├── lib/
│       │   └── themeLoader.ts     # Engine pemuat tema dinamis (import.meta.glob)
│       └── pages/
│           └── public/            # Delegator tipis (v-bind="$attrs" ke tema aktif)
```

### Cara Kerja Delegator & Theme Loader
1. Route Laravel memanggil `Inertia::render('public/Home', [...])`.
2. File `resources/js/pages/public/Home.vue` **tidak berisi HTML tampilan**, melainkan hanya meneruskan seluruh `$attrs` (props dari Laravel) ke `resolveThemePage(activeThemeId, 'Home')`.
3. `themeLoader.ts` mencari `../../../themes/{activeThemeId}/pages/Home.vue`.
4. **Aturan Fail-Fast Template 404:** Jika halaman tidak ditemukan di tema aktif, sistem **tidak akan** diam-diam fallback ke tema `default`, melainkan langsung menampilkan `themes/common/ThemePageMissing.vue` (Template 404) agar pengembang tahu persis file mana yang masih kurang.

---

## 3. Spesifikasi `theme.json`

Setiap folder tema di `themes/{id-tema}/` wajib memiliki file `theme.json`:

```json
{
    "id": "modern-cyber",
    "name": "Modern Cyber School",
    "version": "1.0.0",
    "author": "Nama Studio / Pengembang",
    "description": "Tema modern bernuansa gelap dan cyan untuk SMK Teknologi.",
    "tier": "premium",
    "preview": "/images/themes/modern-cyber-preview.webp",
    "colors": {
        "primary": "#0F172A",
        "secondary": "#1E293B",
        "accent": "#06B6D4",
        "background": "#020617"
    },
    "features": [
        "mobile-first-horizontal-rail",
        "dark-editorial-grid"
    ]
}
```

> **Catatan Penting:** Nilai `"id"` di `theme.json` harus sama persis dengan nama foldernya (`themes/{id}/`) dan hanya menggunakan huruf kecil, angka, atau tanda hubung (`kebab-case`).

---

## 4. Kontrak Halaman & Props yang Dikirim Backend

Agar halaman tema tidak blank atau error saat dijalankan, gunakan **nama file** dan **nama props** yang persis sesuai kontrak controller Laravel berikut:

| File Halaman (`pages/...`) | Route URL | Props dari Backend Laravel |
| :--- | :--- | :--- |
| `Home.vue` | `/` | `banners: BannerItem[]`, `latestPosts: PostItem[]`, `achievements: PostItem[]`, `galleries: GalleryItem[]`, `agendas?: AgendaItem[]`, `testimonials?: TestimonialItem[]` |
| `Profile.vue` | `/profil` | `teachers?: Array<{ id, major, employment_status, user?: { name } }>` |
| `Posts/Index.vue` | `/berita` | `posts: { data: PostItem[], links: PaginationLink[] }`, `categories: Array<{ id, name, slug }>`, `filters: { search?, category?, type? }` |
| `Posts/Show.vue` | `/berita/{slug}` | `post: PostDetail`, `relatedPosts: Array<{ id, title, slug, published_at, thumbnail? }>` |
| `Galleries/Index.vue` | `/galeri` | `galleries: { data: Array<{ id, title, slug, cover_image, description, items_count }> }` |
| `Galleries/Show.vue` | `/galeri/{slug}` | `gallery: { id, title, description, items: Array<{ id, type: 'photo' \| 'video', file_path, video_url, caption }> }` |
| `ppdb/Index.vue` | `/ppdb` | `activeWave: Wave \| null`, `waves: Wave[]`, `checkResult: CheckResult \| null`, `checkQuery: { registration_number?, nisn? }` |
| `ppdb/Register.vue` | `/ppdb/daftar` | `activeWave: { id, name, academic_year } \| null`, `ppdbIsOpen?: boolean`, `myRegistration?: object \| null` |
| `Downloads.vue` | `/unduhan` | `downloads: Array<{ id, title, description, file_path, file_size, download_count }>` |
| `Contact.vue` | `/kontak` | `trackedTicket?: { ticket_number, subject, type, status, admin_response } \| null`, `ticketQuery?: string` |

Tipe TypeScript standar dapat diimpor langsung dari `@/types/public`:
```ts
import type { AgendaItem, BannerItem, GalleryItem, PostItem, TestimonialItem } from '@/types/public';
```

---

## 5. Daftar Key Pengaturan Sekolah (`page.props.schoolSettings`)

Seluruh halaman tema otomatis mendapat akses global ke `usePage().props.schoolSettings` tanpa perlu dikirim ulang oleh controller:

```ts
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const settings = computed(() => page.props.schoolSettings ?? {});
```

| Key `schoolSettings` | Kegunaan |
| :--- | :--- |
| `school_name`, `school_tagline`, `school_npsn`, `school_accreditation` | Identitas utama sekolah |
| `school_logo_path`, `school_favicon_path`, `school_letterhead_path` | Path gambar logo, favicon, dan kop surat |
| `school_address`, `school_phone`, `whatsapp_number`, `school_email` | Informasi kontak & link WhatsApp |
| `school_latitude`, `school_longitude` | Koordinat peta zonasi PPDB |
| `headmaster_name`, `headmaster_greeting` | Nama & sambutan Kepala Sekolah |
| `school_vision`, `school_mission`, `school_history`, `school_organization` | Data profil sekolah (misi dipisah per baris `\n`) |
| `school_facilities`, `school_extracurriculars` | Sarpras (`Nama \| Deskripsi` per baris) & ekstrakurikuler (pisah koma) |
| `school_pillars` | String JSON array `[{ title, desc }]` (3 pilar keunggulan dari Pengaturan Admin) |
| `school_faqs` | String JSON array `[{ q, a }]` (daftar FAQ dari Pengaturan Admin) |
| `stat_students`, `stat_teachers`, `stat_classes`, `stat_achievements` | Angka statistik cepat beranda |
| `active_theme` | ID tema yang sedang aktif (default: `'default'`) |

> **Perhatian:** Gunakan `headmaster_name` dan `headmaster_greeting` (bukan `principal_name`), serta `school_logo_path` (bukan `school_logo`). Untuk `school_pillars` dan `school_faqs`, selalu lakukan `JSON.parse()` dengan blok `try/catch` dan sediakan nilai default cadangan.

---

## 6. Tutorial Cepat Membuat Tema Baru ("Show, Don't Tell")

### Langkah 1: Buat Struktur Folder Tema
```bash
mkdir -p themes/nusantara-classic/{layouts,pages/ppdb,pages/Posts,pages/Galleries}
```

### Langkah 2: Buat `themes/nusantara-classic/theme.json`
```json
{
    "id": "nusantara-classic",
    "name": "Nusantara Classic",
    "version": "1.0.0",
    "author": "Tim Kreatif",
    "description": "Tema bernuansa batik hangat dan tipografi klasik.",
    "tier": "premium",
    "colors": {
        "primary": "#7C2D12",
        "accent": "#D97706",
        "background": "#FFFBEB"
    }
}
```

### Langkah 3: Buat Layout (`themes/nusantara-classic/layouts/MainLayout.vue`)
```vue
<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const settings = computed(() => page.props.schoolSettings ?? {});
</script>

<template>
    <div class="min-h-screen overflow-x-clip bg-amber-50 text-stone-900 flex flex-col">
        <header class="border-b border-amber-200 bg-white px-4 py-3">
            <div class="mx-auto flex max-w-6xl items-center justify-between">
                <Link href="/" class="font-bold text-amber-900">
                    {{ settings.school_name || 'Sekolah' }}
                </Link>
                <nav class="flex gap-4 text-sm">
                    <Link href="/profil">Profil</Link>
                    <Link href="/ppdb">PPDB</Link>
                    <Link href="/berita">Berita</Link>
                </nav>
            </div>
        </header>

        <main class="flex-1"><slot /></main>

        <footer class="bg-amber-950 py-8 text-center text-xs text-amber-200">
            &copy; {{ new Date().getFullYear() }} {{ settings.school_name }}
        </footer>
    </div>
</template>
```

### Langkah 4: Buat Halaman Utama (`themes/nusantara-classic/pages/Home.vue`)
```vue
<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import MainLayout from '../layouts/MainLayout.vue';
import type { BannerItem, PostItem } from '@/types/public';

defineProps<{
    banners: BannerItem[];
    latestPosts: PostItem[];
}>();

const settings = computed(() => usePage().props.schoolSettings ?? {});
</script>

<template>
    <Head :title="`Beranda - ${settings.school_name || 'Sekolah'}`" />
    <MainLayout>
        <section class="mx-auto max-w-6xl px-4 py-12">
            <h1 class="text-3xl font-bold">{{ banners?.[0]?.title || settings.school_name }}</h1>
            <p class="mt-2 text-stone-600">{{ settings.school_tagline }}</p>
            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    v-for="post in latestPosts"
                    :key="post.id"
                    :href="`/berita/${post.slug}`"
                    class="rounded-2xl border bg-white p-4 shadow-sm"
                >
                    <h2 class="font-bold">{{ post.title }}</h2>
                </Link>
            </div>
        </section>
    </MainLayout>
</template>
```

### Langkah 5: Lengkapi 9 Halaman Lainnya
Salin atau buat `Profile.vue`, `Contact.vue`, `Downloads.vue`, `Posts/Index.vue`, `Posts/Show.vue`, `Galleries/Index.vue`, `Galleries/Show.vue`, `ppdb/Index.vue`, dan `ppdb/Register.vue` sesuai tabel kontrak pada Bagian 4.

---

## 7. Standar Mobile-First & Quality Gates

Agar tema buatan baru nyaman dipakai di HP maupun desktop:
1. **Anti-Overflow Horizontal:** Gunakan `overflow-x-clip` pada wrapper terluar layout (bukan `overflow-hidden`, agar `sticky` header tetap bekerja) dan tambahkan `min-w-0` pada anak grid/flex.
2. **Horizontal Snap-Scroll di Mobile:** Untuk daftar kartu panjang (berita, galeri, testimoni, menu nav mobile), gunakan `flex overflow-x-auto snap-x scroll-px-4` agar tetap ada jarak `16px` dari tepi kiri layar dan tidak memanjang ke bawah.
3. **Full-Edge Mobile:** Kartu besar atau bar navigasi di layar `< sm:` disarankan melebar ujung-ke-ujung (`-mx-4 rounded-none sm:mx-0 sm:rounded-3xl`).
4. **Build & Type Check Wajib Sebelum Rilis:**
   ```bash
   npm run types:check && npm run build
   ```
   Pastikan `vue-tsc --noEmit` dan `vp build` keluar dengan status `0` error.
