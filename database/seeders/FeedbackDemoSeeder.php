<?php

namespace Database\Seeders;

use App\Models\FeedbackMessage;
use Illuminate\Database\Seeder;

class FeedbackDemoSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'ticket_number' => 'TKT-20261125-A1B2C',
                'name' => 'Budi Santoso',
                'email' => 'budi.santoso@example.com',
                'phone' => '081234567890',
                'subject' => 'Jadwal Pendaftaran PPDB Jalur Prestasi',
                'message' => 'Selamat pagi admin, mohon informasi mengenai batas akhir pengumpulan berkas PPDB jalur prestasi akademik dan non-akademik tahun ajaran 2026/2027.',
                'type' => 'contact',
                'status' => 'responded',
                'admin_response' => 'Terima kasih Bapak Budi. Pendaftaran jalur prestasi dibuka hingga 20 Juni 2026 dan berkas dapat diunggah langsung melalui halaman PPDB.',
            ],
            [
                'ticket_number' => 'TKT-20261126-D3E4F',
                'name' => 'Siti Rahmawati',
                'email' => 'siti.rahma@example.com',
                'phone' => '085611223344',
                'subject' => 'Usulan Penambahan Rak Sepeda Siswa',
                'message' => 'Anak saya sering bersepeda ke sekolah, namun area parkir sepeda di dekat gerbang barat sudah cukup padat. Mohon dipertimbangkan penambahan rak parkir sepeda.',
                'type' => 'suggestion',
                'status' => 'read',
                'admin_response' => null,
            ],
            [
                'ticket_number' => 'TKT-20261127-G5H6J',
                'name' => 'Ahmad Fauzi',
                'email' => 'ahmad.fauzi@example.com',
                'phone' => '081398765432',
                'subject' => 'Kunjungan Alumni Angkatan 2018',
                'message' => 'Salam hangat untuk Bapak/Ibu guru. Kami dari perwakilan alumni angkatan 2018 berencana mengadakan bakti sosial dan sharing session karier bulan depan.',
                'type' => 'guestbook',
                'status' => 'closed',
                'admin_response' => 'Terima kasih atas inisiatifnya. Silakan berkoordinasi lebih lanjut dengan Wakil Kepala Sekolah bidang Kesiswaan untuk penjadwalan aula.',
            ],
            [
                'ticket_number' => 'TKT-20261128-K7L8M',
                'name' => 'Dewi Lestari',
                'email' => 'dewi.lestari@example.com',
                'phone' => '082144556677',
                'subject' => 'AC Ruang Kelas X-B Kurang Dingin',
                'message' => 'Mohon bantuan bagian sarana prasarana untuk mengecek unit AC di ruang kelas X-B karena sejak kemarin siang hanya keluar angin saja.',
                'type' => 'complaint',
                'status' => 'unread',
                'admin_response' => null,
            ],
            [
                'ticket_number' => 'TKT-20261129-N9P0Q',
                'name' => 'Hendra Wijaya',
                'email' => 'hendra.wijaya@example.com',
                'phone' => null,
                'subject' => 'Konfirmasi Pembayaran SPP via QRIS',
                'message' => 'Saya sudah mengunggah bukti transfer QRIS untuk tagihan SPP bulan November atas nama siswa kelas X-A. Mohon dibantu verifikasi.',
                'type' => 'contact',
                'status' => 'unread',
                'admin_response' => null,
            ],
            [
                'ticket_number' => 'TKT-20261129-R2S3T',
                'name' => 'Rina Kartika',
                'email' => 'rina.kartika@example.com',
                'phone' => '087788990011',
                'subject' => 'Apresiasi Kegiatan Pentas Seni Sekolah',
                'message' => 'Acara pentas seni kemarin sangat tertib, kreatif, dan melibatkan siswa secara aktif. Terima kasih kepada panitia dan guru pembimbing.',
                'type' => 'guestbook',
                'status' => 'responded',
                'admin_response' => 'Terima kasih atas apresiasinya Ibu Rina. Dukungan orang tua sangat berarti bagi perkembangan kreativitas siswa.',
            ],
        ];

        foreach ($items as $item) {
            FeedbackMessage::query()->updateOrCreate(
                ['ticket_number' => $item['ticket_number']],
                $item,
            );
        }
    }
}
