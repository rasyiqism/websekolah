<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Post;
use App\Models\PublicDownload;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class CmsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::query()->where('email', 'humas@sekolah.sch.id')->first()
            ?? User::query()->first();

        if (! $author) {
            return;
        }

        // Additional School Profile Settings
        $extraSettings = [
            ['key_name' => 'headmaster_name', 'value' => 'Dr. H. Ahmad Fauzi, M.Pd.', 'group_name' => 'general', 'input_type' => 'text'],
            ['key_name' => 'headmaster_greeting', 'value' => 'Selamat datang di portal resmi sekolah kami. Kami berkomitmen mencetak generasi berkarakter, adaptif terhadap teknologi, dan berprestasi di tingkat nasional maupun global.', 'group_name' => 'general', 'input_type' => 'textarea'],
            ['key_name' => 'school_vision', 'value' => 'Terwujudnya peserta didik yang beriman, bertakwa, berakhlak mulia, unggul dalam prestasi akademik dan non-akademik, serta berwawasan lingkungan dan teknologi.', 'group_name' => 'general', 'input_type' => 'textarea'],
            ['key_name' => 'school_mission', 'value' => "1. Menyelenggarakan pembelajaran aktif, kreatif, inovatif, dan berbasis teknologi informasi.\n2. Membentuk karakter disiplin, jujur, dan peduli lingkungan.\n3. Mengembangkan bakat dan minat siswa melalui program ekstrakurikuler unggulan.\n4. Membangun tata kelola sekolah yang transparan dan akuntabel.", 'group_name' => 'general', 'input_type' => 'textarea'],
            ['key_name' => 'school_history', 'value' => 'Didirikan pada tahun 1985 sebagai lembaga pendidikan menengah unggulan di Kota Harapan. Sejak awal berdiri, sekolah ini terus bertransformasi memadukan kurikulum nasional dengan penguatan literasi digital, riset siswa, serta pembinaan karakter.', 'group_name' => 'profile', 'input_type' => 'textarea'],
            ['key_name' => 'school_organization', 'value' => "Kepala Sekolah: Dr. H. Ahmad Fauzi, M.Pd.\nWaka Kurikulum: Siti Aminah, M.Pd.\nWaka Kesiswaan: Rizky Pratama, S.Pd.\nWaka Sarpras & Humas: Dewi Lestari, S.Si.\nKepala Tata Usaha: Budi Hartono, S.E.", 'group_name' => 'profile', 'input_type' => 'textarea'],
            ['key_name' => 'school_facilities', 'value' => "Lab Komputer & CBT | 2 ruang ber-AC dengan 80 unit PC modern dan koneksi fiber optik\nPerpustakaan Digital | Koleksi 6.500+ buku fisik & akses katalog SLiMS terintegrasi\nLab IPA Terpadu | Peralatan praktikum Fisika, Kimia, dan Biologi berstandar nasional\nMasjid & Aula Serbaguna | Kapasitas 800 jamaah dan ruang pertemuan ber-sound system\nLapangan Olahraga | Lapangan basket, futsal, dan voli berstandar sekolah", 'group_name' => 'profile', 'input_type' => 'textarea'],
            ['key_name' => 'school_extracurriculars', 'value' => 'Pramuka, OSIS, Paskibra, PMR, Robotik & Coding, Karya Ilmiah Remaja (KIR), Futsal, Basket, Paduan Suara, Rohis', 'group_name' => 'profile', 'input_type' => 'text'],
            ['key_name' => 'stat_students', 'value' => '1.240', 'group_name' => 'general', 'input_type' => 'text'],
            ['key_name' => 'stat_teachers', 'value' => '68', 'group_name' => 'general', 'input_type' => 'text'],
            ['key_name' => 'stat_classes', 'value' => '36', 'group_name' => 'general', 'input_type' => 'text'],
            ['key_name' => 'stat_achievements', 'value' => '142', 'group_name' => 'general', 'input_type' => 'text'],
        ];

        foreach ($extraSettings as $setting) {
            Setting::query()->firstOrCreate(['key_name' => $setting['key_name']], $setting);
        }
        Setting::clearCache();

        // Categories
        $catAkademik = Category::query()->firstOrCreate(['slug' => 'akademik'], ['name' => 'Akademik', 'type' => 'post']);
        $catPrestasi = Category::query()->firstOrCreate(['slug' => 'prestasi'], ['name' => 'Prestasi', 'type' => 'post']);
        $catKesiswaan = Category::query()->firstOrCreate(['slug' => 'kesiswaan'], ['name' => 'Kesiswaan', 'type' => 'post']);

        // Banners
        $banners = [
            [
                'title' => 'Sekolah Menengah Unggulan Kota Harapan',
                'subtitle' => 'Pendaftaran jalur Zonasi, Prestasi, dan Afirmasi telah dibuka secara online.',
                'image_path' => '/images/demo/hero-1.jpg',
                'button_text' => 'Daftar PPDB Sekarang',
                'button_link' => '/ppdb',
                'order_index' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'Lingkungan Belajar Modern & Berbasis Teknologi',
                'subtitle' => 'Didukung laboratorium komputer, perpustakaan digital, dan tenaga pendidik bersertifikasi.',
                'image_path' => '/images/demo/hero-2.jpg',
                'button_text' => 'Lihat Profil Sekolah',
                'button_link' => '/profil',
                'order_index' => 2,
                'is_active' => true,
            ],
        ];

        foreach ($banners as $banner) {
            Banner::query()->firstOrCreate(['title' => $banner['title']], $banner);
        }

        // Posts
        $posts = [
            [
                'title' => 'Tim Robotik Sekolah Meraih Medali Emas Olimpiade Sains Nasional',
                'slug' => 'tim-robotik-meraih-medali-emas-osn',
                'category_id' => $catPrestasi->id,
                'type' => 'achievement',
                'excerpt' => 'Siswa-siswi ekstrakurikuler Robotik berhasil mengharumkan nama sekolah di kancah nasional dengan inovasi alat sortir sampah otomatis.',
                'content' => '<p>Tim Robotik sekolah berhasil meraih medali emas dalam ajang Olimpiade Sains dan Teknologi Nasional. Inovasi yang diusung adalah sistem pemilah sampah berbasis sensor pintar dan mikrokontroler hemat energi.</p><p>Kepala Sekolah menyampaikan apresiasi setinggi-tingginya kepada para pembina dan siswa yang telah berlatih intensif selama 4 bulan terakhir.</p>',
                'thumbnail' => '/images/demo/post-robotik.jpg',
                'status' => 'published',
                'published_at' => now()->subDays(2),
            ],
            [
                'title' => 'Jadwal Pelaksanaan Penilaian Akhir Semester (PAS) Ganjil',
                'slug' => 'jadwal-pelaksanaan-pas-ganjil',
                'category_id' => $catAkademik->id,
                'type' => 'announcement',
                'excerpt' => 'Informasi resmi mengenai jadwal, tata tertib, dan persiapan ujian Penilaian Akhir Semester Ganjil bagi seluruh siswa kelas X, XI, dan XII.',
                'content' => '<p>Diberitahukan kepada seluruh siswa dan orang tua/wali murid bahwa Penilaian Akhir Semester (PAS) Ganjil akan dilaksanakan mulai tanggal 2 Desember hingga 10 Desember.</p><p>Siswa diharapkan membawa kartu peserta ujian dan menjaga kesehatan selama pekan ujian berlangsung.</p>',
                'thumbnail' => '/images/demo/post-pas.jpg',
                'status' => 'published',
                'published_at' => now()->subDays(4),
            ],
            [
                'title' => 'Peringatan Hari Guru Nasional dan Apresiasi Pendidik Berdedikasi',
                'slug' => 'peringatan-hari-guru-nasional',
                'category_id' => $catKesiswaan->id,
                'type' => 'news',
                'excerpt' => 'Upacara bendera dan pentas seni OSIS memeriahkan peringatan Hari Guru Nasional di lapangan utama sekolah.',
                'content' => '<p>Seluruh warga sekolah mengikuti upacara bendera dalam rangka memperingati Hari Guru Nasional dengan penuh khidmat. Kegiatan dilanjutkan dengan penampilan paduan suara dan penyerahan penghargaan bagi guru inspiratif.</p>',
                'thumbnail' => '/images/demo/post-guru.jpg',
                'status' => 'published',
                'published_at' => now()->subDays(7),
            ],
        ];

        foreach ($posts as $post) {
            Post::query()->firstOrCreate(
                ['slug' => $post['slug']],
                array_merge($post, ['user_id' => $author->id])
            );
        }

        // Gallery
        $gallery = Gallery::query()->firstOrCreate(
            ['slug' => 'kegiatan-mpls-dan-pentas-seni'],
            [
                'title' => 'Kegiatan MPLS & Pentas Seni Tahun Ajaran Baru',
                'cover_image' => '/images/demo/galeri-mpls.jpg',
                'description' => 'Dokumentasi kegiatan Masa Pengenalan Lingkungan Sekolah dan Pentas Seni Siswa.',
            ]
        );

        GalleryItem::query()->firstOrCreate(
            ['gallery_id' => $gallery->id, 'caption' => 'Pembukaan MPLS di Lapangan Utama'],
            [
                'type' => 'photo',
                'file_path' => '/images/demo/galeri-mpls.jpg',
                'order_index' => 1,
            ]
        );

        // Public Downloads
        PublicDownload::query()->firstOrCreate(
            ['title' => 'Kalender Pendidikan Tahun Ajaran 2026/2027'],
            [
                'description' => 'Dokumen resmi jadwal kegiatan belajar mengajar, libur nasional, dan pekan ujian.',
                'file_path' => 'downloads/kalender-pendidikan.pdf',
                'file_size' => '1.2 MB',
            ]
        );
    }
}
