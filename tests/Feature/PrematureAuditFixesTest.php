<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RoleAndAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrematureAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndAdminSeeder::class);
    }

    public function test_non_admin_dashboard_does_not_receive_admin_feedback_or_stats(): void
    {
        $studentUser = User::factory()->create();
        $studentUser->assignRole('siswa');

        $this->actingAs($studentUser)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('stats.published_posts', null)
                ->where('stats.unread_feedback', null)
                ->where('stats.total_ppdb', null)
                ->where('recentPosts', [])
                ->where('recentFeedback', [])
            );
    }

    public function test_student_cannot_upload_payment_proof_for_already_paid_invoice(): void
    {
        $studentUser = User::factory()->create();
        $studentUser->assignRole('siswa');

        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'nis' => '10001',
            'nisn' => '0010001001',
            'gender' => 'L',
            'birth_place' => 'Jakarta',
            'birth_date' => '2010-01-01',
            'religion' => 'Islam',
            'status' => 'aktif',
        ]);

        $invoice = Invoice::query()->create([
            'student_id' => $student->id,
            'invoice_number' => 'INV-TEST-001',
            'title' => 'SPP Test',
            'type' => 'spp',
            'amount' => 250000,
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => 'paid',
        ]);

        $this->actingAs($studentUser)
            ->post("/portal/invoices/{$invoice->id}/pay", [
                'payment_method' => 'qris_static',
                'proof_file' => UploadedFile::fake()->image('proof.png'),
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_disabled_public_modules_return_404(): void
    {
        Setting::setValue('module_ppdb', '0');
        Setting::setValue('module_gallery', '0');
        Setting::setValue('module_downloads', '0');

        $this->get('/ppdb')->assertNotFound();
        $this->get('/galeri')->assertNotFound();
        $this->get('/unduhan')->assertNotFound();
    }

    public function test_disabled_finance_module_blocks_admin_finance_and_hides_portal_invoices(): void
    {
        Setting::setValue('module_finance', '0');

        $admin = User::factory()->create();
        $admin->assignRole('super-admin');

        $this->actingAs($admin)->get('/admin/finance')->assertNotFound();

        $studentUser = User::factory()->create();
        $studentUser->assignRole('siswa');
        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'nis' => '10002',
            'nisn' => '0010001002',
            'gender' => 'P',
            'birth_place' => 'Bandung',
            'birth_date' => '2010-02-02',
            'religion' => 'Islam',
            'status' => 'aktif',
        ]);
        Invoice::query()->create([
            'student_id' => $student->id,
            'invoice_number' => 'INV-TEST-002',
            'title' => 'SPP Hidden',
            'type' => 'spp',
            'amount' => 150000,
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => 'unpaid',
        ]);

        $this->actingAs($studentUser)
            ->get('/portal')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('student/Portal')
                ->where('invoices', [])
            );
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();

        $this->post('/register', [
            'name' => 'Calon Siswa Baru',
            'email' => 'calon@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertNotFound();
    }
}
