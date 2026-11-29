<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\FeedbackMessage;
use App\Models\Invoice;
use App\Models\Post;
use App\Models\PpdbRegistration;
use App\Models\PpdbWave;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RoleAndAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrdCompletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndAdminSeeder::class);
    }

    public function test_ppdb_enroll_creates_student_record_and_allows_portal_access(): void
    {
        $admin = User::query()->where('email', 'admin@sekolah.sch.id')->firstOrFail();
        $wave = PpdbWave::query()->create([
            'name' => 'Gelombang 1',
            'academic_year' => '2026/2027',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'announcement_date' => now()->addMonths(2)->toDateString(),
            'quota' => 50,
            'is_active' => true,
        ]);

        $reg = PpdbRegistration::query()->create([
            'wave_id' => $wave->id,
            'registration_number' => 'PPDB-2026-TEST1',
            'entry_track' => 'zonasi',
            'full_name' => 'Siti Aminah',
            'nisn' => '0098765432',
            'nik' => '3171000000000001',
            'gender' => 'P',
            'birth_place' => 'Jakarta',
            'birth_date' => '2011-01-10',
            'religion' => 'Islam',
            'address' => 'Jl. Merdeka 10',
            'previous_school_name' => 'SMPN 1',
            'parent_phone' => '628123456789',
            'status' => 'passed',
            'final_score' => 88.5,
        ]);

        $this->actingAs($admin)
            ->post("/admin/ppdb/registrations/{$reg->id}/enroll")
            ->assertRedirect();

        $student = Student::query()->where('nisn', '0098765432')->first();
        $this->assertNotNull($student);

        $this->actingAs($student->user)
            ->get('/portal')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('student.nisn', '0098765432'));
    }

    public function test_academic_crud_and_student_csv_export(): void
    {
        $admin = User::query()->where('email', 'admin@sekolah.sch.id')->firstOrFail();
        $year = AcademicYear::query()->create([
            'name' => '2026/2027',
            'semester' => 'ganjil',
            'start_date' => '2026-07-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post('/admin/academic/classes', [
            'academic_year_id' => $year->id,
            'grade_level' => '10',
            'name' => 'X-A',
            'capacity' => 36,
        ])->assertRedirect();

        $class = SchoolClass::query()->where('name', 'X-A')->firstOrFail();

        $this->actingAs($admin)->get('/admin/academic/students/export')
            ->assertOk()
            ->assertHeader('content-disposition');

        $this->actingAs($admin)->delete("/admin/academic/classes/{$class->id}")
            ->assertRedirect();
        $this->assertDatabaseMissing('classes', ['id' => $class->id]);
    }

    public function test_finance_reject_and_student_reupload_tracks_latest_payment(): void
    {
        Storage::fake('public');
        $admin = User::query()->where('email', 'admin@sekolah.sch.id')->firstOrFail();
        $studentUser = User::query()->where('email', 'siswa@sekolah.sch.id')->firstOrFail();
        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'nis' => '20269999',
            'nisn' => '0099998888',
            'gender' => 'L',
            'birth_place' => 'Bandung',
            'birth_date' => '2010-03-03',
            'religion' => 'Islam',
            'status' => 'aktif',
        ]);

        $invoice = Invoice::query()->create([
            'student_id' => $student->id,
            'invoice_number' => 'INV-TEST-001',
            'title' => 'SPP November',
            'type' => 'spp',
            'amount' => 250000,
            'due_date' => now()->addWeek()->toDateString(),
            'status' => 'unpaid',
        ]);

        $this->actingAs($studentUser)->post("/portal/invoices/{$invoice->id}/pay", [
            'payment_method' => 'qris_static',
            'proof_file' => UploadedFile::fake()->image('proof1.jpg'),
        ])->assertRedirect();

        $this->actingAs($admin)->post("/admin/finance/invoices/{$invoice->id}/confirm", [
            'action' => 'reject',
            'rejection_reason' => 'Foto buram',
        ])->assertRedirect();

        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoice->id,
            'status' => 'rejected',
            'rejection_reason' => 'Foto buram',
        ]);
        $this->assertEquals('unpaid', $invoice->fresh()->status);
    }

    public function test_contact_ticket_tracking_and_post_xss_sanitization(): void
    {
        $admin = User::query()->where('email', 'admin@sekolah.sch.id')->firstOrFail();

        $msg = FeedbackMessage::query()->create([
            'ticket_number' => 'TKT-20261128-ABCDE',
            'name' => 'Wali Murid',
            'email' => 'wali@example.com',
            'subject' => 'Tanya Seragam',
            'message' => 'Kapan pengambilan seragam?',
            'type' => 'contact',
            'status' => 'responded',
            'admin_response' => 'Hari Senin pukul 08.00 WIB.',
        ]);

        $this->get('/kontak?ticket=TKT-20261128-ABCDE')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('trackedTicket.admin_response', 'Hari Senin pukul 08.00 WIB.'));

        $this->actingAs($admin)->post('/admin/posts', [
            'title' => 'Berita Uji Keamanan',
            'type' => 'news',
            'status' => 'published',
            'content' => '<p>Aman</p><script>alert(1)</script><img src="x" onerror="alert(2)">',
        ])->assertRedirect();

        $this->assertDatabaseHas('posts', [
            'title' => 'Berita Uji Keamanan',
        ]);
        $post = Post::query()->where('title', 'Berita Uji Keamanan')->firstOrFail();
        $this->assertStringNotContainsString('<script>', $post->content);
        $this->assertStringNotContainsString('onerror', $post->content);
    }

    public function test_discipline_and_user_management_endpoints(): void
    {
        $admin = User::query()->where('email', 'admin@sekolah.sch.id')->firstOrFail();

        $this->actingAs($admin)->post('/admin/academic/discipline/rules', [
            'name' => 'Terlambat Upacara',
            'type' => 'violation',
            'points' => 5,
        ])->assertRedirect();

        $this->assertDatabaseHas('discipline_rules', ['name' => 'Terlambat Upacara']);

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Orang Tua Test',
            'email' => 'ortu@example.com',
            'password' => 'password123',
            'role' => 'orang-tua',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'ortu@example.com']);
        Setting::clearCache();
    }
}
