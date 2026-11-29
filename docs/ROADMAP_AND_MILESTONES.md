# Roadmap & Milestones Pengembangan
## Sistem Informasi & Website Sekolah Open Source (SIM Sekolah)

Dokumen ini memuat tahapan implementasi bertahap (*phased milestones*) agar proses pengembangan sistem terstruktur, terukur, dan mudah dilacak hingga tahap siap rilis.

---

## 🎯 Ringkasan Fase

```mermaid
flowchart LR
    Fase1[Fase 1: Inisialisasi & Fondasi] --> Fase2[Fase 2: Portal Publik & CMS]
    Fase2 --> Fase3[Fase 3: Modul PPDB Online]
    Fase3 --> Fase4[Fase 4: Akademik & SIAKAD]
    Fase4 --> Fase5[Fase 5: Keuangan & SPP]
    Fase5 --> Fase6[Fase 6: Audit, Testing & Rilis Open Source]
```

---

## Rincian Checklist Per Fase

### 📌 Fase 1: Inisialisasi Proyek & Fondasi Sistem
Tujuan: Menyiapkan framework, starter kit, otorisasi peran, dan desain sistem dasar.
- [x] Inisialisasi proyek menggunakan **Official Laravel 13 Vue Starter Kit** (`laravel/vue-starter-kit`, mode non-SSR).
- [x] Konfigurasi Tailwind CSS v4, komponen Reka UI (`shadcn-vue`), `@lucide/vue`, dan palet warna tema sekolah.
- [x] Instalasi dan konfigurasi `spatie/laravel-permission`.
- [x] Pembuatan migrasi tabel dasar: `users`, `settings`, `roles`, `permissions`.
- [x] Pembuatan Seeder dasar:
  - Role: `super-admin`, `operator`, `panitia-ppdb`, `guru`, `wali-kelas`, `siswa`, `orang-tua`, `calon-siswa`.
  - Akun default Super Admin dan data identitas sekolah awal.
- [x] Setup Layout Dasar:
  - `PublicLayout.vue` (Header/Navbar, Footer, Mobile Drawer).
  - `AppLayout.vue` / `AppSidebar.vue` (Sidebar navigasi dinamis berdasarkan role, Topbar, User Menu).

---

### 📌 Fase 2: Portal Publik (Web Profil) & CMS Sekolah
Tujuan: Menyediakan website resmi sekolah yang informatif, menarik, dan mudah dikelola kontennya.
- [x] **Skema Database:** Tabel `posts`, `categories`, `banners`, `galleries`, `gallery_items`, `public_downloads`, `feedback_messages`.
- [x] **Modul Beranda Publik:**
  - Banner hero carousel dengan teks sambutan & tombol aksi.
  - Sambutan Kepala Sekolah dengan profil singkat.
  - Kartu statistik sekolah (jumlah siswa, guru, kelas, prestasi).
  - List berita & artikel terbaru dengan card modern.
- [x] **Halaman Profil Sekolah:**
  - Halaman Visi, Misi, dan Tujuan, Sarana Prasarana, dan Ekstrakurikuler.
- [x] **Kanal Media & Berita:**
  - Halaman daftar artikel dengan pencarian, filter kategori/jenis, dan pagination Inertia.
  - Halaman baca berita lengkap + artikel terkait.
  - Halaman Galeri Foto & Album Kegiatan.
  - Halaman Unduhan Dokumen Publik.
- [x] **Halaman Kontak & Aspirasi:**
  - Formulir buku tamu dan kirim pesan/pengaduan dengan nomor tiket.
- [x] **Panel Admin CMS:**
  - Manajemen Pengaturan Identitas Sekolah (Nama, NPSN, Akreditasi, Sambutan, Visi-Misi, Statistik).
  - CRUD Kategori & Berita/Pengumuman/Prestasi.
  - CRUD Banner Slider Beranda.
  - CRUD Galeri & Item Dokumentasi.
  - CRUD Berkas Unduhan Publik.
  - Inbox Pesan Masuk & Buku Tamu.

---

### 📌 Fase 3: Modul PPDB Online (Penerimaan Siswa Baru)
Tujuan: Digitalisasi proses pendaftaran siswa baru secara transparan dan efisien.
- [x] **Skema Database:** Tabel `ppdb_waves`, `ppdb_registrations`, `ppdb_documents`.
- [x] **Alur Calon Siswa (Publik):**
  - Halaman informasi jalur masuk, syarat, dan jadwal gelombang pendaftaran.
  - Formulir pendaftaran lengkap: Biodata diri, data orang tua, sekolah asal, pilihan jalur masuk, dan upload berkas persyaratan (KK, Akta, Rapor).
  - Halaman cek kelulusan mandiri & cetak kartu bukti pendaftaran.
- [x] **Alur Panitia PPDB (Admin):**
  - Manajemen gelombang PPDB (buka/tutup gelombang).
  - Tabel verifikasi berkas pendaftar, penetapan skor seleksi, dan status kelulusan.
  - Fitur ekspor data calon siswa ke format CSV.
  - Tombol aksi satu klik: *Konversi ke Siswa Aktif* (`enrollStudent`).

---

### 📌 Fase 4: Modul Akademik & SIAKAD Sederhana
Tujuan: Manajemen data induk sekolah, kelas, jadwal, presensi, dan penilaian.
- [x] **Skema Database:** Tabel `academic_years`, `teachers`, `students`, `classes`, `class_student`, `subjects`, `schedules`, `attendances`, `grades`.
- [x] **Master Data Manajemen:**
  - Pengelolaan Tahun Ajaran & Semester aktif.
  - Pengelolaan Data Induk Guru & Tenaga Kependidikan.
  - Pengelolaan Data Induk Siswa (Import & Export data massal + **format ekspor Dapodik / EMIS 4.0** via CSV).
  - Pengelolaan Tingkat Kelas & Rombongan Belajar (Rombel) + penunjukan Wali Kelas.
  - Pengelolaan Mata Pelajaran & penetapan nilai KKM.
  - Penyusunan Jadwal Pelajaran mingguan per kelas.
  - **App Launcher Ekosistem Pemerintah:** Menu tautan cepat ke RDM, e-Rapor, E-Learning Madrasah, EMIS, Dapodik, dan Rumah Pendidikan.
- [x] **Presensi Kehadiran:**
  - Antarmuka input presensi harian per kelas oleh Guru / Wali Kelas + tombol WA Click-to-Chat Orang Tua.
- [x] **Penilaian & E-Rapor:**
  - Input nilai tugas, PTS, dan PAS oleh guru pengampu mapel & kalkulasi otomatis nilai akhir + predikat.
- [x] **Portal Khusus Siswa & Orang Tua:**
  - Tampilan jadwal pelajaran, transkrip nilai, ringkasan rapor siap cetak, dan tagihan SPP.

---

### 📌 Fase 5: Modul Keuangan & SPP Sederhana (QRIS Statis + WA Click-to-Chat)
Tujuan: Pencatatan tagihan dan pembayaran iuran sekolah yang transparan tanpa biaya *payment gateway*.
- [x] **Skema Database:** Tabel `invoices`, `payments` (mendukung metode `qris_static`, `bank_transfer`, `cash`).
- [x] **Pengaturan QRIS Statis & Rekening:**
  - Upload gambar **QRIS Statis Sekolah** & informasi rekening bank di Pengaturan Sekolah.
- [x] **Manajemen Tagihan & Pembayaran:**
  - Generator tagihan massal SPP bulanan per kelas atau semua siswa aktif.
  - Siswa/Wali melihat QRIS Statis & mengunggah foto bukti pembayaran.
  - Verifikasi pembayaran oleh bendahara & pencatatan tunai.
  - Tombol **WhatsApp Click-to-Chat (`wa.me`)** pengingat tunggakan ke orang tua.
- [x] **Laporan Keuangan:**
  - Rekapitulasi kas masuk & total tunggakan siswa.

---

### 📌 Fase 6: Pengujian, Integrasi Ekosistem & Rilis Open Source
Tujuan: Memastikan kestabilan sistem, dokumentasi rapi, dan siap didistribusikan ke publik.
- [x] **Integrasi Ringan & Gratis:**
  - Peta Zonasi PPDB berbasis **Leaflet.js + OpenStreetMap** (tanpa API key berbayar).
  - Penandaan fitur **API Pemerintah (Dapodik/EMIS/Kemenag)** sebagai *Coming Soon* di halaman Integrasi Admin.
- [x] Audit Keamanan & Otorisasi:
  - Uji validasi input, sanitasi data XSS, dan perlindungan CSRF (`PublicPortalTest`, `PpdbFlowTest`).
  - Uji otorisasi RBAC & IDOR pada endpoint siswa, guru, keuangan, dan admin (`AdminAuthorizationAndIdorTest`).
- [x] Uji Kompatibilitas Hosting Konvensional:
  - Verifikasi build produksi Vite CSR (`npm run build`) tanpa ketergantungan runtime Node.js saat produksi.
- [x] Pembuatan Seeder Data Demo Lengkap:
  - Menghasilkan website demo yang langsung terlihat hidup dengan artikel, jadwal, contoh siswa/guru, PPDB, dan tagihan SPP.
- [x] Dokumentasi & Berkas Open Source:
  - Finalisasi file `README.md`, `LICENSE` (MIT), dan panduan instalasi/deployment (`docs/`).
  - Penyusunan template isu dan pull request untuk GitHub (`.github/ISSUE_TEMPLATE/`, `.github/pull_request_template.md`).
