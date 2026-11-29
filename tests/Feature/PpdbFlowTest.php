<?php

namespace Tests\Feature;

use App\Models\PpdbRegistration;
use App\Models\PpdbWave;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PpdbFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_applicant_can_register_and_admin_can_verify(): void
    {
        $wave = PpdbWave::query()->where('is_active', true)->first();
        if (! $wave) {
            $wave = PpdbWave::query()->create([
                'name' => 'Gelombang Uji',
                'academic_year' => '2026/2027',
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->addDays(10)->toDateString(),
                'announcement_date' => now()->addDays(15)->toDateString(),
                'quota' => 100,
                'is_active' => true,
            ]);
        }

        $response = $this->post('/ppdb/daftar', [
            'entry_track' => 'zonasi',
            'full_name' => 'Calon Siswa Uji',
            'nisn' => '0088776655',
            'nik' => '3201010101100001',
            'gender' => 'L',
            'birth_place' => 'Bekasi',
            'birth_date' => '2011-03-10',
            'religion' => 'Islam',
            'address' => 'Jl. Kenanga No. 5',
            'distance_to_school' => 450,
            'previous_school_name' => 'SMPN 1 Harapan',
            'average_report_score' => 88.5,
            'parent_phone' => '6281234567891',
        ]);

        $response->assertRedirect();
        $registration = PpdbRegistration::query()->where('nisn', '0088776655')->first();
        $this->assertNotNull($registration);
        $this->assertSame('pending', $registration->status);

        $admin = User::query()->where('email', 'admin@sekolah.sch.id')->first();
        $this->assertNotNull($admin);

        $this->actingAs($admin)
            ->patch("/admin/ppdb/registrations/{$registration->id}/verify", [
                'status' => 'passed',
                'final_score' => 90,
                'verification_notes' => 'Berkas lengkap',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('ppdb_registrations', [
            'id' => $registration->id,
            'status' => 'passed',
        ]);
    }
}
