<?php

namespace Database\Seeders;

use App\Models\PpdbWave;
use Illuminate\Database\Seeder;

class PpdbDemoSeeder extends Seeder
{
    public function run(): void
    {
        PpdbWave::query()->firstOrCreate(
            ['name' => 'Gelombang 1 - Tahun Ajaran 2026/2027'],
            [
                'academic_year' => '2026/2027',
                'start_date' => now()->subDays(10)->toDateString(),
                'end_date' => now()->addDays(30)->toDateString(),
                'announcement_date' => now()->addDays(35)->toDateString(),
                'quota' => 250,
                'is_active' => true,
            ]
        );
    }
}
