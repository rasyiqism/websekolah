<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\BudgetPlan;
use App\Models\FinancialTransaction;
use App\Models\LessonPeriod;
use App\Models\LibraryBook;
use App\Models\LibraryLoan;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\SchoolHoliday;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentLeaveRequest;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\TeacherLeaveRequest;
use App\Models\User;
use App\Services\AcademicCalendar;
use Illuminate\Database\Seeder;

class ExpansionModulesDemoSeeder extends Seeder
{
    public function run(): void
    {
        Setting::query()->updateOrCreate(['key_name' => 'weekly_holidays'], ['value' => 'jumat']);
        Setting::query()->firstOrCreate(['key_name' => 'module_finance'], ['value' => '1']);
        Setting::query()->firstOrCreate(['key_name' => 'module_library'], ['value' => '1']);

        $activeYear = AcademicYear::query()->where('is_active', true)->first()
            ?? AcademicYear::query()->latest('id')->first();
        $adminUser = User::query()->where('email', 'admin@sekolah.sch.id')->first() ?? User::query()->first();

        // 1. Slot Jam Pelajaran Dinamis & Istirahat
        $periods = [
            ['name' => 'JP 1', 'period_number' => 1, 'type' => 'lesson', 'start_time' => '07:00', 'end_time' => '07:40', 'duration_minutes' => 40, 'sort_order' => 1],
            ['name' => 'JP 2', 'period_number' => 2, 'type' => 'lesson', 'start_time' => '07:40', 'end_time' => '08:20', 'duration_minutes' => 40, 'sort_order' => 2],
            ['name' => 'Istirahat 1', 'period_number' => null, 'type' => 'break', 'start_time' => '08:20', 'end_time' => '08:40', 'duration_minutes' => 20, 'sort_order' => 3],
            ['name' => 'JP 3', 'period_number' => 3, 'type' => 'lesson', 'start_time' => '08:40', 'end_time' => '09:20', 'duration_minutes' => 40, 'sort_order' => 4],
            ['name' => 'JP 4', 'period_number' => 4, 'type' => 'lesson', 'start_time' => '09:20', 'end_time' => '10:00', 'duration_minutes' => 40, 'sort_order' => 5],
            ['name' => 'Istirahat 2', 'period_number' => null, 'type' => 'break', 'start_time' => '10:00', 'end_time' => '10:15', 'duration_minutes' => 15, 'sort_order' => 6],
            ['name' => 'JP 5', 'period_number' => 5, 'type' => 'lesson', 'start_time' => '10:15', 'end_time' => '10:55', 'duration_minutes' => 40, 'sort_order' => 7],
            ['name' => 'JP 6', 'period_number' => 6, 'type' => 'lesson', 'start_time' => '10:55', 'end_time' => '11:35', 'duration_minutes' => 40, 'sort_order' => 8],
        ];
        foreach ($periods as $p) {
            LessonPeriod::query()->firstOrCreate(
                ['group_name' => 'Umum', 'name' => $p['name']],
                $p + ['group_name' => 'Umum']
            );
        }

        // 2. Kalender Hari Libur Khusus
        SchoolHoliday::query()->firstOrCreate(
            ['title' => 'Libur Akhir Semester Ganjil'],
            ['start_date' => now()->addDays(25)->toDateString(), 'end_date' => now()->addDays(27)->toDateString(), 'type' => 'school', 'notes' => 'Libur evaluasi semester']
        );
        SchoolHoliday::query()->firstOrCreate(
            ['title' => 'Peringatan Hari Besar Nasional'],
            ['start_date' => now()->subDays(12)->toDateString(), 'end_date' => now()->subDays(12)->toDateString(), 'type' => 'national', 'notes' => 'Tanggal merah nasional']
        );

        // 3. Jadwal Pelajaran Lengkap (Sabtu - Kamis)
        $classes = SchoolClass::query()->orderBy('id')->get();
        $subjects = Subject::query()->orderBy('id')->get();
        $teachers = Teacher::query()->orderBy('id')->get();

        if ($classes->isNotEmpty() && $subjects->isNotEmpty() && $teachers->isNotEmpty()) {
            $days = ['sabtu', 'ahad', 'senin', 'selasa', 'rabu', 'kamis'];
            $slots = [
                ['period_start' => 1, 'period_count' => 2, 'start_time' => '07:00', 'end_time' => '08:20'],
                ['period_start' => 3, 'period_count' => 2, 'start_time' => '08:40', 'end_time' => '10:00'],
                ['period_start' => 5, 'period_count' => 2, 'start_time' => '10:15', 'end_time' => '11:35'],
            ];

            foreach ($classes->take(3) as $cIdx => $class) {
                foreach ($days as $dIdx => $day) {
                    foreach ($slots as $sIdx => $slot) {
                        $subject = $subjects[($cIdx + $dIdx + $sIdx) % $subjects->count()];
                        $teacher = $teachers[($cIdx + $dIdx + $sIdx) % $teachers->count()];
                        Schedule::query()->firstOrCreate(
                            [
                                'class_id' => $class->id,
                                'day_of_week' => $day,
                                'period_start' => $slot['period_start'],
                            ],
                            [
                                'subject_id' => $subject->id,
                                'teacher_id' => $teacher->id,
                                'period_count' => $slot['period_count'],
                                'start_time' => $slot['start_time'],
                                'end_time' => $slot['end_time'],
                                'room' => 'R.10'.($cIdx + 1),
                            ]
                        );
                    }
                }
            }
        }

        // 4. Presensi Mengajar Guru (7 hari terakhir non-libur)
        for ($i = 1; $i <= 7; $i++) {
            $date = now()->subDays($i)->toDateString();
            if (AcademicCalendar::holidayInfoForDate($date)) {
                continue;
            }
            $dayName = AcademicCalendar::dayOfWeekIndonesian($date);
            $daySchedules = Schedule::query()->where('day_of_week', $dayName)->get();
            foreach ($daySchedules as $idx => $sch) {
                TeacherAttendance::query()->firstOrCreate(
                    [
                        'schedule_id' => $sch->id,
                        'date' => $date,
                    ],
                    [
                        'teacher_id' => $sch->teacher_id,
                        'class_id' => $sch->class_id,
                        'subject_id' => $sch->subject_id,
                        'period_start' => $sch->period_start,
                        'period_count' => $sch->period_count,
                        'status' => $idx === 0 && $i === 2 ? 'izin' : 'hadir',
                        'teaching_topic' => $idx === 0 && $i === 2 ? null : 'Pembahasan materi pertemuan ke-'.(8 - $i),
                        'notes' => $idx === 0 && $i === 2 ? 'Izin keperluan keluarga' : null,
                        'recorded_by' => $adminUser?->id,
                    ]
                );
            }
        }

        // 5. Pengajuan Izin Siswa & Guru
        $students = Student::query()->with('user')->take(3)->get();
        if ($students->isNotEmpty()) {
            $s0 = $students[0];
            StudentLeaveRequest::query()->firstOrCreate(
                ['student_id' => $s0->id, 'reason' => 'Demam tinggi dan istirahat di rumah'],
                [
                    'submitted_by' => $s0->user_id,
                    'type' => 'sakit',
                    'start_date' => now()->subDays(2)->toDateString(),
                    'end_date' => now()->subDays(2)->toDateString(),
                    'status' => 'approved',
                    'reviewed_by' => $adminUser?->id,
                    'reviewed_at' => now()->subDays(2),
                    'review_notes' => 'Disetujui wali kelas',
                ]
            );
            StudentLeaveRequest::query()->firstOrCreate(
                ['student_id' => $s0->id, 'reason' => 'Mengikuti lomba olimpiade tingkat kota'],
                [
                    'submitted_by' => $s0->user_id,
                    'type' => 'dispen',
                    'start_date' => now()->addDays(2)->toDateString(),
                    'end_date' => now()->addDays(3)->toDateString(),
                    'status' => 'pending',
                ]
            );
        }
        if ($students->count() > 1) {
            $s1 = $students[1];
            StudentLeaveRequest::query()->firstOrCreate(
                ['student_id' => $s1->id, 'reason' => 'Acara keluarga di luar kota'],
                [
                    'submitted_by' => $s1->user_id,
                    'type' => 'izin',
                    'start_date' => now()->addDays(1)->toDateString(),
                    'end_date' => now()->addDays(1)->toDateString(),
                    'status' => 'pending',
                ]
            );
        }

        if ($teachers->isNotEmpty()) {
            $t0 = $teachers[0];
            $tSub = $teachers->count() > 1 ? $teachers[1] : null;
            TeacherLeaveRequest::query()->firstOrCreate(
                ['teacher_id' => $t0->id, 'reason' => 'Rapat koordinasi MGMP tingkat kabupaten'],
                [
                    'type' => 'dinas',
                    'start_date' => now()->addDays(1)->toDateString(),
                    'end_date' => now()->addDays(1)->toDateString(),
                    'substitute_teacher_id' => $tSub?->id,
                    'status' => 'pending',
                ]
            );
            TeacherLeaveRequest::query()->firstOrCreate(
                ['teacher_id' => $t0->id, 'reason' => 'Kontrol kesehatan rutin'],
                [
                    'type' => 'sakit',
                    'start_date' => now()->subDays(4)->toDateString(),
                    'end_date' => now()->subDays(4)->toDateString(),
                    'substitute_teacher_id' => $tSub?->id,
                    'status' => 'approved',
                    'reviewed_by' => $adminUser?->id,
                    'reviewed_at' => now()->subDays(4),
                    'review_notes' => 'Disetujui kepala sekolah',
                ]
            );
        }

        // 6. RAB & Transaksi Buku Kas Keuangan
        if ($activeYear) {
            $rabIncSpp = BudgetPlan::query()->firstOrCreate(
                ['academic_year_id' => $activeYear->id, 'code' => 'RAB-INC-01'],
                [
                    'title' => 'Penerimaan SPP & Biaya Pendidikan Siswa',
                    'type' => 'income',
                    'category' => 'komite',
                    'planned_amount' => 45000000,
                    'status' => 'approved',
                    'notes' => 'Target penerimaan SPP semester aktif',
                    'created_by' => $adminUser?->id,
                ]
            );
            $rabIncBos = BudgetPlan::query()->firstOrCreate(
                ['academic_year_id' => $activeYear->id, 'code' => 'RAB-INC-02'],
                [
                    'title' => 'Dana Bantuan Operasional Sekolah (BOS)',
                    'type' => 'income',
                    'category' => 'bos',
                    'planned_amount' => 30000000,
                    'status' => 'approved',
                    'created_by' => $adminUser?->id,
                ]
            );
            $rabExpHonor = BudgetPlan::query()->firstOrCreate(
                ['academic_year_id' => $activeYear->id, 'code' => 'RAB-EXP-01'],
                [
                    'title' => 'Honorarium & Tunjangan Guru / Staf',
                    'type' => 'expense',
                    'category' => 'gaji_honor',
                    'planned_amount' => 28000000,
                    'status' => 'approved',
                    'created_by' => $adminUser?->id,
                ]
            );
            $rabExpOps = BudgetPlan::query()->firstOrCreate(
                ['academic_year_id' => $activeYear->id, 'code' => 'RAB-EXP-02'],
                [
                    'title' => 'Operasional Sekolah & Pengadaan Buku Perpustakaan',
                    'type' => 'expense',
                    'category' => 'operasional',
                    'planned_amount' => 12000000,
                    'status' => 'approved',
                    'created_by' => $adminUser?->id,
                ]
            );

            $transactions = [
                [
                    'reference_number' => 'TRX-DEMO-001',
                    'budget_plan_id' => $rabIncBos->id,
                    'type' => 'income',
                    'category' => 'bos',
                    'title' => 'Pencairan Dana BOS Tahap I',
                    'amount' => 15000000,
                    'transaction_date' => now()->subMonths(1)->startOfMonth()->addDays(5)->toDateString(),
                ],
                [
                    'reference_number' => 'TRX-DEMO-002',
                    'budget_plan_id' => $rabIncSpp->id,
                    'type' => 'income',
                    'category' => 'komite',
                    'title' => 'Rekap Penerimaan SPP Kolektif Bulan Ini',
                    'amount' => 6750000,
                    'transaction_date' => now()->startOfMonth()->addDays(3)->toDateString(),
                ],
                [
                    'reference_number' => 'TRX-DEMO-003',
                    'budget_plan_id' => $rabExpHonor->id,
                    'type' => 'expense',
                    'category' => 'gaji_honor',
                    'title' => 'Pembayaran Tunjangan Mengajar Guru',
                    'amount' => 8500000,
                    'transaction_date' => now()->startOfMonth()->addDays(4)->toDateString(),
                ],
                [
                    'reference_number' => 'TRX-DEMO-004',
                    'budget_plan_id' => $rabExpOps->id,
                    'type' => 'expense',
                    'category' => 'operasional',
                    'title' => 'Pengadaan Koleksi Buku Referensi Perpustakaan',
                    'amount' => 2350000,
                    'transaction_date' => now()->subDays(3)->toDateString(),
                ],
            ];

            foreach ($transactions as $trx) {
                FinancialTransaction::query()->firstOrCreate(
                    ['reference_number' => $trx['reference_number']],
                    $trx + [
                        'academic_year_id' => $activeYear->id,
                        'recorded_by' => $adminUser?->id,
                    ]
                );
            }
        }

        // 7. Perpustakaan (Koleksi Buku & Sirkulasi Peminjaman)
        $booksData = [
            ['code' => 'LIB-001', 'title' => 'Matematika Diskrit & Logika Dasar', 'author' => 'Dr. Hendra Gunawan', 'publisher' => 'Pustaka Edukasi', 'year' => 2024, 'category' => 'Matematika', 'stock' => 6, 'available_stock' => 5],
            ['code' => 'LIB-002', 'title' => 'Fisika Modern untuk SMA/MA', 'author' => 'Prof. Bambang Wijaya', 'publisher' => 'Erlangga', 'year' => 2023, 'category' => 'Sains', 'stock' => 5, 'available_stock' => 5],
            ['code' => 'LIB-003', 'title' => 'Tata Bahasa Baku Bahasa Indonesia', 'author' => 'Badan Bahasa', 'publisher' => 'Kemendikbud', 'year' => 2022, 'category' => 'Bahasa', 'stock' => 8, 'available_stock' => 7],
            ['code' => 'LIB-004', 'title' => 'English Grammar in Use', 'author' => 'Raymond Murphy', 'publisher' => 'Cambridge Press', 'year' => 2023, 'category' => 'Bahasa', 'stock' => 4, 'available_stock' => 4],
            ['code' => 'LIB-005', 'title' => 'Sejarah Peradaban Nusantara', 'author' => 'Siti Aminah, M.Pd', 'publisher' => 'Cakrawala Ilmu', 'year' => 2024, 'category' => 'Sejarah', 'stock' => 5, 'available_stock' => 5],
            ['code' => 'LIB-006', 'title' => 'Algoritma & Pemrograman Web Dasar', 'author' => 'Rizky Pratama, S.Kom', 'publisher' => 'Informatika', 'year' => 2025, 'category' => 'Teknologi', 'stock' => 7, 'available_stock' => 6],
        ];

        $books = [];
        foreach ($booksData as $b) {
            $books[] = LibraryBook::query()->firstOrCreate(['code' => $b['code']], $b);
        }

        if ($students->isNotEmpty() && count($books) >= 3) {
            $primaryStudentUserId = $students[0]->user_id;
            LibraryLoan::query()->firstOrCreate(
                ['loan_code' => 'LOAN-DEMO-001'],
                [
                    'book_id' => $books[0]->id,
                    'borrower_user_id' => $primaryStudentUserId,
                    'loan_date' => now()->subDays(3)->toDateString(),
                    'due_date' => now()->addDays(4)->toDateString(),
                    'status' => 'borrowed',
                    'fine_amount' => 0,
                    'processed_by' => $adminUser?->id,
                ]
            );
            LibraryLoan::query()->firstOrCreate(
                ['loan_code' => 'LOAN-DEMO-002'],
                [
                    'book_id' => $books[2]->id,
                    'borrower_user_id' => $primaryStudentUserId,
                    'loan_date' => now()->subDays(14)->toDateString(),
                    'due_date' => now()->subDays(7)->toDateString(),
                    'returned_at' => now()->subDays(8)->toDateString(),
                    'status' => 'returned',
                    'fine_amount' => 0,
                    'processed_by' => $adminUser?->id,
                ]
            );
            if ($students->count() > 1) {
                LibraryLoan::query()->firstOrCreate(
                    ['loan_code' => 'LOAN-DEMO-003'],
                    [
                        'book_id' => $books[5]->id,
                        'borrower_user_id' => $students[1]->user_id,
                        'loan_date' => now()->subDays(10)->toDateString(),
                        'due_date' => now()->subDays(3)->toDateString(),
                        'status' => 'borrowed',
                        'fine_amount' => 0,
                        'notes' => 'Sedang dipinjam untuk tugas proyek',
                        'processed_by' => $adminUser?->id,
                    ]
                );
            }
        }
    }
}
