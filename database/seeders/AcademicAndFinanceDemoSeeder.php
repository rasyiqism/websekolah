<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\DisciplineRecord;
use App\Models\DisciplineRule;
use App\Models\Invoice;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AcademicAndFinanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Settings tambahan untuk QRIS Statis, WA Click-to-Chat, Koordinat, Afiliasi
        $extraSettings = [
            ['key_name' => 'whatsapp_number', 'value' => '6281234567890', 'group_name' => 'contact', 'input_type' => 'text'],
            ['key_name' => 'school_latitude', 'value' => '-6.200000', 'group_name' => 'general', 'input_type' => 'text'],
            ['key_name' => 'school_longitude', 'value' => '106.816666', 'group_name' => 'general', 'input_type' => 'text'],
            ['key_name' => 'school_affiliation', 'value' => 'kemendikdasmen', 'group_name' => 'general', 'input_type' => 'select'],
            ['key_name' => 'bank_name', 'value' => 'Bank Syariah Indonesia (BSI)', 'group_name' => 'finance', 'input_type' => 'text'],
            ['key_name' => 'bank_account_number', 'value' => '7001234567', 'group_name' => 'finance', 'input_type' => 'text'],
            ['key_name' => 'bank_account_holder', 'value' => 'Bendahara SMA Negeri 1 Harapan', 'group_name' => 'finance', 'input_type' => 'text'],
            ['key_name' => 'qris_image_path', 'value' => '', 'group_name' => 'finance', 'input_type' => 'file'],
        ];

        foreach ($extraSettings as $setting) {
            Setting::query()->firstOrCreate(['key_name' => $setting['key_name']], $setting);
        }
        Setting::clearCache();

        // Academic Years (tahun lalu non-aktif + tahun berjalan aktif)
        $prevYear = AcademicYear::query()->firstOrCreate(
            ['name' => '2025/2026', 'semester' => 'genap'],
            [
                'is_active' => false,
                'start_date' => '2026-01-05',
                'end_date' => '2026-06-20',
            ]
        );

        $year = AcademicYear::query()->firstOrCreate(
            ['name' => '2026/2027', 'semester' => 'ganjil'],
            [
                'is_active' => true,
                'start_date' => '2026-07-13',
                'end_date' => '2026-12-18',
            ]
        );

        $adminUser = User::query()->where('email', 'admin@sekolah.sch.id')->first();

        // Link Guru Demo utama + 3 guru tambahan
        $guruUser = User::query()->where('email', 'guru@sekolah.sch.id')->first();
        $teachers = [];
        if ($guruUser) {
            $teachers[] = Teacher::query()->firstOrCreate(
                ['user_id' => $guruUser->id],
                [
                    'nip' => '198505122010011005',
                    'nuptk' => '8844763664200012',
                    'gender' => 'L',
                    'phone' => '6281298765432',
                    'education_level' => 'S1',
                    'major' => 'Pendidikan Matematika',
                    'employment_status' => 'PNS',
                ]
            );
        }

        $extraTeachers = [
            ['name' => 'Siti Aminah, M.Pd', 'email' => 'siti.guru@sekolah.sch.id', 'nip' => '198804152014022003', 'nuptk' => '7747766667200021', 'gender' => 'P', 'phone' => '6281311112222', 'major' => 'Bahasa Indonesia', 'status' => 'PNS'],
            ['name' => 'Rizky Pratama, S.Pd', 'email' => 'rizky.guru@sekolah.sch.id', 'nip' => '199208212022211008', 'nuptk' => '6153770671130042', 'gender' => 'L', 'phone' => '6281333334444', 'major' => 'Bahasa Inggris', 'status' => 'PPPK'],
            ['name' => 'Dewi Lestari, S.Si', 'email' => 'dewi.guru@sekolah.sch.id', 'nip' => null, 'nuptk' => '4538768669200018', 'gender' => 'P', 'phone' => '6281355556666', 'major' => 'Fisika & IPA', 'status' => 'GTT'],
        ];

        foreach ($extraTeachers as $tData) {
            $tUser = User::query()->firstOrCreate(
                ['email' => $tData['email']],
                [
                    'name' => $tData['name'],
                    'username' => $tData['nip'] ?: $tData['nuptk'],
                    'password' => Hash::make('guru12345'),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]
            );
            if (! $tUser->hasRole('guru')) {
                $tUser->assignRole('guru');
            }
            $teachers[] = Teacher::query()->firstOrCreate(
                ['user_id' => $tUser->id],
                [
                    'nip' => $tData['nip'],
                    'nuptk' => $tData['nuptk'],
                    'gender' => $tData['gender'],
                    'phone' => $tData['phone'],
                    'education_level' => 'S1',
                    'major' => $tData['major'],
                    'employment_status' => $tData['status'],
                ]
            );
        }

        // Classes (3 rombel aktif + 1 rombel tahun lalu)
        SchoolClass::query()->firstOrCreate(
            ['academic_year_id' => $prevYear->id, 'name' => 'X-A (2025/2026)'],
            [
                'homeroom_teacher_id' => $teachers[0]?->id ?? null,
                'grade_level' => '10',
                'major' => 'Umum',
                'capacity' => 36,
            ]
        );

        $classXA = SchoolClass::query()->firstOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'X-A'],
            [
                'homeroom_teacher_id' => $teachers[0]?->id ?? null,
                'grade_level' => '10',
                'major' => 'Umum',
                'capacity' => 36,
            ]
        );

        $classXB = SchoolClass::query()->firstOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'X-B'],
            [
                'homeroom_teacher_id' => $teachers[1]?->id ?? null,
                'grade_level' => '10',
                'major' => 'Umum',
                'capacity' => 36,
            ]
        );

        $classXI = SchoolClass::query()->firstOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'XI-IPA-1'],
            [
                'homeroom_teacher_id' => $teachers[2]?->id ?? null,
                'grade_level' => '11',
                'major' => 'IPA',
                'capacity' => 36,
            ]
        );

        // Link Siswa Demo utama
        $siswaUser = User::query()->where('email', 'siswa@sekolah.sch.id')->first();
        $students = [];
        if ($siswaUser) {
            $primaryStudent = Student::query()->firstOrCreate(
                ['user_id' => $siswaUser->id],
                [
                    'nis' => '2026001',
                    'nisn' => '0098765432',
                    'gender' => 'L',
                    'birth_place' => 'Jakarta',
                    'birth_date' => '2010-05-15',
                    'religion' => 'Islam',
                    'address' => 'Jl. Merpati No. 12',
                    'parent_name' => 'Budi Santoso',
                    'parent_phone' => '6281211223344',
                    'status' => 'aktif',
                ]
            );
            $students[] = $primaryStudent;
            if (! $classXA->students()->where('student_id', $primaryStudent->id)->exists()) {
                $classXA->students()->attach($primaryStudent->id);
            }
        }

        // 9 Siswa Demo tambahan (7 masuk kelas, 2 belum masuk kelas untuk uji fitur filter & bulk assign)
        $extraStudents = [
            ['nis' => '2026002', 'nisn' => '0098765433', 'name' => 'Aisyah Putri Rahmawati', 'gender' => 'P', 'birth_place' => 'Bandung', 'birth_date' => '2010-08-17', 'parent_name' => 'Hendra Wijaya', 'parent_phone' => '6281222334455', 'class' => $classXA],
            ['nis' => '2026003', 'nisn' => '0098765434', 'name' => 'Muhammad Farhan', 'gender' => 'L', 'birth_place' => 'Surabaya', 'birth_date' => '2010-03-21', 'parent_name' => 'Slamet Riyadi', 'parent_phone' => '6281233445566', 'class' => $classXA],
            ['nis' => '2026004', 'nisn' => '0098765435', 'name' => 'Nadia Kusuma Wardani', 'gender' => 'P', 'birth_place' => 'Semarang', 'birth_date' => '2010-11-02', 'parent_name' => 'Agus Kusuma', 'parent_phone' => '6281244556677', 'class' => $classXA],
            ['nis' => '2026005', 'nisn' => '0098765436', 'name' => 'Dimas Aditya Saputra', 'gender' => 'L', 'birth_place' => 'Yogyakarta', 'birth_date' => '2010-01-29', 'parent_name' => 'Teguh Saputra', 'parent_phone' => '6281255667788', 'class' => $classXB],
            ['nis' => '2026006', 'nisn' => '0098765437', 'name' => 'Zahra Amelia', 'gender' => 'P', 'birth_place' => 'Bogor', 'birth_date' => '2010-07-09', 'parent_name' => 'Rudi Hartono', 'parent_phone' => '6281266778899', 'class' => $classXB],
            ['nis' => '2025011', 'nisn' => '0087654321', 'name' => 'Bagas Prakoso', 'gender' => 'L', 'birth_place' => 'Bekasi', 'birth_date' => '2009-04-12', 'parent_name' => 'Wahyu Prakoso', 'parent_phone' => '6281277889900', 'class' => $classXI],
            ['nis' => '2025012', 'nisn' => '0087654322', 'name' => 'Citra Maharani', 'gender' => 'P', 'birth_place' => 'Depok', 'birth_date' => '2009-09-25', 'parent_name' => 'Andi Maharani', 'parent_phone' => '6281288990011', 'class' => $classXI],
            ['nis' => '2026098', 'nisn' => '0098765998', 'name' => 'Raka Maulana (Baru)', 'gender' => 'L', 'birth_place' => 'Tangerang', 'birth_date' => '2010-06-14', 'parent_name' => 'Yusuf Maulana', 'parent_phone' => '6281299001122', 'class' => null],
            ['nis' => '2026099', 'nisn' => '0098765999', 'name' => 'Salsa Nabila (Baru)', 'gender' => 'P', 'birth_place' => 'Jakarta', 'birth_date' => '2010-12-03', 'parent_name' => 'Dedi Kurniawan', 'parent_phone' => '6281300112233', 'class' => null],
        ];

        foreach ($extraStudents as $sData) {
            $sUser = User::query()->firstOrCreate(
                ['email' => $sData['nisn'].'@siswa.sekolah.sch.id'],
                [
                    'name' => $sData['name'],
                    'username' => $sData['nisn'],
                    'password' => Hash::make($sData['nisn']),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]
            );
            if (! $sUser->hasRole('siswa')) {
                $sUser->assignRole('siswa');
            }

            $st = Student::query()->firstOrCreate(
                ['nisn' => $sData['nisn']],
                [
                    'user_id' => $sUser->id,
                    'nis' => $sData['nis'],
                    'gender' => $sData['gender'],
                    'birth_place' => $sData['birth_place'],
                    'birth_date' => $sData['birth_date'],
                    'religion' => 'Islam',
                    'address' => 'Jl. Pendidikan No. '.substr($sData['nis'], -2),
                    'parent_name' => $sData['parent_name'],
                    'parent_phone' => $sData['parent_phone'],
                    'status' => 'aktif',
                ]
            );
            $students[] = $st;

            if ($sData['class'] && ! $sData['class']->students()->where('student_id', $st->id)->exists()) {
                $sData['class']->students()->attach($st->id);
            }
        }

        // Subjects & Schedules
        $mat = Subject::query()->firstOrCreate(['code' => 'MAT-10'], ['name' => 'Matematika', 'group_type' => 'wajib', 'passing_grade' => 75]);
        $ind = Subject::query()->firstOrCreate(['code' => 'IND-10'], ['name' => 'Bahasa Indonesia', 'group_type' => 'wajib', 'passing_grade' => 75]);
        $ing = Subject::query()->firstOrCreate(['code' => 'ING-10'], ['name' => 'Bahasa Inggris', 'group_type' => 'wajib', 'passing_grade' => 75]);
        $ipa = Subject::query()->firstOrCreate(['code' => 'IPA-10'], ['name' => 'Ilmu Pengetahuan Alam', 'group_type' => 'wajib', 'passing_grade' => 75]);

        if (isset($teachers[0])) {
            Schedule::query()->firstOrCreate(
                ['class_id' => $classXA->id, 'subject_id' => $mat->id, 'teacher_id' => $teachers[0]->id, 'day_of_week' => 'senin'],
                ['start_time' => '07:30:00', 'end_time' => '09:00:00']
            );
        }
        if (isset($teachers[1])) {
            Schedule::query()->firstOrCreate(
                ['class_id' => $classXA->id, 'subject_id' => $ind->id, 'teacher_id' => $teachers[1]->id, 'day_of_week' => 'selasa'],
                ['start_time' => '07:30:00', 'end_time' => '09:00:00']
            );
        }
        if (isset($teachers[2])) {
            Schedule::query()->firstOrCreate(
                ['class_id' => $classXB->id, 'subject_id' => $ing->id, 'teacher_id' => $teachers[2]->id, 'day_of_week' => 'rabu'],
                ['start_time' => '09:15:00', 'end_time' => '10:45:00']
            );
        }
        if (isset($teachers[3])) {
            Schedule::query()->firstOrCreate(
                ['class_id' => $classXI->id, 'subject_id' => $ipa->id, 'teacher_id' => $teachers[3]->id, 'day_of_week' => 'kamis'],
                ['start_time' => '07:30:00', 'end_time' => '09:00:00']
            );
        }

        // Sample Attendance hari ini untuk kelas X-A
        $recorderId = $guruUser?->id ?? $adminUser?->id ?? 1;
        $today = now()->toDateString();
        $xaStudents = $classXA->students()->get();
        $sampleStatuses = ['hadir', 'hadir', 'sakit', 'alpa'];
        $sampleNotes = ['', '', 'Surat keterangan dokter', 'Belum ada konfirmasi orang tua'];

        foreach ($xaStudents as $idx => $st) {
            Attendance::query()->firstOrCreate(
                ['student_id' => $st->id, 'date' => $today],
                [
                    'class_id' => $classXA->id,
                    'status' => $sampleStatuses[$idx % count($sampleStatuses)],
                    'notes' => $sampleNotes[$idx % count($sampleNotes)] ?: null,
                    'recorded_by' => $recorderId,
                ]
            );
        }

        // Sample Discipline Rules & Records (BK & Poin Disiplin)
        $ruleLate = DisciplineRule::query()->firstOrCreate(
            ['name' => 'Terlambat Masuk Sekolah'],
            ['type' => 'violation', 'points' => 5, 'description' => 'Datang melewati batas bel masuk pagi']
        );
        $ruleUniform = DisciplineRule::query()->firstOrCreate(
            ['name' => 'Atribut Seragam Tidak Lengkap'],
            ['type' => 'violation', 'points' => 10, 'description' => 'Tidak mengenakan dasi, topi, atau sabuk sekolah']
        );
        $ruleSkip = DisciplineRule::query()->firstOrCreate(
            ['name' => 'Membolos Pelajaran'],
            ['type' => 'violation', 'points' => 20, 'description' => 'Meninggalkan kelas tanpa izin guru piket']
        );
        $ruleContest = DisciplineRule::query()->firstOrCreate(
            ['name' => 'Juara Lomba Akademik / Non-Akademik'],
            ['type' => 'achievement', 'points' => 25, 'description' => 'Meraih prestasi mewakili sekolah']
        );
        DisciplineRule::query()->firstOrCreate(
            ['name' => 'Aktif Kegiatan OSIS / Sosial Sekolah'],
            ['type' => 'achievement', 'points' => 15, 'description' => 'Kontribusi positif dalam kegiatan sekolah']
        );

        if (isset($students[0])) {
            DisciplineRecord::query()->firstOrCreate(
                ['student_id' => $students[0]->id, 'discipline_rule_id' => $ruleContest->id, 'occurred_at' => now()->subDays(5)->toDateString()],
                ['notes' => 'Juara 2 Olimpiade Sains tingkat Kota', 'recorded_by' => $recorderId]
            );
        }
        if (isset($students[2])) {
            DisciplineRecord::query()->firstOrCreate(
                ['student_id' => $students[2]->id, 'discipline_rule_id' => $ruleLate->id, 'occurred_at' => now()->subDays(2)->toDateString()],
                ['notes' => 'Terlambat 15 menit karena hujan', 'recorded_by' => $recorderId]
            );
            DisciplineRecord::query()->firstOrCreate(
                ['student_id' => $students[2]->id, 'discipline_rule_id' => $ruleUniform->id, 'occurred_at' => now()->subDay()->toDateString()],
                ['notes' => 'Pembinaan lisan oleh wali kelas', 'recorded_by' => $recorderId]
            );
        }
        if (isset($students[3])) {
            DisciplineRecord::query()->firstOrCreate(
                ['student_id' => $students[3]->id, 'discipline_rule_id' => $ruleSkip->id, 'occurred_at' => now()->subDay()->toDateString()],
                ['notes' => 'Perlu konfirmasi dan panggilan wali murid', 'recorded_by' => $recorderId]
            );
        }

        // Sample Invoice SPP
        if (isset($students[0])) {
            Invoice::query()->firstOrCreate(
                ['invoice_number' => 'INV-2026-0001'],
                [
                    'student_id' => $students[0]->id,
                    'title' => 'SPP Bulan November 2026',
                    'type' => 'spp',
                    'amount' => 250000,
                    'due_date' => now()->addDays(10)->toDateString(),
                    'status' => 'unpaid',
                ]
            );
        }
    }
}
