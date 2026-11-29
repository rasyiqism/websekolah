# SIM Sekolah (Sistem Informasi & Website Sekolah Open Source)

> **Platform Website Sekolah Terintegrasi & Siap Pakai**  
> Dibangun dengan **Laravel 13**, **Vue 3 (Inertia.js)**, dan **Tailwind CSS**. Didesain agar fleksibel untuk sekolah (SD/SMP/SMA/SMK) serta **100% ramah hosting konvensional (Shared Hosting / cPanel)** maupun server VPS.

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![Laravel](https://img.shields.io/badge/Laravel-13.x-red.svg)](https://laravel.com)
[![Vue](https://img.shields.io/badge/Vue-3.x-green.svg)](https://vuejs.org)
[![Inertia.js](https://img.shields.io/badge/Inertia.js-CSR-purple.svg)](https://inertiajs.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind-CSS-38bdf8.svg)](https://tailwindcss.com)

---

## 🌟 Fitur Utama

1. **Portal Publik & Web Profil Sekolah:**
   * Beranda dinamis (Hero carousel, sambutan kepala sekolah, statistik, berita, prestasi, testimoni).
   * Profil sekolah lengkap (Visi-Misi, sejarah, sarana prasarana, direktori guru, ekstrakurikuler).
   * Kanal publikasi berita, artikel, agenda kegiatan, galeri foto & video, serta unduhan dokumen publik.
   * Buku tamu, formulir kontak, dan saluran pengaduan/aspirasi warga sekolah.
2. **Portal PPDB Online (Penerimaan Siswa Baru):**
   * Formulir pendaftaran publik tanpa perlu registrasi akun mandiri, input biodata terpadu, titik koordinat zonasi, dan unggah berkas persyaratan.
   * Cek status kelulusan & cetak bukti pendaftaran langsung melalui Nomor Pendaftaran dan NISN.
   * Panel verifikasi berkas panitia, kalkulasi skor seleksi, penetapan kelulusan, dan ekspor data Excel/CSV.
   * Konversi otomatis calon siswa yang diterima menjadi siswa aktif (*Auto-enroll*).
3. **Sistem Informasi Akademik (SIAKAD Sederhana):**
   * Master data tahun ajaran, kelas/rombel, mata pelajaran, dan jadwal pelajaran.
   * Data induk siswa dan guru beserta impor/ekspor Excel/CSV format Dapodik & EMIS 4.0.
   * Pencatatan presensi harian kelas (Hadir, Sakit, Izin, Alpa) dan rekap bulanan.
   * Catatan kedisiplinan & prestasi (BK) serta Portal Siswa/Orang Tua.
   * *Catatan:* Penilaian & rapor resmi tetap menggunakan aplikasi pemerintah (**e-Rapor** Kemendikdasmen / **RDM** Kemenag).
4. **Modul Keuangan & SPP Sederhana:**
   * Pembuatan tagihan rutin (SPP bulanan) dan non-rutin massal.
   * Pembayaran **QRIS Statis** / transfer bank di Portal Siswa beserta verifikasi bendahara & cetak kuitansi.
   * Laporan kas masuk, pengingat WhatsApp, dan rekapitulasi tunggakan siswa.
5. **CMS, Tema Ganda, App Launcher & Pengaturan Sekolah:**
   * Dukungan multi-tema publik (**Default / Tunas Editorial** dan **Modern Academy / Akademia Nusantara**) serta aktivasi modul publik.
   * Kustomisasi nama sekolah, logo, favicon, kop surat, kontak, dan sosial media langsung dari panel admin.
   * **Sinergi Ekosistem Pemerintah:** Dirancang melengkapi platform resmi **Kemendikdasmen** (Dapodik, e-Rapor, ARKAS, Rumah Pendidikan) dan **Kemenag** (EMIS 4.0, RDM, SIMPATIKA, e-RKAM, E-Learning Madrasah) melalui *App Launcher* & dukungan impor data Dapodik/EMIS.
   * Multi-Role & Permissions (`Super Admin`, `Operator/Humas`, `Panitia PPDB`, `Guru`, `Wali Kelas`, `Siswa`, `Orang Tua`) — seluruh akun dikelola internal tanpa registrasi publik.

---

## 📚 Dokumentasi Lengkap

Seluruh dokumen perancangan dan arsitektur telah disiapkan di dalam folder [`docs/`](file:///media/rasyiqi/7653717A1C07B131/web%20sekolah/docs):

* 📋 [**Product Requirements Document & Spesifikasi Fitur**](file:///media/rasyiqi/7653717A1C07B131/web%20sekolah/docs/PRD_AND_FEATURES.md)
* 🗄️ [**Rancangan Skema Database (ERD & Tabel)**](file:///media/rasyiqi/7653717A1C07B131/web%20sekolah/docs/DATABASE_SCHEMA.md)
* 🏛️ [**Arsitektur & Konvensi Proyek**](file:///media/rasyiqi/7653717A1C07B131/web%20sekolah/docs/ARCHITECTURE.md)
* 🚀 [**Panduan Deployment (Shared Hosting cPanel & VPS)**](file:///media/rasyiqi/7653717A1C07B131/web%20sekolah/docs/DEPLOYMENT_GUIDE.md)
* 🗺️ [**Roadmap & Checklist Milestones**](file:///media/rasyiqi/7653717A1C07B131/web%20sekolah/docs/ROADMAP_AND_MILESTONES.md)
* 🤝 [**Panduan Kontribusi Open Source**](file:///media/rasyiqi/7653717A1C07B131/web%20sekolah/docs/CONTRIBUTING.md)

---

## 💻 Kebutuhan Sistem & Tech Stack Terbaru

Proyek ini dibangun menggunakan **Official Laravel 13 Vue Starter Kit** (`laravel/vue-starter-kit`):

* **Backend:** Laravel 13 (`^13.17`), Laravel Fortify (Auth & Passkeys), Laravel Wayfinder (Type-safe Routing), PHP **>= 8.3**
* **Frontend:** Vue 3.5+, TypeScript, Inertia.js v3 (Mode CSR — ramah shared hosting), Reka UI (`shadcn-vue`), Lucide Vue Icons, VueUse, Vue Sonner
* **Styling & Build:** Tailwind CSS v4.1+, Vite+ (`vp build` / `laravel-vite-plugin` v3)
* **Database:** MySQL 8.0+ / MariaDB 10.4+
* **Ekstensi PHP:** OpenSSL, PDO, Mbstring, Tokenizer, XML, Ctype, JSON, BCMath, GD
* **Composer:** >= 2.x
* **Node.js & NPM:** >= 22.x (Hanya dibutuhkan saat proses pengembangan / build aset lokal)

---

## ⚡ Instalasi Cepat (Pengembangan Lokal)

1. **Kloning Repositori:**
   ```bash
   git clone https://github.com/rasyiqism/websekolah.git
   cd websekolah
   ```

2. **Instal Dependensi PHP & Frontend:**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi Lingkungan:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *Buka file `.env` dan sesuaikan koneksi database Anda (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).*

4. **Jalankan Migrasi & Seeder Data Awal:**
   ```bash
   php artisan migrate --seed
   ```

5. **Hubungkan Storage Link:**
   ```bash
   php artisan storage:link
   ```

6. **Jalankan Aplikasi:**
   Buka dua terminal terpisah:
   ```bash
   # Terminal 1: Backend Server
   php artisan serve

   # Terminal 2: Vite Hot-Reload
   npm run dev
   ```
   Akses website melalui browser di `http://localhost:8000`.

---

## 🔐 Akun Bawaan (Default Seeder)

| Role | Email / Username | Password |
| :--- | :--- | :--- |
| **Super Admin** | `admin@sekolah.sch.id` | `password` |
| **Operator Humas** | `humas@sekolah.sch.id` | `password` |
| **Guru Pengajar** | `guru@sekolah.sch.id` | `password` |
| **Siswa Aktif** | `siswa@sekolah.sch.id` | `password` |

---

## 🛠️ Quality Gate (Husky & GitHub Actions)

* **Pre-commit (`.husky/pre-commit`)**: Menjalankan `./vendor/bin/pint --parallel --test` dan `npm run types:check`.
* **Pre-push (`.husky/pre-push`)**: Menjalankan `npm run build` dan `php artisan test tests/Feature/PrematureAuditFixesTest.php`.
* **GitHub Actions (`.github/workflows/tests.yml`)**: Otomatis menjalankan build frontend, Pint, TypeScript check (`vue-tsc`), dan feature tests pada setiap push ke `main` maupun pull request.

---

## 📄 Lisensi

Proyek ini dirilis di bawah lisensi [MIT License](LICENSE). Bebas digunakan, dimodifikasi, dan didistribusikan untuk keperluan sekolah negeri, swasta, yayasan, maupun komersial.
