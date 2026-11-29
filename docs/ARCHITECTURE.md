# Arsitektur & Standar Pengembangan
## Sistem Informasi & Website Sekolah (SIM Sekolah)

Dokumen ini menjelaskan arsitektur perangkat lunak, konvensi penamaan, struktur direktori, prinsip keamanan, dan aturan teknis pengembangan sistem.

---

## 1. Prinsip Desain & Kompatibilitas Hosting
Untuk memastikan sistem dapat berjalan dengan baik di **Shared Hosting (cPanel/DirectAdmin)** maupun di **VPS Modern (Ubuntu/Docker)**:

1. **Inertia.js Tanpa SSR (Client-Side Rendering):**
   * Aplikasi dikompilasi ke dalam bundel aset statis JavaScript & CSS melalui Vite (`npm run build`).
   * Browser bertindak sebagai pemroses render tampilan Vue 3.
   * Server PHP murni bertindak sebagai pengelola request, routing, dan penyuplai payload JSON.
   * **Manfaat:** Tidak membutuhkan server Node.js / process manager (PM2/Supervisor) yang hidup terus-menerus di hosting.
2. **Pemisahan Document Root:**
   * Seluruh source code inti Laravel disimpan di luar folder publik (`public_html` atau root domain) untuk keamanan.
   * Folder `public/` hanya berisi file aset web (`build/`, `index.php`, `.htaccess`, robots.txt, favicon).
3. **Penyimpanan Berkas (Storage & Uploads):**
   * Menggunakan disk lokal standar (`local` atau `public`) dengan symlink `storage:link`.
   * Tersedia fallback controller untuk melayani file upload jika hosting membatasi pembuatan symlink fisik.

---

## 2. Struktur Direktori Proyek

```text
├── app/
│   ├── Actions/                  # Logika bisnis mandiri (misal: RegisterPPDBAction, ProcessPaymentAction)
│   ├── Enums/                    # PHP Enums untuk status (PaymentStatus, AttendanceStatus, PPDBStatus)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/            # Controller Dashboard & Manajemen Konten/Akademik
│   │   │   │   ├── AcademicController.php
│   │   │   │   ├── CMSController.php
│   │   │   │   ├── GradeController.php
│   │   │   │   ├── PaymentController.php
│   │   │   │   └── PPDBAdminController.php
│   │   │   ├── Auth/             # Controller Autentikasi Breeze
│   │   │   ├── Public/           # Controller Halaman Depan & Pengunjung
│   │   │   │   ├── HomeController.php
│   │   │   │   ├── PostController.php
│   │   │   │   ├── PPDBPublicController.php
│   │   │   │   └── ProfileController.php
│   │   │   └── Student/          # Controller Portal Siswa & Wali Murid
│   │   ├── Middleware/           # Middleware kustom (HandleInertiaRequests, RoleMiddleware)
│   │   └── Requests/             # Form Request Validation untuk validasi input yang ketat
│   ├── Models/                   # Eloquent Models & Relasi
│   ├── Policies/                 # Otorisasi per model (PostPolicy, GradePolicy, dll.)
│   └── Services/                 # Helper & third-party service (PDFGenerator, ExcelExporter)
│
├── database/
│   ├── factories/                # Factory untuk mock data otomatis
│   ├── migrations/               # Skema tabel database terstruktur
│   └── seeders/                  # Seeder data awal (Super Admin, Data Sekolah, Rombel, Dummy Berita)
│
├── docs/                         # Seluruh dokumentasi teknis & deployment
│   ├── ARCHITECTURE.md
│   ├── DATABASE_SCHEMA.md
│   ├── DEPLOYMENT_GUIDE.md
│   ├── PRD_AND_FEATURES.md
│   ├── ROADMAP_AND_MILESTONES.md
│   └── THEME_SYSTEM.md           # Arsitektur sistem tema modular (WordPress-style)
│
├── resources/
│   ├── css/
│   │   └── app.css               # Konfigurasi Tailwind CSS v4 (@source '../../themes')
│   └── js/
│       ├── components/           # Komponen UI inti & Shadcn/Reka primitives
│       ├── lib/
│       │   └── themeLoader.ts    # Dynamic Theme Engine Resolver
│       └── pages/
│           ├── public/           # Delegator Runner (Meneruskan ke tema aktif)
│           ├── admin/            # Dashboard & Manajemen Konten/Akademik
│           └── student/          # Portal Siswa & Wali Murid
│
├── themes/                       # Paket Tema Modular Ekstensibel (Root Level)
│   ├── common/                   # Komponen bersama (ThemePageMissing / Template 404)
│   └── default/                  # Tema Bawaan Sistem (Akademia Emerald)
│       ├── theme.json            # Manifest & spesifikasi tema
│       ├── layouts/              # Layout artboard tema
│       └── pages/                # Halaman publik konkret tema default
│   │   │   └── PublicLayout.vue         # Layout untuk Portal Depan Sekolah
│   │   ├── Pages/
│   │   │   ├── Admin/            # Halaman Dashboard Admin & Pengelolaan
│   │   │   ├── Auth/             # Halaman Login, Register, Forgot Password
│   │   │   ├── Public/           # Halaman Depan (Home, Profil, Berita, Agenda, PPDB)
│   │   │   └── Student/          # Halaman Portal Siswa (Jadwal, Nilai, Presensi, Tagihan)
│   │   ├── app.js                # Inisialisasi Inertia & Vue 3
│   │   └── bootstrap.js          # Inisialisasi Axios
│
└── routes/
    ├── web.php                   # Rute Portal Publik & Halaman Umum
    ├── admin.php                 # Rute Dashboard Admin, Operator, & Guru (Terotentikasi)
    ├── student.php               # Rute Portal Siswa & Wali Murid
    └── auth.php                  # Rute Autentikasi (Breeze)
```

---

## 3. Konvensi Koding & Best Practices

### A. Backend (Laravel)
1. **Validasi Request:**
   Gunakan kelas `FormRequest` khusus di `app/Http/Requests` daripada menulis validasi manual di dalam controller:
   ```php
   // Benar
   public function store(StorePPDBRequest $request, RegisterPPDBAction $action) { ... }
   ```
2. **Keamanan & Otorisasi:**
   * Jangan gunakan ID mentah tanpa otorisasi. Gunakan Laravel Policy untuk mencegah celah *Insecure Direct Object Reference* (IDOR):
     ```php
     $this->authorize('update', $post);
     ```
   * Lindungi rute dengan role middleware dari `spatie/laravel-permission`:
     ```php
     Route::middleware(['auth', 'role:super-admin|operator'])->group(...);
     ```
3. **Database Transactions:**
   Gunakan `DB::transaction()` untuk operasi yang mengubah lebih dari satu tabel terkait (seperti pendaftaran PPDB + pembuatan akun user + dokumen).

### B. Frontend (Vue 3 + TypeScript + Inertia v3)
1. **Composition API, TypeScript & `<script setup lang="ts">`:**
   Semua komponen Vue menggunakan format modern `<script setup lang="ts">` dengan TypeScript dan komponen UI berbasis **Reka UI (`shadcn-vue`)** + **Tailwind CSS v4**.
2. **Type-safe Routing (Laravel Wayfinder):**
   Menggunakan `laravel/wayfinder` & `@laravel/vite-plugin-wayfinder` untuk memanggil rute Laravel secara type-safe langsung dari komponen Vue/TypeScript.
3. **Prop Typing:**
   Semua props wajib didefinisikan dengan tipe TypeScript yang jelas:
   ```vue
   <script setup lang="ts">
   defineProps<{
     title: string;
     posts?: { data: Array<Record<string, unknown>> };
   }>();
   </script>
   ```
4. **Asset Handling:**
   Gunakan alias `@/` atau import Vite agar aset gambar teroptimasi saat dibundel via `npm run build` (`vp build`).

---

## 4. Strategi Pengaturan Dinamis (CMS Settings)
Sistem memiliki modul `Setting` yang otomatis dibagikan ke Inertia melalui middleware `HandleInertiaRequests.php`:
* Pengaturan seperti `school_name`, `school_logo`, `school_phone`, `school_email`, dan `primary_color` selalu tersedia di komponen Vue tanpa perlu di-fetch ulang per halaman.
* Warna tema sekolah dikonfigurasi melalui CSS variables yang dihubungkan ke konfigurasi Tailwind, sehingga admin sekolah dapat mengubah palet warna sekolah hanya dari dashboard tanpa edit kode.
