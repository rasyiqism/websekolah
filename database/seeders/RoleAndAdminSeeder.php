<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndAdminSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $roles = [
            'super-admin',
            'operator',
            'bendahara',
            'pustakawan',
            'panitia-ppdb',
            'guru',
            'wali-kelas',
            'siswa',
            'orang-tua',
            'calon-siswa',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        // Default demo users matching README.md
        $accounts = [
            [
                'name' => 'Administrator Sekolah',
                'email' => 'admin@sekolah.sch.id',
                'username' => 'admin',
                'role' => 'super-admin',
            ],
            [
                'name' => 'Operator Humas',
                'email' => 'humas@sekolah.sch.id',
                'username' => 'humas',
                'role' => 'operator',
            ],
            [
                'name' => 'Guru Pengajar',
                'email' => 'guru@sekolah.sch.id',
                'username' => 'guru',
                'role' => 'guru',
            ],
            [
                'name' => 'Siswa Aktif',
                'email' => 'siswa@sekolah.sch.id',
                'username' => 'siswa',
                'role' => 'siswa',
            ],
            [
                'name' => 'Bendahara Sekolah',
                'email' => 'bendahara@sekolah.sch.id',
                'username' => 'bendahara',
                'role' => 'bendahara',
            ],
            [
                'name' => 'Pustakawan Sekolah',
                'email' => 'pustakawan@sekolah.sch.id',
                'username' => 'pustakawan',
                'role' => 'pustakawan',
            ],
        ];

        foreach ($accounts as $acc) {
            $user = User::query()->firstOrCreate(
                ['email' => $acc['email']],
                [
                    'name' => $acc['name'],
                    'username' => $acc['username'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]
            );

            if (! $user->hasRole($acc['role'])) {
                $user->assignRole($acc['role']);
            }
        }

        // Default School Settings
        $defaultSettings = [
            ['key_name' => 'school_name', 'value' => 'SMA Negeri 1 Harapan', 'group_name' => 'general', 'input_type' => 'text'],
            ['key_name' => 'school_tagline', 'value' => 'Unggul dalam Prestasi, Santun dalam Pekerti', 'group_name' => 'general', 'input_type' => 'text'],
            ['key_name' => 'school_npsn', 'value' => '20200001', 'group_name' => 'general', 'input_type' => 'text'],
            ['key_name' => 'school_accreditation', 'value' => 'A (Unggul)', 'group_name' => 'general', 'input_type' => 'text'],
            ['key_name' => 'school_address', 'value' => 'Jl. Pendidikan No. 1, Kota Harapan', 'group_name' => 'contact', 'input_type' => 'textarea'],
            ['key_name' => 'school_phone', 'value' => '', 'group_name' => 'contact', 'input_type' => 'text'],
            ['key_name' => 'school_email', 'value' => 'info@sekolah.sch.id', 'group_name' => 'contact', 'input_type' => 'text'],
            ['key_name' => 'primary_color', 'value' => '#1e40af', 'group_name' => 'branding', 'input_type' => 'text'],
            ['key_name' => 'ppdb_is_open', 'value' => '1', 'group_name' => 'ppdb', 'input_type' => 'boolean'],
        ];

        foreach ($defaultSettings as $setting) {
            Setting::query()->firstOrCreate(
                ['key_name' => $setting['key_name']],
                $setting
            );
        }

        Setting::clearCache();
    }
}
