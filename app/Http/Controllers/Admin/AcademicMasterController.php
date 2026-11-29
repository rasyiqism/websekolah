<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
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

class AcademicMasterController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/academic/Master', [
            'academicYears' => AcademicYear::query()->latest()->get(),
            'classes' => SchoolClass::query()
                ->with(['academicYear:id,name,semester', 'homeroomTeacher.user:id,name'])
                ->withCount('students')
                ->latest()
                ->get(),
            'subjects' => Subject::query()->orderBy('name')->get(),
            'schedules' => Schedule::query()
                ->with(['schoolClass:id,name', 'subject:id,name', 'teacher.user:id,name'])
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get(),
            'teachers' => Teacher::query()->with('user:id,name')->get(),
        ]);
    }

    public function storeAcademicYear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'semester' => ['required', 'in:ganjil,genap'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_active' => ['boolean'],
        ]);

        if ($validated['is_active'] ?? false) {
            AcademicYear::query()->update(['is_active' => false]);
        }

        AcademicYear::query()->create($validated);

        return back()->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function activateAcademicYear(AcademicYear $academicYear): RedirectResponse
    {
        AcademicYear::query()->update(['is_active' => false]);
        $academicYear->update(['is_active' => true]);

        return back()->with('success', "Tahun ajaran {$academicYear->name} ({$academicYear->semester}) diaktifkan.");
    }

    public function destroyAcademicYear(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->classes()->exists()) {
            return back()->with('error', 'Tahun ajaran yang memiliki kelas tidak dapat dihapus.');
        }

        $academicYear->delete();

        return back()->with('success', 'Tahun ajaran dihapus.');
    }

    public function storeClass(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'homeroom_teacher_id' => ['nullable', 'exists:teachers,id'],
            'grade_level' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:100'],
            'major' => ['nullable', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1'],
        ]);

        SchoolClass::query()->create($validated);

        return back()->with('success', 'Kelas / Rombel berhasil ditambahkan.');
    }

    public function updateClass(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'homeroom_teacher_id' => ['nullable', 'exists:teachers,id'],
            'grade_level' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:100'],
            'major' => ['nullable', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1'],
        ]);

        $schoolClass->update($validated);

        return back()->with('success', 'Kelas / Rombel berhasil diperbarui.');
    }

    public function destroyClass(SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->delete();

        return back()->with('success', 'Kelas / Rombel dihapus.');
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:subjects,code'],
            'name' => ['required', 'string', 'max:150'],
            'group_type' => ['required', 'in:wajib,pilihan,muatan_lokal'],
            'passing_grade' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        Subject::query()->create($validated);

        return back()->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function updateSubject(Request $request, Subject $subject): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('subjects', 'code')->ignore($subject->id)],
            'name' => ['required', 'string', 'max:150'],
            'group_type' => ['required', 'in:wajib,pilihan,muatan_lokal'],
            'passing_grade' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $subject->update($validated);

        return back()->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroySubject(Subject $subject): RedirectResponse
    {
        $subject->delete();

        return back()->with('success', 'Mata pelajaran dihapus.');
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'exists:classes,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'teacher_id' => ['required', 'exists:teachers,id'],
            'day_of_week' => ['required', 'in:senin,selasa,rabu,kamis,jumat,sabtu'],
            'start_time' => ['required'],
            'end_time' => ['required'],
        ]);

        Schedule::query()->create($validated);

        return back()->with('success', 'Jadwal pelajaran berhasil ditambahkan.');
    }

    public function destroySchedule(Schedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return back()->with('success', 'Jadwal pelajaran dihapus.');
    }

    public function students(Request $request): Response
    {
        $query = Student::query()->with(['user:id,name,email', 'classes:id,name']);

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('nis', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('class_id')) {
            $classFilter = $request->string('class_id')->toString();
            if ($classFilter === 'unassigned') {
                $query->whereDoesntHave('classes');
            } else {
                $query->whereHas('classes', fn ($c) => $c->where('classes.id', (int) $classFilter));
            }
        }

        return Inertia::render('admin/academic/Students', [
            'students' => $query->latest()->paginate(15)->withQueryString(),
            'classes' => SchoolClass::query()->orderBy('name')->get(),
            'filters' => $request->only(['search', 'class_id']),
        ]);
    }

    public function bulkAssignClass(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
            'class_id' => ['required', 'exists:classes,id'],
        ]);

        DB::transaction(function () use ($validated): void {
            $students = Student::query()->whereIn('id', $validated['student_ids'])->get();
            foreach ($students as $student) {
                $student->classes()->sync([$validated['class_id']]);
            }
        });

        $count = count($validated['student_ids']);

        return back()->with('success', "{$count} siswa berhasil ditempatkan ke kelas terpilih.");
    }

    public function storeStudent(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'nis' => ['required', 'string', 'max:30', 'unique:students,nis'],
            'nisn' => ['required', 'string', 'max:30', 'unique:students,nisn'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date'],
            'religion' => ['required', 'string', 'max:50'],
            'parent_name' => ['nullable', 'string', 'max:150'],
            'parent_phone' => ['nullable', 'string', 'max:30'],
            'class_id' => ['nullable', 'exists:classes,id'],
        ]);

        DB::transaction(function () use ($validated): void {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'username' => $validated['nisn'],
                'password' => Hash::make($validated['nisn']),
                'email_verified_at' => now(),
                'is_active' => true,
            ]);
            $user->assignRole('siswa');

            $student = Student::query()->create([
                'user_id' => $user->id,
                'nis' => $validated['nis'],
                'nisn' => $validated['nisn'],
                'gender' => $validated['gender'],
                'birth_place' => $validated['birth_place'],
                'birth_date' => $validated['birth_date'],
                'religion' => $validated['religion'],
                'parent_name' => $validated['parent_name'] ?? null,
                'parent_phone' => $validated['parent_phone'] ?? null,
                'status' => 'aktif',
            ]);

            if (! empty($validated['class_id'])) {
                $student->classes()->attach($validated['class_id']);
            }
        });

        return back()->with('success', 'Data induk siswa berhasil ditambahkan.');
    }

    public function updateStudent(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($student->user_id)],
            'nis' => ['required', 'string', 'max:30', Rule::unique('students', 'nis')->ignore($student->id)],
            'nisn' => ['required', 'string', 'max:30', Rule::unique('students', 'nisn')->ignore($student->id)],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date'],
            'religion' => ['required', 'string', 'max:50'],
            'parent_name' => ['nullable', 'string', 'max:150'],
            'parent_phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'in:aktif,lulus,mutasi,drop_out'],
            'class_id' => ['nullable', 'exists:classes,id'],
        ]);

        DB::transaction(function () use ($student, $validated): void {
            $student->user?->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'username' => $validated['nisn'],
            ]);

            $student->update([
                'nis' => $validated['nis'],
                'nisn' => $validated['nisn'],
                'gender' => $validated['gender'],
                'birth_place' => $validated['birth_place'],
                'birth_date' => $validated['birth_date'],
                'religion' => $validated['religion'],
                'parent_name' => $validated['parent_name'] ?? null,
                'parent_phone' => $validated['parent_phone'] ?? null,
                'status' => $validated['status'],
            ]);

            if (array_key_exists('class_id', $validated)) {
                $student->classes()->sync($validated['class_id'] ? [$validated['class_id']] : []);
            }
        });

        return back()->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroyStudent(Student $student): RedirectResponse
    {
        DB::transaction(function () use ($student): void {
            $user = $student->user;
            $student->delete();
            $user?->delete();
        });

        return back()->with('success', 'Data siswa dihapus.');
    }

    public function exportStudentsCsv(): StreamedResponse
    {
        $students = Student::query()->with(['user:id,name,email', 'classes:id,name'])->orderBy('nis')->get();

        return response()->streamDownload(function () use ($students): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'NIS',
                'NISN',
                'Nama Lengkap',
                'L/P',
                'Tempat Lahir',
                'Tanggal Lahir',
                'Agama',
                'Nama Ortu/Wali',
                'No HP Ortu',
                'Rombel/Kelas',
                'Status',
            ]);

            foreach ($students as $student) {
                fputcsv($handle, [
                    $student->nis,
                    $student->nisn,
                    $student->user?->name,
                    $student->gender,
                    $student->birth_place,
                    $student->birth_date?->format('Y-m-d'),
                    $student->religion,
                    $student->parent_name,
                    $student->parent_phone,
                    $student->classes->pluck('name')->join(', '),
                    $student->status,
                ]);
            }

            fclose($handle);
        }, 'data-siswa-dapodik-emis-'.now()->format('Ymd').'.csv');
    }

    public function downloadStudentCsvTemplate(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['nis', 'nisn', 'nama', 'gender', 'tempat_lahir', 'tanggal_lahir', 'agama', 'nama_ortu', 'no_hp_ortu']);
            fputcsv($handle, ['20260001', '0091234567', 'Ahmad Fauzi', 'L', 'Jakarta', '2011-05-14', 'Islam', 'Budi Santoso', '6281234567890']);
            fclose($handle);
        }, 'template-import-siswa.csv');
    }

    /**
     * Import massal siswa dari file Excel (.xlsx) atau CSV (kompatibel ekspor Dapodik, EMIS 4.0, & template standar).
     */
    public function importStudentsCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
            'class_id' => ['nullable', 'exists:classes,id'],
        ]);

        $uploaded = $request->file('csv_file');
        $rows = SpreadsheetReader::readAssociative(
            $uploaded->getRealPath(),
            $uploaded->getClientOriginalExtension(),
            ['nama', 'nama_lengkap', 'nama_siswa', 'nisn', 'nipd', 'nis', 'nik']
        );

        $count = 0;
        $skipped = 0;
        $classLookup = SchoolClass::query()->pluck('id', 'name');

        DB::transaction(function () use ($rows, $request, $classLookup, &$count, &$skipped): void {
            foreach ($rows as $row) {
                $name = SpreadsheetReader::pick($row, ['nama', 'nama_lengkap', 'nama_siswa', 'nama_peserta_didik']);
                $nisn = SpreadsheetReader::pick($row, ['nisn']);
                $nis = SpreadsheetReader::pick($row, ['nipd', 'nis', 'nism', 'nis_lokal']) ?? $nisn;

                if (! $name || (! $nisn && ! $nis)) {
                    $skipped++;

                    continue;
                }

                $nisn = $nisn ?? $nis;
                $nis = $nis ?? $nisn;

                if (Student::query()->where('nisn', $nisn)->orWhere('nis', $nis)->exists()) {
                    $skipped++;

                    continue;
                }

                $rawGender = strtoupper((string) SpreadsheetReader::pick($row, ['jk', 'gender', 'jenis_kelamin', 'l_p'], 'L'));
                $gender = str_starts_with($rawGender, 'P') ? 'P' : 'L';
                $birthPlace = SpreadsheetReader::pick($row, ['tempat_lahir'], 'Indonesia') ?? 'Indonesia';
                $birthDate = SpreadsheetReader::normalizeDate(SpreadsheetReader::pick($row, ['tanggal_lahir', 'tgl_lahir']), '2010-01-01');
                $religion = SpreadsheetReader::pick($row, ['agama'], 'Islam') ?? 'Islam';
                $nik = SpreadsheetReader::pick($row, ['nik']);
                $address = SpreadsheetReader::pick($row, ['alamat', 'alamat_jalan']);
                $parentName = SpreadsheetReader::pick($row, ['nama_ortu', 'nama_ayah', 'nama_ibu', 'nama_wali']);
                $parentPhone = SpreadsheetReader::pick($row, ['no_hp_ortu', 'hp', 'no_hp', 'nomor_telepon_seluler', 'telepon']);

                $user = User::query()->firstOrCreate(
                    ['email' => $nisn.'@siswa.sekolah.sch.id'],
                    [
                        'name' => $name,
                        'username' => $nisn,
                        'password' => Hash::make($nisn),
                        'email_verified_at' => now(),
                        'is_active' => true,
                    ]
                );
                if (! $user->hasRole('siswa')) {
                    $user->assignRole('siswa');
                }

                $student = Student::query()->create([
                    'user_id' => $user->id,
                    'nis' => $nis,
                    'nisn' => $nisn,
                    'nik' => $nik,
                    'gender' => $gender,
                    'birth_place' => $birthPlace,
                    'birth_date' => $birthDate,
                    'religion' => $religion,
                    'address' => $address,
                    'parent_name' => $parentName,
                    'parent_phone' => $parentPhone,
                    'status' => 'aktif',
                ]);

                if ($request->filled('class_id')) {
                    $student->classes()->attach($request->integer('class_id'));
                } else {
                    $className = SpreadsheetReader::pick($row, ['rombel_saat_ini', 'rombel', 'kelas']);
                    if ($className && isset($classLookup[$className])) {
                        $student->classes()->attach($classLookup[$className]);
                    }
                }
                $count++;
            }
        });

        return back()->with('success', "{$count} data siswa berhasil diimpor ({$skipped} baris dilewati).");
    }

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
