# Skema Database (Database Schema Design)
## Sistem Informasi & Website Sekolah (SIM Sekolah)

Dokumen ini menjelaskan rancangan tabel, relasi antar tabel (*Foreign Keys*), tipe data, dan indeks untuk sistem database MySQL/MariaDB.

---

## 1. Diagram Konseptual Relasi (ERD)

```mermaid
erDiagram
    USERS ||--o{ ROLE_USER : has
    USERS ||--o| STUDENTS : profile
    USERS ||--o| TEACHERS : profile
    
    ACADEMIC_YEARS ||--o{ CLASSES : contains
    CLASSES ||--o{ CLASS_STUDENT : enrolls
    STUDENTS ||--o{ CLASS_STUDENT : enrolled_in
    
    CLASSES ||--o{ SCHEDULES : has
    SUBJECTS ||--o{ SCHEDULES : taught_in
    TEACHERS ||--o{ SCHEDULES : instructs
    
    CLASSES ||--o{ ATTENDANCES : recorded_in
    STUDENTS ||--o{ ATTENDANCES : attendance_of
    
    SUBJECTS ||--o{ GRADES : graded_for
    STUDENTS ||--o{ GRADES : earned_by
    ACADEMIC_YEARS ||--o{ GRADES : period
    
    STUDENTS ||--o{ INVOICES : billed_to
    INVOICES ||--o{ PAYMENTS : pays
    
    PPDB_WAVES ||--o{ PPDB_REGISTRATIONS : applies_in
    PPDB_REGISTRATIONS ||--o{ PPDB_DOCUMENTS : submits
    
    CATEGORIES ||--o{ POSTS : categorized_under
    USERS ||--o{ POSTS : authored_by
```

---

## 2. Rincian Tabel Database

### A. Autentikasi & Pengguna

#### 1. `users`
Menyimpan kredensial semua pengguna sistem.
```sql
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    username VARCHAR(100) UNIQUE NULL,
    phone VARCHAR(30) UNIQUE NULL,
    password VARCHAR(255) NOT NULL,
    avatar_url VARCHAR(255) NULL,
    is_active BOOLEAN DEFAULT TRUE,
    last_login_at TIMESTAMP NULL,
    email_verified_at TIMESTAMP NULL,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

#### 2. `roles`, `permissions`, `model_has_roles`, dll. (Spatie Permission)
Menggunakan struktur standar `spatie/laravel-permission` untuk fleksibilitas RBAC:
* `roles` (`id`, `name`, `guard_name`)
* `permissions` (`id`, `name`, `guard_name`)
* `model_has_roles`, `role_has_permissions`, `model_has_permissions`

---

### B. Portal Publik & CMS

#### 3. `settings`
Menyimpan konfigurasi identitas sekolah dan variabel sistem global (Key-Value pair).
```sql
CREATE TABLE settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    key_name VARCHAR(100) UNIQUE NOT NULL,
    value LONGTEXT NULL,
    group_name VARCHAR(50) DEFAULT 'general', -- general, contact, social, branding, ppdb
    input_type VARCHAR(50) DEFAULT 'text',    -- text, textarea, file, boolean, select
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

#### 4. `categories` & `tags`
Kategori untuk berita, pengumuman, dan materi publikasi.
```sql
CREATE TABLE categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) UNIQUE NOT NULL,
    type VARCHAR(50) DEFAULT 'post', -- post, gallery, download
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

#### 5. `posts`
Artikel, berita, opini, dan pengumuman resmi.
```sql
CREATE TABLE posts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    thumbnail VARCHAR(255) NULL,
    excerpt TEXT NULL,
    content LONGTEXT NOT NULL,
    type ENUM('news', 'announcement', 'achievement', 'page') DEFAULT 'news',
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    views_count INT UNSIGNED DEFAULT 0,
    published_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);
```

#### 6. `banners`
Slider/carousel di halaman depan.
```sql
CREATE TABLE banners (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    subtitle VARCHAR(255) NULL,
    image_path VARCHAR(255) NOT NULL,
    button_text VARCHAR(100) NULL,
    button_link VARCHAR(255) NULL,
    order_index INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

#### 7. `galleries` & `gallery_items`
Album dokumentasi foto dan video.
```sql
CREATE TABLE galleries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    cover_image VARCHAR(255) NULL,
    description TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);

CREATE TABLE gallery_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    gallery_id BIGINT UNSIGNED NOT NULL,
    type ENUM('photo', 'video') DEFAULT 'photo',
    file_path VARCHAR(255) NULL,
    video_url VARCHAR(255) NULL,
    caption VARCHAR(255) NULL,
    order_index INT DEFAULT 0,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (gallery_id) REFERENCES galleries(id) ON DELETE CASCADE
);
```

#### 8. `public_downloads`
Pusat unduhan dokumen publik.
```sql
CREATE TABLE public_downloads (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_size VARCHAR(50) NULL,
    download_count INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

#### 9. `feedback_messages`
Buku tamu, kontak masuk, dan aspirasi/pengaduan masyarakat.
```sql
CREATE TABLE feedback_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ticket_number VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('guestbook', 'contact', 'complaint', 'suggestion') DEFAULT 'contact',
    status ENUM('unread', 'read', 'responded', 'closed') DEFAULT 'unread',
    admin_response TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

---

### C. Modul PPDB Online (Penerimaan Siswa Baru)

#### 10. `ppdb_waves`
Gelombang pendaftaran PPDB.
```sql
CREATE TABLE ppdb_waves (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL, -- Contoh: Gelombang 1 - Jalur Prestasi
    academic_year VARCHAR(50) NOT NULL, -- 2025/2026
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    announcement_date DATE NOT NULL,
    quota INT UNSIGNED DEFAULT 100,
    is_active BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

#### 11. `ppdb_registrations`
Data formulir pendaftaran calon siswa.
```sql
CREATE TABLE ppdb_registrations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    wave_id BIGINT UNSIGNED NOT NULL,
    registration_number VARCHAR(50) UNIQUE NOT NULL, -- Misal: PPDB-2025-0001
    entry_track ENUM('zonasi', 'prestasi', 'afirmasi', 'mutasi') NOT NULL,
    
    -- Data Pribadi
    full_name VARCHAR(255) NOT NULL,
    nisn VARCHAR(20) NOT NULL,
    nik VARCHAR(20) NOT NULL,
    gender ENUM('L', 'P') NOT NULL,
    birth_place VARCHAR(100) NOT NULL,
    birth_date DATE NOT NULL,
    religion VARCHAR(50) NOT NULL,
    address TEXT NOT NULL,
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    distance_to_school DECIMAL(8, 2) NULL, -- Dalam meter
    
    -- Data Asal Sekolah
    previous_school_name VARCHAR(200) NOT NULL,
    previous_school_npsn VARCHAR(20) NULL,
    average_report_score DECIMAL(5, 2) NULL,
    
    -- Data Orang Tua / Wali
    father_name VARCHAR(150) NULL,
    father_job VARCHAR(100) NULL,
    mother_name VARCHAR(150) NULL,
    mother_job VARCHAR(100) NULL,
    parent_phone VARCHAR(30) NOT NULL,
    
    -- Status Seleksi
    status ENUM('pending', 'verified', 'passed', 'reserve', 'rejected') DEFAULT 'pending',
    final_score DECIMAL(6, 2) DEFAULT 0,
    verification_notes TEXT NULL,
    verified_by BIGINT UNSIGNED NULL,
    verified_at TIMESTAMP NULL,
    
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (wave_id) REFERENCES ppdb_waves(id) ON DELETE RESTRICT,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
);
```

#### 12. `ppdb_documents`
Berkas unggahan calon siswa (KK, Akta, Ijazah, Rapor, Sertifikat).
```sql
CREATE TABLE ppdb_documents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registration_id BIGINT UNSIGNED NOT NULL,
    document_type VARCHAR(100) NOT NULL, -- kk, akta, ijazah, rapor, sertifikat
    file_path VARCHAR(255) NOT NULL,
    is_valid BOOLEAN DEFAULT FALSE,
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (registration_id) REFERENCES ppdb_registrations(id) ON DELETE CASCADE
);
```

---

### D. Modul Data Induk & Akademik (SIAKAD)

#### 13. `academic_years`
Tahun ajaran dan semester aktif.
```sql
CREATE TABLE academic_years (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL, -- 2025/2026
    semester ENUM('ganjil', 'genap') NOT NULL,
    is_active BOOLEAN DEFAULT FALSE,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

#### 14. `teachers`
Profil lengkap guru dan staf kependidikan.
```sql
CREATE TABLE teachers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    nip VARCHAR(50) UNIQUE NULL,
    nuptk VARCHAR(50) UNIQUE NULL,
    gender ENUM('L', 'P') NOT NULL,
    birth_place VARCHAR(100) NULL,
    birth_date DATE NULL,
    phone VARCHAR(30) NULL,
    address TEXT NULL,
    education_level VARCHAR(50) NULL, -- S1, S2, D3
    major VARCHAR(100) NULL,
    employment_status ENUM('PNS', 'PPPK', 'GTT', 'Yayasan', 'Staf') DEFAULT 'GTT',
    bio TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

#### 15. `students`
Profil data induk siswa aktif.
```sql
CREATE TABLE students (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    nis VARCHAR(30) UNIQUE NOT NULL,
    nisn VARCHAR(30) UNIQUE NOT NULL,
    nik VARCHAR(30) UNIQUE NULL,
    gender ENUM('L', 'P') NOT NULL,
    birth_place VARCHAR(100) NOT NULL,
    birth_date DATE NOT NULL,
    religion VARCHAR(50) NOT NULL,
    address TEXT NULL,
    parent_name VARCHAR(150) NULL,
    parent_phone VARCHAR(30) NULL,
    status ENUM('aktif', 'lulus', 'mutasi', 'drop_out') DEFAULT 'aktif',
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

#### 16. `classes` (Rombel / Rombongan Belajar)
```sql
CREATE TABLE classes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    academic_year_id BIGINT UNSIGNED NOT NULL,
    homeroom_teacher_id BIGINT UNSIGNED NULL, -- Wali Kelas
    grade_level VARCHAR(20) NOT NULL,         -- 7, 8, 9 atau 10, 11, 12
    name VARCHAR(100) NOT NULL,                -- VII-A, X-RPL 1
    major VARCHAR(100) NULL,                   -- IPA, IPS, RPL, Umum
    capacity INT UNSIGNED DEFAULT 36,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE CASCADE,
    FOREIGN KEY (homeroom_teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
);
```

#### 17. `class_student`
Pivot tabel keanggotaan siswa di kelas per tahun ajaran.
```sql
CREATE TABLE class_student (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id BIGINT UNSIGNED NOT NULL,
    student_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE (class_id, student_id),
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);
```

#### 18. `subjects` (Mata Pelajaran)
```sql
CREATE TABLE subjects (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(150) NOT NULL,
    group_type ENUM('wajib', 'pilihan', 'muatan_lokal') DEFAULT 'wajib',
    passing_grade DECIMAL(5, 2) DEFAULT 75.00, -- KKM / Nilai Ketuntasan
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

#### 19. `schedules` (Jadwal Pelajaran)
```sql
CREATE TABLE schedules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id BIGINT UNSIGNED NOT NULL,
    subject_id BIGINT UNSIGNED NOT NULL,
    teacher_id BIGINT UNSIGNED NOT NULL,
    day_of_week ENUM('senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
);
```

#### 20. `attendances` (Presensi Harian Siswa)
```sql
CREATE TABLE attendances (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id BIGINT UNSIGNED NOT NULL,
    student_id BIGINT UNSIGNED NOT NULL,
    date DATE NOT NULL,
    status ENUM('hadir', 'sakit', 'izin', 'alpa') NOT NULL,
    notes VARCHAR(255) NULL,
    recorded_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE (student_id, date),
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
);
```

#### 21. `grades` (Penilaian Akademik)
```sql
CREATE TABLE grades (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    academic_year_id BIGINT UNSIGNED NOT NULL,
    class_id BIGINT UNSIGNED NOT NULL,
    student_id BIGINT UNSIGNED NOT NULL,
    subject_id BIGINT UNSIGNED NOT NULL,
    teacher_id BIGINT UNSIGNED NOT NULL,
    score_assignment DECIMAL(5, 2) DEFAULT 0, -- Nilai Tugas / Formatif
    score_midterm DECIMAL(5, 2) DEFAULT 0,    -- Nilai UTS / PTS
    score_final DECIMAL(5, 2) DEFAULT 0,      -- Nilai UAS / PAS
    final_score DECIMAL(5, 2) DEFAULT 0,      -- Rata-rata terbobot
    letter_grade VARCHAR(5) DEFAULT 'C',      -- A, B, C, D
    competency_note TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE (academic_year_id, class_id, student_id, subject_id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
);
```

---

### E. Modul Keuangan / SPP Sederhana

#### 22. `invoices` (Tagihan Pembayaran Siswa)
```sql
CREATE TABLE invoices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id BIGINT UNSIGNED NOT NULL,
    invoice_number VARCHAR(50) UNIQUE NOT NULL, -- INV-2025-00123
    title VARCHAR(200) NOT NULL,                -- SPP Bulan September 2025
    type ENUM('spp', 'gedung', 'seragam', 'kegiatan', 'lainnya') DEFAULT 'spp',
    amount DECIMAL(12, 2) NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('unpaid', 'pending_verification', 'paid', 'canceled') DEFAULT 'unpaid',
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);
```

#### 23. `payments` (Riwayat Transaksi Pembayaran)
```sql
CREATE TABLE payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id BIGINT UNSIGNED NOT NULL,
    payment_number VARCHAR(50) UNIQUE NOT NULL,
    payment_method ENUM('cash', 'bank_transfer', 'qris_static') DEFAULT 'qris_static',
    amount_paid DECIMAL(12, 2) NOT NULL,
    payment_proof_path VARCHAR(255) NULL, -- Bukti transfer
    paid_at TIMESTAMP NOT NULL,
    verified_by BIGINT UNSIGNED NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
);
```
