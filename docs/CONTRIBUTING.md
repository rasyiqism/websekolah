# Panduan Kontribusi (Contributing Guide)
## Sistem Informasi & Website Sekolah Open Source (SIM Sekolah)

Terima kasih atas ketertarikan Anda untuk berkontribusi pada proyek open source ini! Dokumen ini memuat panduan standar bagi kontributor agar pull request (PR) dan issue dapat ditinjau dan digabungkan secara cepat dan rapi.

---

## 1. Aturan Dasar & Kode Etik
* Bertutur kata dengan sopan, ramah, dan konstruktif dalam diskusi issue maupun pull request.
* Hormati privasi dan jangan pernah menyertakan data asli sekolah atau data pribadi (PII) ke dalam kode atau data seeder.
* Semua kontribusi berada di bawah lisensi open source **MIT License**.

---

## 2. Cara Berkontribusi

### A. Melaporkan Bug (Bug Report)
Sebelum membuka issue baru:
1. Pastikan issue tersebut belum pernah dilaporkan dengan mencari di daftar issue yang ada.
2. Buat issue dengan informasi jelas:
   * **Deskripsi:** Apa yang terjadi dan apa yang seharusnya terjadi.
   * **Langkah Reproduksi:** Langkah langkah terperinci untuk memicu bug tersebut.
   * **Lingkungan Sistem:** Versi PHP, versi Node.js/NPM, jenis webserver (Nginx/Apache/cPanel), dan sistem operasi.
   * **Tangkapan Layar / Log:** Sertakan screenshot atau cuplikan error log dari `storage/logs/laravel.log`.

### B. Mengajukan Fitur Baru (Feature Request)
1. Buka issue dengan label `enhancement`.
2. Jelaskan use-case nyata: Mengapa fitur ini dibutuhkan oleh pihak sekolah, guru, atau siswa?
3. Sertakan referensi atau mock-up tampilan jika terkait antarmuka pengguna (UI).

---

## 3. Alur Pengembangan Lokal (Local Development Workflow)

1. **Fork Repositori:**
   Fork proyek ini ke akun GitHub pribadi Anda, lalu kloning ke mesin lokal:
   ```bash
   git clone https://github.com/username-anda/sim-sekolah.git
   cd sim-sekolah
   ```

2. **Buat Branch Fitur Baru:**
   Gunakan format nama branch yang jelas:
   ```bash
   git checkout -b feat/nama-fitur
   # atau
   git checkout -b fix/deskripsi-perbaikan
   ```

3. **Instalasi Dependensi:**
   ```bash
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   php artisan migrate --seed
   ```

4. **Kompilasi Aset Frontend:**
   ```bash
   npm run dev
   ```

5. **Lakukan Perubahan & Uji Coba:**
   * Pastikan kode mematuhi standar PSR-12 (PHP) dan ESLint/Prettier (Vue/JS).
   * Pastikan tidak ada dependensi yang mengharuskan server Node.js aktif di lingkungan produksi (harus tetap kompatibel dengan hosting konvensional).

6. **Commit & Push:**
   Tulis pesan commit yang deskriptif menggunakan format Conventional Commits:
   ```bash
   git commit -m "feat(ppdb): tambah validasi jarak zonasi otomatis"
   git commit -m "fix(attendance): perbaiki filter tanggal rekap absensi kelas"
   git push origin feat/nama-fitur
   ```

7. **Buka Pull Request:**
   Buka PR ke branch `main` repositori utama. Jelaskan perubahan yang dilakukan dan tautkan nomor issue terkait (misal: `Fixes #12`).
