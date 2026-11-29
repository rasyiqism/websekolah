# Panduan Deployment (Hosting Konvensional & VPS)
## Sistem Informasi & Website Sekolah (SIM Sekolah)

Panduan ini disusun secara langkah-demi-langkah agar sistem dapat dideploy dengan sukses di dua jenis lingkungan hosting:
1. **Shared Hosting (cPanel / DirectAdmin)** - Menggunakan interface web tanpa/dengan akses SSH.
2. **Virtual Private Server (VPS / Cloud Server)** - Menggunakan Ubuntu, Nginx, PHP-FPM, dan MariaDB.

---

## BAGIAN 1: Deployment di Shared Hosting (cPanel)

Shared hosting memiliki karakteristik: tidak ada root akses, web root utama umumnya adalah `public_html/`, dan versi Node.js tidak bisa berjalan terus-menerus. Berikut cara deploy yang aman dan stabil:

### Langkah 1: Persiapan di Komputer Lokal (*Development Machine*)
Sebelum mengunggah, kompilasi seluruh aset frontend dan siapkan dependensi:

1. **Build Aset Frontend (Vite):**
   ```bash
   npm run build
   ```
   Pastikan folder `public/build` berhasil terbuat dan berisi manifest serta file `.js` dan `.css`.

2. **Install Dependensi Composer untuk Produksi:**
   ```bash
   composer install --no-dev --optimize-autoloader
   ```

3. **Kompres File Proyek:**
   Kemas seluruh isi proyek menjadi file ZIP (misal: `sekolah-deploy.zip`), **tetapi KECUALIKAN** folder berikut agar ukuran file kecil:
   * ❌ `node_modules/` (TIDAK PERLU DIUNGGAH)
   * ❌ `.git/` (TIDAK PERLU DIUNGGAH)
   * ❌ `tests/`

---

### Langkah 2: Unggah dan Strukturisasi File di cPanel

1. Buka **cPanel File Manager**.
2. Buat folder baru di direktori utama akun Anda (sejajar dengan `public_html`), misalnya bernama:
   `/home/username/laravel_app/`
3. Unggah file `sekolah-deploy.zip` ke dalam folder `/home/username/laravel_app/`, lalu ekstrak di sana.
4. Masuk ke folder `/home/username/laravel_app/public/`:
   * Pilih semua file dan folder di dalamnya (`build/`, `index.php`, `.htaccess`, `favicon.ico`, `robots.txt`).
   * **Pindahkan (Move)** seluruh file tersebut ke dalam folder `/home/username/public_html/`.

---

### Langkah 3: Penyesuaian `public_html/index.php`

Buka file `/home/username/public_html/index.php` menggunakan fitur Code Editor di cPanel. Ubah bagian pemanggilan autoload dan bootstrap agar mengarah ke folder `laravel_app`:

```php
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Tentukan apakah aplikasi sedang dalam mode maintenance
if (file_exists($maintenance = __DIR__.'/../laravel_app/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Panggil Composer autoloader dari folder di luar public_html
require __DIR__.'/../laravel_app/vendor/autoload.php';

// Inisialisasi aplikasi Laravel
(require_once __DIR__.'/../laravel_app/bootstrap/app.php')
    ->handleRequest(Request::capture());
```

---

### Langkah 4: Konfigurasi Database & Environment (`.env`)

1. Di cPanel, buka menu **MySQL Database Wizard**:
   * Buat nama database baru (misal: `user_sekolah`).
   * Buat user database baru dan password yang kuat.
   * Berikan hak akses penuh (*ALL PRIVILEGES*) kepada user tersebut ke database.
2. Di File Manager, buka folder `/home/username/laravel_app/`:
   * Buat atau edit file `.env`:
     ```env
     APP_NAME="SMA Negeri 1 Harapan"
     APP_ENV=production
     APP_KEY=base64:GENERATE_KEY_DARI_LOKAL_ANDA=
     APP_DEBUG=false
     APP_URL=https://namasekolah.sch.id

     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=user_sekolah
     DB_USERNAME=user_dbuser
     DB_PASSWORD=PasswordDatabaseAnda

     FILESYSTEM_DISK=public
     ```
3. **Impor Database:**
   * Buka **phpMyAdmin** di cPanel.
   * Pilih database `user_sekolah`.
   * Klik tab **Import**, pilih file `.sql` hasil ekspor migrasi lokal, atau jalankan migrasi via terminal cPanel jika tersedia.

---

### Langkah 5: Storage Symlink & Izin Direktori

1. **Storage Symlink:**
   * Jika hosting memiliki fitur **Terminal cPanel**:
     ```bash
     cd /home/username/laravel_app
     php artisan storage:link
     ```
   * Jika **tidak ada terminal**:
     Buat cron job sementara satu kali jalan di cPanel:
     `ln -s /home/username/laravel_app/storage/app/public /home/username/public_html/storage`
     Atau akses route bantuan sementara yang memanggil `Artisan::call('storage:link')`.

2. **Izin Direktori (Permissions):**
   Pastikan folder berikut memiliki izin `755` atau `775` agar dapat ditulis oleh webserver:
   * `/home/username/laravel_app/storage/`
   * `/home/username/laravel_app/bootstrap/cache/`

---

## BAGIAN 2: Deployment di VPS (Ubuntu 22.04 / 24.04 LTS)

Deployment menggunakan VPS sangat direkomendasikan untuk performa maksimal dan otomatisasi Git.

### 1. Kebutuhan Server
* OS: Ubuntu 22.04 LTS / 24.04 LTS
* Web Server: Nginx
* Database: MariaDB / MySQL 8.0+
* PHP: PHP 8.3 atau 8.4 dengan ekstensi: `php-fpm`, `php-mysql`, `php-xml`, `php-mbstring`, `php-curl`, `php-zip`, `php-gd`, `php-bcmath`.

---

### 2. Kloning Repositori & Instalasi
```bash
# Clone source code ke direktori web
cd /var/www
git clone https://github.com/username/sim-sekolah.git sekolah
cd /var/www/sekolah

# Install dependensi PHP
composer install --no-dev --optimize-autoloader

# Salin dan edit environment
cp .env.example .env
nano .env

# Generate application key
php artisan key:generate

# Build frontend asset
npm install
npm run build

# Buat storage symlink dan migrasi database
php artisan storage:link
php artisan migrate --force --seed

# Set ownership ke www-data
sudo chown -R www-data:www-data /var/www/sekolah/storage /var/www/sekolah/bootstrap/cache
sudo chmod -R 775 /var/www/sekolah/storage /var/www/sekolah/bootstrap/cache
```

---

### 3. Konfigurasi Nginx
Buat file virtual host: `/etc/nginx/sites-available/sekolah`:

```nginx
server {
    listen 80;
    server_name namasekolah.sch.id www.namasekolah.sch.id;
    root /var/www/sekolah/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Aktifkan konfigurasi dan pasang SSL gratis via Certbot (Let's Encrypt):
```bash
sudo ln -s /etc/nginx/sites-available/sekolah /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx

# Pasang SSL gratis
sudo certbot --nginx -d namasekolah.sch.id -d www.namasekolah.sch.id
```
