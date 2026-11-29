<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\BudgetPlan;
use App\Models\Invoice;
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
use App\Models\User;
use App\Services\AcademicCalendar;
use Database\Seeders\RoleAndAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AcademicFinanceLibraryExpansionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndAdminSeeder::class);
    }

    public function test_bendahara_and_pustakawan_roles_have_proper_access(): void
    {
        $bendahara = User::factory()->create();
        $bendahara->assignRole('bendahara');

        $pustakawan = User::factory()->create();
        $pustakawan->assignRole('pustakawan');

        $this->actingAs($bendahara)->get('/admin/finance')->assertOk();
        $this->actingAs($bendahara)->get('/admin/library')->assertForbidden();

        $this->actingAs($pustakawan)->get('/admin/library')->assertOk();
        $this->actingAs($pustakawan)->get('/admin/finance')->assertForbidden();
    }

    public function test_finance_sumbangan_rab_and_auto_transaction_sync(): void
    {
        $bendahara = User::factory()->create();
        $bendahara->assignRole('bendahara');

        $year = AcademicYear::query()->create([
            'name' => '2026/2027',
            'semester' => 'ganjil',
            'start_date' => '2026-07-15',
            'end_date' => '2026-12-20',
            'is_active' => true,
        ]);

        $studentUser = User::factory()->create();
        $studentUser->assignRole('siswa');
        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'nis' => '20001',
            'nisn' => '0020001001',
            'gender' => 'L',
            'birth_place' => 'Sumenep',
            'birth_date' => '2015-05-01',
            'religion' => 'Islam',
            'status' => 'aktif',
        ]);

        $this->actingAs($bendahara)->post('/admin/finance/invoices/generate', [
            'student_id' => $student->id,
            'title' => 'Sumbangan Pembangunan',
            'type' => 'sumbangan',
            'amount' => 500000,
            'due_date' => '2026-12-10',
        ])->assertRedirect();

        $invoice = Invoice::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertSame('sumbangan', $invoice->type);

        $this->actingAs($bendahara)->post("/admin/finance/invoices/{$invoice->id}/confirm", [
            'action' => 'cash',
        ])->assertRedirect();

        $this->assertDatabaseHas('financial_transactions', [
            'type' => 'income',
            'amount' => 500000,
        ]);

        $this->actingAs($bendahara)->post('/admin/finance/budgets', [
            'academic_year_id' => $year->id,
            'code' => 'RAB-01',
            'title' => 'Pengadaan Alat Tulis',
            'type' => 'expense',
            'category' => 'operasional',
            'planned_amount' => 1000000,
        ])->assertRedirect();

        $bp = BudgetPlan::query()->where('code', 'RAB-01')->firstOrFail();

        $this->actingAs($bendahara)->post('/admin/finance/transactions', [
            'academic_year_id' => $year->id,
            'budget_plan_id' => $bp->id,
            'type' => 'expense',
            'category' => 'operasional',
            'title' => 'Beli Spidol & Kertas',
            'amount' => 200000,
            'transaction_date' => '2026-11-29',
        ])->assertRedirect();

        $this->assertDatabaseHas('financial_transactions', [
            'budget_plan_id' => $bp->id,
            'type' => 'expense',
            'amount' => 200000,
        ]);
    }

    public function test_dynamic_lesson_periods_ahad_schedule_conflict_and_teacher_attendance(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super-admin');

        $year = AcademicYear::query()->create([
            'name' => '2026/2027',
            'semester' => 'ganjil',
            'start_date' => '2026-07-15',
            'end_date' => '2026-12-20',
            'is_active' => true,
        ]);

        $teacherUser = User::factory()->create();
        $teacherUser->assignRole('guru');
        $teacher = Teacher::query()->create(['user_id' => $teacherUser->id, 'nip' => '19800101', 'gender' => 'L']);

        $class = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $teacher->id,
            'grade_level' => '4',
            'name' => 'IV A',
            'capacity' => 30,
            'schedule_group' => 'Kelas 3-6',
        ]);

        $subject = Subject::query()->create([
            'code' => 'MAT-4',
            'name' => 'Matematika',
            'group_type' => 'wajib',
            'passing_grade' => 75,
        ]);

        LessonPeriod::query()->create([
            'group_name' => 'Kelas 3-6',
            'name' => 'JP 2',
            'period_number' => 2,
            'type' => 'lesson',
            'start_time' => '07:30',
            'end_time' => '08:05',
            'duration_minutes' => 35,
            'sort_order' => 2,
        ]);
        LessonPeriod::query()->create([
            'group_name' => 'Kelas 3-6',
            'name' => 'JP 3',
            'period_number' => 3,
            'type' => 'lesson',
            'start_time' => '08:05',
            'end_time' => '08:40',
            'duration_minutes' => 35,
            'sort_order' => 3,
        ]);
        LessonPeriod::query()->create([
            'group_name' => 'Kelas 3-6',
            'name' => 'JP 4',
            'period_number' => 4,
            'type' => 'lesson',
            'start_time' => '08:40',
            'end_time' => '09:15',
            'duration_minutes' => 35,
            'sort_order' => 4,
        ]);

        // Create 3 JP block on Ahad (JP 2-4)
        $this->actingAs($admin)->post('/admin/academic/schedules', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'ahad',
            'period_start' => 2,
            'period_count' => 3,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $schedule = Schedule::query()->firstOrFail();
        $this->assertSame('07:30', substr($schedule->start_time, 0, 5));
        $this->assertSame('09:15', substr($schedule->end_time, 0, 5));
        $this->assertSame(3, $schedule->period_count);

        // Overlapping schedule on same class/day/JP must fail validation
        $this->actingAs($admin)->post('/admin/academic/schedules', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'ahad',
            'period_start' => 3,
            'period_count' => 2,
        ])->assertSessionHasErrors('period_start');

        // Record teacher attendance on an Ahad date (2026-11-29 is Sunday/Ahad)
        $this->actingAs($admin)->post('/admin/academic/teacher-attendance', [
            'date' => '2026-11-29',
            'records' => [
                [
                    'schedule_id' => $schedule->id,
                    'status' => 'hadir',
                    'teaching_topic' => 'Pecahan Senilai',
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('teacher_attendances', [
            'schedule_id' => $schedule->id,
            'period_count' => 3,
            'status' => 'hadir',
        ]);
    }

    public function test_holiday_detection_leave_request_approval_and_multi_jp_student_attendance(): void
    {
        Setting::setValue('weekly_holidays', 'jumat', 'academic');
        SchoolHoliday::query()->create([
            'title' => 'Libur Khusus',
            'start_date' => '2026-12-25',
            'end_date' => '2026-12-25',
            'type' => 'national',
        ]);

        // 2026-11-27 is Friday (jumat)
        $this->assertNotNull(AcademicCalendar::holidayInfoForDate('2026-11-27'));
        $this->assertNotNull(AcademicCalendar::holidayInfoForDate('2026-12-25'));
        // 2026-11-29 is Sunday (ahad) — active for madrasah
        $this->assertNull(AcademicCalendar::holidayInfoForDate('2026-11-29'));

        $year = AcademicYear::query()->create([
            'name' => '2026/2027',
            'semester' => 'ganjil',
            'start_date' => '2026-07-15',
            'end_date' => '2026-12-20',
            'is_active' => true,
        ]);
        $teacherUser = User::factory()->create();
        $teacherUser->assignRole('guru');
        $teacher = Teacher::query()->create(['user_id' => $teacherUser->id, 'gender' => 'L']);
        $class = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $teacher->id,
            'grade_level' => '5',
            'name' => 'V A',
            'capacity' => 30,
        ]);

        $studentUser = User::factory()->create();
        $studentUser->assignRole('siswa');
        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'nis' => '30001',
            'nisn' => '0030001001',
            'gender' => 'P',
            'birth_place' => 'Sumenep',
            'birth_date' => '2014-03-10',
            'religion' => 'Islam',
            'status' => 'aktif',
        ]);
        $class->students()->attach($student->id);

        // Self-service leave request
        $this->actingAs($studentUser)->post('/portal/leave-requests', [
            'type' => 'sakit',
            'start_date' => '2026-11-29',
            'end_date' => '2026-11-29',
            'reason' => 'Demam tinggi',
            'attachment_file' => UploadedFile::fake()->image('surat-dokter.jpg'),
        ])->assertRedirect();

        $leave = StudentLeaveRequest::query()->firstOrFail();

        // Teacher approves leave request -> auto creates attendance row
        $this->actingAs($teacherUser)->patch("/admin/academic/leave-requests/{$leave->id}", [
            'status' => 'approved',
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'date' => '2026-11-29',
            'status' => 'sakit',
            'leave_request_id' => $leave->id,
        ]);

        // Multi-JP student attendance on same day for 2 different schedules
        $subject = Subject::query()->create(['code' => 'FQH-5', 'name' => 'Fikih', 'group_type' => 'wajib', 'passing_grade' => 75]);
        $sch1 = Schedule::query()->create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'ahad',
            'period_start' => 1,
            'period_count' => 3,
            'start_time' => '07:00',
            'end_time' => '08:40',
        ]);
        $sch2 = Schedule::query()->create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'ahad',
            'period_start' => 4,
            'period_count' => 2,
            'start_time' => '08:40',
            'end_time' => '09:50',
        ]);

        $this->actingAs($teacherUser)->post('/admin/academic/attendance', [
            'class_id' => $class->id,
            'schedule_id' => $sch1->id,
            'date' => '2026-11-29',
            'records' => [['student_id' => $student->id, 'status' => 'hadir']],
        ])->assertRedirect();

        $this->actingAs($teacherUser)->post('/admin/academic/attendance', [
            'class_id' => $class->id,
            'schedule_id' => $sch2->id,
            'date' => '2026-11-29',
            'records' => [['student_id' => $student->id, 'status' => 'izin']],
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', ['schedule_id' => $sch1->id, 'period_count' => 3, 'status' => 'hadir']);
        $this->assertDatabaseHas('attendances', ['schedule_id' => $sch2->id, 'period_count' => 2, 'status' => 'izin']);
    }

    public function test_library_catalog_loan_and_late_return_fine(): void
    {
        $pustakawan = User::factory()->create();
        $pustakawan->assignRole('pustakawan');

        $siswa = User::factory()->create();
        $siswa->assignRole('siswa');

        Setting::setValue('library_fine_per_day', '2000', 'library');

        $this->actingAs($pustakawan)->post('/admin/library/books', [
            'code' => 'BK-001',
            'title' => 'Matematika Kelas 4',
            'author' => 'Kemendikbud',
            'category' => 'Pelajaran',
            'stock' => 3,
        ])->assertRedirect();

        $book = LibraryBook::query()->where('code', 'BK-001')->firstOrFail();
        $this->assertSame(3, $book->available_stock);

        $this->actingAs($pustakawan)->post('/admin/library/loans', [
            'book_id' => $book->id,
            'borrower_user_id' => $siswa->id,
            'loan_date' => now()->subDays(10)->toDateString(),
            'due_date' => now()->subDays(3)->toDateString(),
        ])->assertRedirect();

        $book->refresh();
        $this->assertSame(2, $book->available_stock);

        $loan = LibraryLoan::query()->firstOrFail();
        $this->actingAs($pustakawan)->patch("/admin/library/loans/{$loan->id}/return", [
            'status' => 'returned',
        ])->assertRedirect();

        $book->refresh();
        $loan->refresh();
        $this->assertSame(3, $book->available_stock);
        $this->assertSame('returned', $loan->status);
        $this->assertEquals(6000.0, (float) $loan->fine_amount);
    }
}
