# Product Requirements Document (PRD) & Spesifikasi Fitur
## Sistem Informasi & Website Sekolah Open Source (SIM Sekolah)

Dokumen ini menjadi acuan utama seluruh fungsionalitas, user story, dan aturan bisnis (*business rules*) agar pengembangan sistem terarah dan tidak ada fitur yang terlewat.

---

## 1. Visi & Tujuan Produk
* **Tujuan Utama:** Menyediakan platform website sekolah terintegrasi yang mencakup portal publik, PPDB online, dan sistem manajemen akademik (SIAKAD) sederhana yang siap pakai, mudah dikustomisasi, dan dapat dideploy di hosting murah (shared hosting cPanel) maupun server VPS.
* **Target Pengguna:** 
  - SD, SMP, SMA, SMK (Kemendikdasmen) maupun RA, MI, MTs, MA (Kemenag), baik negeri maupun swasta.
  - Komunitas pengembang open source yang ingin memodifikasi atau memperluas fiturnya.
* **Posisi dalam Ekosistem Aplikasi Pemerintah:**
  SIM Sekolah dirancang sebagai **pelengkap** (*companion portal*), bukan pengganti aplikasi wajib pemerintah:
  - **Kemendikdasmen:** Dapodik, e-Rapor, ARKAS (dana BOSP), Rumah Pendidikan (Ruang GTK/Sekolah/Murid), Rapor Pendidikan.
  - **Kemenag:** EMIS 4.0, RDM (Rapor Digital Madrasah), SIMPATIKA, EDM & e-RKAM, PDUM, E-Learning Madrasah.
  - SIM Sekolah berfokus pada layanan yang tidak disediakan oleh platform pemerintah: **Website Profil & Humas**, **PPDB Online Mandiri**, **Presensi & Komunikasi Harian Orang Tua**, **Keuangan Non-BOS (SPP/Komite/Seragam)**, serta **Portal Tautan Terpadu (*App Launcher*)**.

---

## 2. Aktor & Hak Akses (Role-Based Access Control)

| Role | Deskripsi Singkat | Lingkup Hak Akses |
| :--- | :--- | :--- |
| **Super Admin** | Kepala Bagian IT / Webmaster | Akses penuh: manajemen user, konfigurasi sistem, backup data, log aktivitas. |
| **Operator / Humas** | Tim Publikasi & Konten | Manajemen berita, pengumuman, agenda, galeri, slider, profil sekolah, dan pesan masuk. |
| **Panitia PPDB** | Tim Seleksi Siswa Baru | Verifikasi berkas calon siswa, scoring/seleksi, penetapan kelulusan, ekspor data PPDB. |
| **Guru / Pengajar** | Tenaga Pendidik | Input nilai, presensi kelas, jadwal mengajar, materi & catatan siswa perwalian. |
| **Wali Kelas** | Guru dengan tugas tambahan | Rekapitulasi presensi kelas, rekap nilai, cetak rapor kelas bimbingannya. |
| **Siswa** | Siswa aktif sekolah | Melihat jadwal pelajaran, riwayat absensi, transkrip nilai/rapor, dan status SPP. |
| **Orang Tua / Wali** | Orang tua dari siswa aktif | Memantau perkembangan akademik anak, riwayat absensi, catatan BK, dan tagihan SPP. |
| **Calon Siswa (PPDB)** | Pendaftar akun baru PPDB | Mengisi formulir, mengunggah berkas persyaratan, cetak bukti daftar, cek kelulusan. |

---

## 3. Rincian Modul & Fitur

### MODUL 1: Portal Publik (Public Website)
1. **Beranda (Home):**
   * **Hero Section:** Slider/carousel banner pengumuman dengan CTA (*Call to Action* ke pendaftaran PPDB atau berita penting).
   * **Sambutan Kepala Sekolah:** Foto, nama lengkap, NIP/Gelar, dan kutipan sambutan resmi.
   * **Statistik Cepat (*Counter*):** Jumlah siswa aktif, total guru & staf kependidikan, ruang kelas/laboratorium, dan jumlah prestasi.
   * **Sorotan Prestasi:** Daftar prestasi siswa/sekolah tingkat kabupaten, provinsi, nasional, dan internasional.
   * **Berita & Pengumuman Terbaru:** 3-6 artikel terupdate dengan tag dan tanggal.
   * **Agenda Mendatang:** Kalender mini acara sekolah terdekat (ujian, libur, event olahraga).
   * **Testimoni & Alumni:** Cerita sukses lulusan sekolah.
   * **Footer Terpadu:** Informasi kontak resmi, alamat peta Google Maps, jam kerja, link medsos resmi, dan tautan cepat.

2. **Profil Sekolah (About Us):**
   * Halaman Visi, Misi, dan Tujuan Jangka Pendek & Panjang.
   * Sejarah Pendirian Sekolah dan Akreditasi (status nilai BAN-S/M).
   * Struktur Organisasi (bagan hierarki pimpinan dan komite sekolah).
   * Direktori Guru & Tenaga Kependidikan (foto, nama, mata pelajaran yang diampu, riwayat pendidikan).
   * Fasilitas & Sarana Prasarana (perpustakaan, lab komputer, lab IPA, lapangan olahraga, UKS, masjid/tempat ibadah).
   * Ekstrakurikuler (Pramuka, OSIS, Paskibra, PMR, Olahraga, Seni, IT Club, dll.).

3. **Kanal Informasi & Publikasi (Media & News):**
   * **Katalog Berita/Artikel:** Berisi kategori (Akademik, Kesiswaan, Opini, Prestasi), pencarian, filter tanggal, dan pagination.
   * **Detail Berita:** Gambar utama, konten WYSIWYG, author, share to social media (WhatsApp, FB, X), artikel terkait.
   * **Agenda Kegiatan:** Daftar kegiatan sekolah masa lalu dan yang akan datang.
   * **Galeri:**
     - Galeri Foto per album kegiatan.
     - Galeri Video (embed YouTube kegiatan resmi sekolah).
   * **Unduhan Publik (Download Center):** Berkas dokumen publik (Brosur sekolah, Kalender Pendidikan resmi, SOP, Surat Edaran).

4. **Kontak & Layanan Publik:**
   * Formulir Buku Tamu / Hubungi Kami dengan validasi anti-spam (Honeypot atau Captcha sederhana).
   * Formulir Pengaduan / Aspirasi Publik (Whistleblowing sederhana) dengan nomor tiket pelacakan.
   * Peta Interaktif & Petunjuk Arah Google Maps.

---

### MODUL 2: PPDB Online (Penerimaan Peserta Didik Baru)
1. **Alur Pendaftar (Calon Siswa):**
   * **Registrasi Akun:** Menggunakan email/nomor WhatsApp dan password.
   * **Pilihan Jalur Pendaftaran:** Zonasi, Prestasi Akademik/Non-Akademik, Afirmasi/KIP, atau Perpindahan Tugas Orang Tua.
   * **Pengisian Biodata:**
     - Data Diri: NIK, NISN, Nama Lengkap, Tempat Tanggal Lahir, Jenis Kelamin, Agama, Alamat Lengkap + Titik Koordinat Rumah via **Peta Interaktif Gratis (Leaflet.js + OpenStreetMap)** untuk kalkulasi jarak zonasi otomatis.
     - Data Orang Tua/Wali: NIK Ayah/Ibu, Nama, Pekerjaan, Penghasilan Bulanan, Nomor HP.
     - Asal Sekolah: NPSN, Nama Sekolah Asal, Alamat Sekolah Asal.
     - Nilai Rapor / Prestasi: Input nilai rata-rata 5 semester terakhir.
   * **Unggah Dokumen:** Kartu Keluarga, Akta Kelahiran, Ijazah/SKL, Surat Keterangan Nilai Rapor, Sertifikat Prestasi (maksimal ukuran ditentukan, format PDF/JPG).
   * **Cetak Bukti Pendaftaran:** Menghasilkan PDF Kartu Peserta PPDB lengkap dengan QR Code verifikasi.
   * **Portal Pengumuman Mandiri:** Cek status seleksi (Menunggu Verifikasi, Berkas Diterima, Lolos Seleksi, Cadangan, Tidak Lolos).

2. **Alur Panitia PPDB (Back-office):**
   * Dashboard statistik pendaftar harian per jalur.
   * Verifikasi berkas (Valid / Perlu Perbaikan / Ditolak disertai catatan perbaikan).
   * Sistem scoring otomatis berdasarkan nilai rapor + bobot sertifikat + jarak zonasi.
   * Penetapan kuota dan pengumuman hasil seleksi (dapat dirilis serentak sesuai tanggal pengumuman).
   * Ekspor data lengkap pendaftar ke file Excel/CSV untuk pelaporan ke Dinas Pendidikan.
   * Fitur *Auto-Promote*: Konversi satu klik calon siswa yang diterima menjadi data Siswa Aktif di modul Akademik.

---

### MODUL 3: Manajemen Akademik (SIAKAD)
1. **Master Data Akademik:**
   * Tahun Ajaran (contoh: 2024/2025, 2025/2026) dengan status semester Aktif (Ganjil / Genap).
   * Jurusan / Peminatan (misal: IPA, IPS, RPL, TKJ, Akuntansi, atau Kurikulum Merdeka Fase E/F).
   * Tingkat Kelas (Kelas 7, 8, 9 atau 10, 11, 12).
   * Rombel / Rombongan Belajar (contoh: X-RPL 1, VII-A) beserta penunjukan Wali Kelas dan Ruang Belajar.
   * Mata Pelajaran (Kelompok Wajib, Pilihan, Muatan Lokal) dan penetapan Bobot KKM/Kriteria Ketercapaian Tujuan Pembelajaran (KKTP).
   * Jadwal Pelajaran per hari (Senin - Sabtu), jam ke-1 sampai selesai.

2. **Data Induk Siswa & Guru:**
   * Biodata Siswa: Riwayat kelas per tahun ajaran, status (Aktif, Lulus, Pindah, Drop Out).
   * Biodata Guru & Staf: NIP/NUPTK/NPK, status kepegawaian (PNS, PPPK, Honorer, Yayasan), mata pelajaran utama.
   * Import dan Export data massal via template Excel/CSV, termasuk **dukungan import dari format ekspor Dapodik (Kemendikdasmen) dan EMIS 4.0 (Kemenag)** agar operator tidak perlu input ulang.

3. **Presensi & Kehadiran:**
   * Guru atau Wali Kelas mencatat kehadiran harian per rombel (Hadir, Sakit, Izin, Alpa).
   * Dashboard persentase kehadiran per siswa, kelas, dan semester.
   * Laporan rekap presensi bulanan siap cetak PDF.

4. **Bimbingan Konseling (BK) & Poin Disiplin:**
   * Master Data Pelanggaran beserta bobot minus poin.
   * Master Data Prestasi beserta bobot plus poin.
   * Buku catatan kedisiplinan siswa (akumulasi skor poin).
   * Notifikasi/Surat Panggilan Orang Tua otomatis jika akumulasi poin pelanggaran melebihi batas toleransi.

5. **Penilaian & E-Rapor Sederhana:**
   * Input nilai per mata pelajaran oleh guru pengampu:
     - Nilai Tugas/Formatif
     - Nilai Penilaian Tengah Semester (PTS)
     - Nilai Penilaian Akhir Semester (PAS/PAT)
   * Kalkulasi nilai akhir otomatis dengan predikat (A, B, C, D) dan deskripsi capaian kompetensi.
   * Cetak Buku Rapor Siswa standar lembar PDF lengkap dengan tanda tangan Kepala Sekolah dan Wali Kelas.

---

### MODUL 4: Keuangan & Pembayaran SPP Sederhana (Non-BOS / QRIS Statis)
*(Catatan: Pengelolaan dana BOS/BOP resmi tetap menggunakan ARKAS atau e-RKAM; modul ini khusus untuk iuran internal/swasta seperti SPP, Komite, Seragam, dan Daftar Ulang tanpa biaya Payment Gateway pihak ketiga).*
1. **Master Tarif & Pos Pembayaran:**
   * Tagihan Rutin: SPP bulanan (Januari - Desember) per tingkat kelas.
   * Tagihan Non-Rutin: Uang Gedung/DSP, Uang Seragam, Biaya Kegiatan Ekstrakurikuler/Study Tour.
   * **QRIS Statis Sekolah & Rekening Bank:** Admin/Bendahara mengunggah gambar **QRIS Statis** resmi milik sekolah dan info rekening bank di Pengaturan Sekolah.
2. **Pencatatan Transaksi:**
   * Siswa/Orang Tua melihat gambar **QRIS Statis Sekolah**, melakukan pembayaran dari m-Banking/e-Wallet manapun, lalu mengunggah foto bukti pembayaran.
   * Petugas/Bendahara memverifikasi bukti pembayaran QRIS/transfer atau menginput pembayaran tunai.
   * **WhatsApp Click-to-Chat (`wa.me`):** Tombol kirim pengingat tagihan SPP jatuh tempo ke nomor WhatsApp orang tua dengan template pesan otomatis (tanpa perlu berlangganan WA Gateway).
   * Cetak Kuitansi / Tanda Terima Pembayaran otomatis.
3. **Laporan Keuangan:**
   * Rekapitulasi kas masuk harian/bulanan.
   * Daftar siswa dengan status tagihan menunggak (*tunggakan SPP*).

---

### MODUL 5: Manajemen Konten (CMS) & Pengaturan Web
1. **Identitas Sekolah:**
   * Nama Sekolah, NPSN, NSS, Bentuk Pendidikan.
   * Upload Logo Sekolah, Favicon, dan Stempel/Kop Surat digital resmi.
   * Tagline, Alamat, Email resmi, Nomor Telepon/WhatsApp Humas.
   * Akun Sosial Media (Facebook, Instagram, YouTube, TikTok).
2. **Kustomisasi Tema:**
   * Pemilihan warna aksen utama (Primary Color: misal Biru Laut, Hijau Madani, Merah Maroon) yang diaplikasikan ke seluruh antarmuka Tailwind.
3. **Pengaturan Modul, WhatsApp Click-to-Chat & App Launcher Ekosistem Pemerintah:**
   * Switch toggle aktif/nonaktif modul (misal: tutup sementara PPDB jika belum masanya, sembunyikan SPP jika tidak dibutuhkan).
   * **WhatsApp Click-to-Chat (`wa.me`):** Integrasi tombol WhatsApp instan di halaman kontak publik, verifikasi PPDB, presensi Alpa, dan pengingat tagihan SPP.
   * **App Launcher (*Portal Tautan Cepat*):** Daftar tautan terkurasi menuju layanan resmi sesuai naungan sekolah (RDM, E-Learning Madrasah, EMIS, SIMPATIKA, atau Dapodik, e-Rapor, Rumah Pendidikan, `belajar.id`).
   * **Integrasi API Pemerintah (*Coming Soon*):** Sinkronisasi API langsung ke Dapodik WebService / EMIS 4.0 / Kemenag ditandai *Coming Soon* karena memerlukan pengajuan akses resmi ke instansi terkait.
4. **Backup & System Maintenance:**
   * Fitur download backup database `.sql` satu klik dari panel dashboard admin.
   * Pembersihan cache aplikasi satu klik (`php artisan optimize:clear`).
