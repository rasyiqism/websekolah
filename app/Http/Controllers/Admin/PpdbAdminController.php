<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PpdbDocument;
use App\Models\PpdbRegistration;
use App\Models\PpdbWave;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PpdbAdminController extends Controller
{
    public function waves(): Response
    {
        return Inertia::render('admin/ppdb/Waves', [
            'waves' => PpdbWave::query()->withCount('registrations')->latest()->get(),
        ]);
    }

    public function storeWave(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'academic_year' => ['required', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'announcement_date' => ['required', 'date'],
            'quota' => ['required', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        if ($validated['is_active'] ?? false) {
            PpdbWave::query()->update(['is_active' => false]);
        }

        PpdbWave::query()->create($validated);

        return back()->with('success', 'Gelombang PPDB berhasil ditambahkan.');
    }

    public function toggleWave(PpdbWave $wave): RedirectResponse
    {
        $newState = ! $wave->is_active;
        if ($newState) {
            PpdbWave::query()->where('id', '!=', $wave->id)->update(['is_active' => false]);
        }
        $wave->update(['is_active' => $newState]);

        return back()->with('success', 'Status gelombang PPDB diperbarui.');
    }

    public function updateWave(Request $request, PpdbWave $wave): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'academic_year' => ['required', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'announcement_date' => ['required', 'date'],
            'quota' => ['required', 'integer', 'min:1'],
        ]);

        $wave->update($validated);

        return back()->with('success', 'Gelombang PPDB berhasil diperbarui.');
    }

    public function destroyWave(PpdbWave $wave): RedirectResponse
    {
        if ($wave->registrations()->exists()) {
            return back()->with('error', 'Gelombang yang sudah memiliki pendaftar tidak dapat dihapus.');
        }

        $wave->delete();

        return back()->with('success', 'Gelombang PPDB dihapus.');
    }

    public function registrations(Request $request): Response
    {
        $query = PpdbRegistration::query()->with('wave:id,name,academic_year');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('registration_number', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('entry_track')) {
            $query->where('entry_track', $request->string('entry_track')->toString());
        }

        return Inertia::render('admin/ppdb/Registrations', [
            'registrations' => $query->latest()->paginate(15)->withQueryString(),
            'filters' => $request->only(['search', 'status', 'entry_track']),
        ]);
    }

    public function show(PpdbRegistration $registration): Response
    {
        return Inertia::render('admin/ppdb/Show', [
            'registration' => $registration->load(['wave', 'documents', 'verifier:id,name']),
        ]);
    }

    public function verify(Request $request, PpdbRegistration $registration): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,verified,passed,reserve,rejected'],
            'final_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'verification_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $registration->update([
            'status' => $validated['status'],
            'final_score' => $validated['final_score'] ?? $registration->final_score,
            'verification_notes' => $validated['verification_notes'] ?? null,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        return back()->with('success', 'Status verifikasi pendaftar berhasil disimpan.');
    }

    public function verifyDocument(PpdbDocument $document): RedirectResponse
    {
        $document->update(['is_valid' => ! $document->is_valid]);

        return back()->with('success', 'Status validitas berkas diperbarui.');
    }

    public function enrollStudent(PpdbRegistration $registration): RedirectResponse
    {
        if ($registration->status !== 'passed') {
            return back()->with('error', 'Hanya pendaftar berstatus Lolos Seleksi yang dapat dikonversi menjadi siswa aktif.');
        }

        DB::transaction(function () use ($registration): void {
            if ($registration->user_id) {
                $user = User::query()->find($registration->user_id);
                if ($user && ! $user->hasRole('siswa')) {
                    $user->syncRoles(['siswa']);
                }
            } else {
                $email = Str::slug($registration->nisn).'@siswa.sekolah.sch.id';
                $user = User::query()->firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => $registration->full_name,
                        'username' => $registration->nisn,
                        'phone' => $registration->parent_phone,
                        'password' => Hash::make($registration->nisn),
                        'email_verified_at' => now(),
                        'is_active' => true,
                    ]
                );
                $user->assignRole('siswa');
                $registration->update(['user_id' => $user->id]);
            }

            if ($user) {
                $generatedNis = now()->format('Y').str_pad((string) $registration->id, 4, '0', STR_PAD_LEFT);
                $parentName = $registration->father_name ?: $registration->mother_name;

                Student::query()->updateOrCreate(
                    ['nisn' => $registration->nisn],
                    [
                        'user_id' => $user->id,
                        'nis' => Student::query()->where('nisn', $registration->nisn)->value('nis') ?? $generatedNis,
                        'nik' => $registration->nik,
                        'gender' => $registration->gender,
                        'birth_place' => $registration->birth_place,
                        'birth_date' => $registration->birth_date,
                        'religion' => $registration->religion,
                        'address' => $registration->address,
                        'parent_name' => $parentName,
                        'parent_phone' => $registration->parent_phone,
                        'status' => 'aktif',
                    ]
                );
            }
        });

        return back()->with('success', "Akun dan data induk siswa aktif berhasil dibuat untuk {$registration->full_name}.");
    }

    public function exportCsv(): StreamedResponse
    {
        $registrations = PpdbRegistration::query()->with('wave')->latest()->get();

        return response()->streamDownload(function () use ($registrations): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'No Pendaftaran',
                'Gelombang',
                'Jalur',
                'Nama Lengkap',
                'NISN',
                'NIK',
                'L/P',
                'Asal Sekolah',
                'Nilai Rapor',
                'Skor Akhir',
                'Status',
                'No HP Ortu',
            ]);

            foreach ($registrations as $reg) {
                fputcsv($handle, [
                    $reg->registration_number,
                    $reg->wave?->name,
                    $reg->entry_track,
                    $reg->full_name,
                    $reg->nisn,
                    $reg->nik,
                    $reg->gender,
                    $reg->previous_school_name,
                    $reg->average_report_score,
                    $reg->final_score,
                    $reg->status,
                    $reg->parent_phone,
                ]);
            }

            fclose($handle);
        }, 'data-pendaftar-ppdb-'.now()->format('Ymd').'.csv');
    }
}
