<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\User;
use App\Services\SpreadsheetReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeacherManagementController extends Controller
{
    public function teachers(): Response
    {
        return Inertia::render('admin/academic/Teachers', [
            'teachers' => Teacher::query()->with('user:id,name,email')->latest()->paginate(15),
        ]);
    }

    public function downloadTeacherCsvTemplate(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['nama', 'email', 'nip', 'nuptk', 'gender', 'no_hp', 'mapel_jurusan', 'status_kepegawaian']);
            fputcsv($handle, ['Budi Santoso, S.Pd', 'budi.guru@sekolah.sch.id', '198501012010011001', '1234567890123456', 'L', '6281234567890', 'Matematika', 'PNS']);
            fclose($handle);
        }, 'template-import-guru.csv');
    }

    /**
     * Import massal guru/GTK dari file Excel (.xlsx) atau CSV (kompatibel ekspor Dapodik, EMIS GTK, SIMPATIKA, & template standar).
     */
    public function importTeachersCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ]);

        $uploaded = $request->file('csv_file');
        $rows = SpreadsheetReader::readAssociative(
            $uploaded->getRealPath(),
            $uploaded->getClientOriginalExtension(),
            ['nama', 'nama_lengkap', 'nuptk', 'nip', 'status_kepegawaian', 'jk', 'jenis_kelamin']
        );

        $count = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, &$count, &$skipped): void {
            foreach ($rows as $row) {
                $name = SpreadsheetReader::pick($row, ['nama', 'nama_lengkap', 'nama_guru', 'nama_ptk', 'nama_gtk']);
                if (! $name) {
                    $skipped++;

                    continue;
                }

                $nip = SpreadsheetReader::pick($row, ['nip']);
                $nuptk = SpreadsheetReader::pick($row, ['nuptk']);
                $identifier = $nuptk ?? $nip ?? substr(md5($name), 0, 10);
                $email = SpreadsheetReader::pick($row, ['email', 'e_mail']) ?? "{$identifier}@guru.sekolah.sch.id";

                $exists = User::query()->where('email', $email)->exists()
                    || ($nuptk && Teacher::query()->where('nuptk', $nuptk)->exists())
                    || ($nip && Teacher::query()->where('nip', $nip)->exists());

                if ($exists) {
                    $skipped++;

                    continue;
                }

                $rawGender = strtoupper((string) SpreadsheetReader::pick($row, ['jk', 'gender', 'jenis_kelamin'], 'L'));
                $gender = str_starts_with($rawGender, 'P') ? 'P' : 'L';
                $phone = SpreadsheetReader::pick($row, ['no_hp', 'hp', 'nomor_telepon_seluler', 'telepon']);
                $major = SpreadsheetReader::pick($row, ['mapel_jurusan', 'bidang_studi', 'bidang_studi_terakhir', 'mata_pelajaran', 'mapel', 'jurusan']);
                $rawStatus = strtoupper((string) SpreadsheetReader::pick($row, ['status_kepegawaian', 'status'], 'GTT'));
                $status = match (true) {
                    str_contains($rawStatus, 'PNS') => 'PNS',
                    str_contains($rawStatus, 'PPPK') => 'PPPK',
                    str_contains($rawStatus, 'YAYASAN') || str_contains($rawStatus, 'GTY') => 'Yayasan',
                    str_contains($rawStatus, 'STAF') || str_contains($rawStatus, 'TENAGA') => 'Staf',
                    default => 'GTT',
                };

                $user = User::query()->create([
                    'name' => $name,
                    'email' => $email,
                    'username' => $nip ?: ($nuptk ?: explode('@', $email)[0]),
                    'password' => Hash::make($nip ?: ($nuptk ?: 'guru12345')),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]);
                $user->assignRole('guru');

                Teacher::query()->create([
                    'user_id' => $user->id,
                    'nip' => $nip,
                    'nuptk' => $nuptk,
                    'gender' => $gender,
                    'phone' => $phone,
                    'major' => $major,
                    'employment_status' => $status,
                ]);
                $count++;
            }
        });

        return back()->with('success', "{$count} data guru berhasil diimpor ({$skipped} baris dilewati).");
    }

    public function storeTeacher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'nip' => ['nullable', 'string', 'max:50', 'unique:teachers,nip'],
            'nuptk' => ['nullable', 'string', 'max:50', 'unique:teachers,nuptk'],
            'gender' => ['required', 'in:L,P'],
            'phone' => ['nullable', 'string', 'max:30'],
            'major' => ['nullable', 'string', 'max:100'],
            'employment_status' => ['required', 'in:PNS,PPPK,GTT,Yayasan,Staf'],
        ]);

        DB::transaction(function () use ($validated): void {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_active' => true,
            ]);
            $user->assignRole('guru');

            Teacher::query()->create([
                'user_id' => $user->id,
                'nip' => $validated['nip'] ?? null,
                'nuptk' => $validated['nuptk'] ?? null,
                'gender' => $validated['gender'],
                'phone' => $validated['phone'] ?? null,
                'major' => $validated['major'] ?? null,
                'employment_status' => $validated['employment_status'],
            ]);
        });

        return back()->with('success', 'Data guru & tenaga kependidikan berhasil ditambahkan.');
    }

    public function updateTeacher(Request $request, Teacher $teacher): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($teacher->user_id)],
            'nip' => ['nullable', 'string', 'max:50', Rule::unique('teachers', 'nip')->ignore($teacher->id)],
            'nuptk' => ['nullable', 'string', 'max:50', Rule::unique('teachers', 'nuptk')->ignore($teacher->id)],
            'gender' => ['required', 'in:L,P'],
            'phone' => ['nullable', 'string', 'max:30'],
            'major' => ['nullable', 'string', 'max:100'],
            'employment_status' => ['required', 'in:PNS,PPPK,GTT,Yayasan,Staf'],
        ]);

        DB::transaction(function () use ($teacher, $validated): void {
            $teacher->user?->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);

            $teacher->update([
                'nip' => $validated['nip'] ?? null,
                'nuptk' => $validated['nuptk'] ?? null,
                'gender' => $validated['gender'],
                'phone' => $validated['phone'] ?? null,
                'major' => $validated['major'] ?? null,
                'employment_status' => $validated['employment_status'],
            ]);
        });

        return back()->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroyTeacher(Teacher $teacher): RedirectResponse
    {
        DB::transaction(function () use ($teacher): void {
            $user = $teacher->user;
            $teacher->delete();
            $user?->delete();
        });

        return back()->with('success', 'Data guru dihapus.');
    }
}
