<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAuthorizationAndIdorTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_cannot_access_admin_or_portal_routes(): void
    {
        $this->get('/admin/posts')->assertRedirect('/login');
        $this->get('/admin/settings')->assertRedirect('/login');
        $this->get('/admin/finance')->assertRedirect('/login');
        $this->get('/portal')->assertRedirect('/login');
    }

    public function test_student_role_cannot_access_admin_endpoints(): void
    {
        $studentUser = User::query()->where('email', 'siswa@sekolah.sch.id')->first();
        $this->assertNotNull($studentUser);

        $this->actingAs($studentUser)->get('/admin/posts')->assertForbidden();
        $this->actingAs($studentUser)->get('/admin/settings')->assertForbidden();
        $this->actingAs($studentUser)->get('/admin/finance')->assertForbidden();
        $this->actingAs($studentUser)->get('/admin/ppdb/registrations')->assertForbidden();
    }

    public function test_super_admin_can_access_admin_modules(): void
    {
        $admin = User::query()->where('email', 'admin@sekolah.sch.id')->first();
        $this->assertNotNull($admin);

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/posts')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
        $this->actingAs($admin)->get('/admin/academic/master')->assertOk();
        $this->actingAs($admin)->get('/admin/finance')->assertOk();
        $this->actingAs($admin)->get('/admin/integrations')->assertOk();
    }

    public function test_student_cannot_pay_another_students_invoice_idor_protection(): void
    {
        Storage::fake('public');

        $studentUser = User::query()->where('email', 'siswa@sekolah.sch.id')->first();
        $this->assertNotNull($studentUser);

        $otherUser = User::factory()->create();
        $otherUser->assignRole('siswa');

        $otherStudent = Student::query()->create([
            'user_id' => $otherUser->id,
            'nis' => '9999001',
            'nisn' => '0099990001',
            'gender' => 'P',
            'birth_place' => 'Bandung',
            'birth_date' => '2010-01-01',
            'religion' => 'Islam',
            'status' => 'aktif',
        ]);

        $otherInvoice = Invoice::query()->create([
            'student_id' => $otherStudent->id,
            'invoice_number' => 'INV-IDOR-TEST-01',
            'title' => 'SPP Uji IDOR',
            'type' => 'spp',
            'amount' => 250000,
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => 'unpaid',
        ]);

        $this->actingAs($studentUser)
            ->post("/portal/invoices/{$otherInvoice->id}/pay", [
                'payment_method' => 'qris_static',
                'proof_file' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertForbidden();
    }
}
