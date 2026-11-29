<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\LessonPeriod;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\SchoolHoliday;
use App\Models\Setting;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\AcademicCalendar;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AcademicMasterController extends Controller
{
    public function index(): Response
    {
        $teachers = Teacher::query()->with('user:id,name')->get();
        $schedules = Schedule::query()
            ->with(['schoolClass:id,name,schedule_group', 'subject:id,name', 'teacher.user:id,name'])
            ->orderByRaw(AcademicCalendar::dayOrderSql())
            ->orderBy('period_start')
            ->orderBy('start_time')
            ->get();

        $teacherJpSummary = $teachers->map(function (Teacher $teacher) use ($schedules): array {
            $teacherSchedules = $schedules->where('teacher_id', $teacher->id);

            return [
                'teacher_id' => $teacher->id,
                'name' => $teacher->user?->name ?? '-',
                'total_jp' => (int) $teacherSchedules->sum('period_count'),
                'classes_count' => $teacherSchedules->pluck('class_id')->unique()->count(),
            ];
        })->sortByDesc('total_jp')->values();

        return Inertia::render('admin/academic/Master', [
            'academicYears' => AcademicYear::query()->latest()->get(),
            'classes' => SchoolClass::query()
                ->with(['academicYear:id,name,semester', 'homeroomTeacher.user:id,name'])
                ->withCount(['students', 'schedules'])
                ->withSum('schedules as total_jp', 'period_count')
                ->latest()
                ->get(),
            'subjects' => Subject::query()->orderBy('name')->get(),
            'schedules' => $schedules,
            'teachers' => $teachers,
            'lessonPeriods' => LessonPeriod::query()->orderBy('group_name')->orderBy('sort_order')->orderBy('start_time')->get(),
            'holidays' => SchoolHoliday::query()->orderByDesc('start_date')->get(),
            'weeklyHolidays' => Setting::getAllCached()['weekly_holidays'] ?? 'jumat',
            'teacherJpSummary' => $teacherJpSummary,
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
            'schedule_group' => ['nullable', 'string', 'max:80'],
        ]);

        SchoolClass::query()->create([
            ...$validated,
            'schedule_group' => $validated['schedule_group'] ?: 'Umum',
        ]);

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
            'schedule_group' => ['nullable', 'string', 'max:80'],
        ]);

        $schoolClass->update([
            ...$validated,
            'schedule_group' => $validated['schedule_group'] ?: 'Umum',
        ]);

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
            'day_of_week' => ['required', 'in:sabtu,ahad,senin,selasa,rabu,kamis,jumat'],
            'period_start' => ['nullable', 'integer', 'min:1', 'max:20'],
            'period_count' => ['nullable', 'integer', 'min:1', 'max:10'],
            'start_time' => ['nullable'],
            'end_time' => ['nullable'],
            'room' => ['nullable', 'string', 'max:80'],
        ]);

        $schoolClass = SchoolClass::query()->findOrFail($validated['class_id']);
        $periodStart = (int) ($validated['period_start'] ?? 1);
        $periodCount = (int) ($validated['period_count'] ?? 1);
        $periodEnd = $periodStart + $periodCount - 1;

        $startTime = $validated['start_time'] ?? null;
        $endTime = $validated['end_time'] ?? null;

        $periods = LessonPeriod::query()
            ->where('group_name', $schoolClass->schedule_group)
            ->where('type', 'lesson')
            ->whereBetween('period_number', [$periodStart, $periodEnd])
            ->orderBy('period_number')
            ->get();

        if ($periods->isNotEmpty()) {
            if (! $startTime && ! $endTime && $periods->count() < $periodCount) {
                return back()->withErrors([
                    'period_count' => "Slot jam pelajaran grup '{$schoolClass->schedule_group}' belum lengkap (tersedia {$periods->count()} dari {$periodCount} JP).",
                ]);
            }
            $startTime = $startTime ?: $periods->first()->start_time;
            $endTime = $endTime ?: $periods->last()->end_time;
        }

        if (! $startTime || ! $endTime) {
            return back()->withErrors(['start_time' => 'Jam mulai & selesai wajib diisi jika slot JP grup rombel belum diatur.']);
        }

        $classConflict = Schedule::query()
            ->where('class_id', $validated['class_id'])
            ->where('day_of_week', $validated['day_of_week'])
            ->whereRaw('(period_start <= ? AND (period_start + period_count - 1) >= ?)', [$periodEnd, $periodStart])
            ->exists();

        if ($classConflict) {
            return back()->withErrors(['period_start' => 'Bentrok jadwal: rombel ini sudah memiliki mata pelajaran pada jam pelajaran tersebut.']);
        }

        $teacherConflict = Schedule::query()
            ->where('teacher_id', $validated['teacher_id'])
            ->where('day_of_week', $validated['day_of_week'])
            ->whereHas('schoolClass', fn ($q) => $q->where('academic_year_id', $schoolClass->academic_year_id))
            ->whereRaw('(period_start <= ? AND (period_start + period_count - 1) >= ?)', [$periodEnd, $periodStart])
            ->exists();

        if ($teacherConflict) {
            return back()->withErrors(['teacher_id' => 'Bentrok jadwal: guru ini sudah mengajar di kelas lain pada jam pelajaran tersebut.']);
        }

        Schedule::query()->create([
            'class_id' => $validated['class_id'],
            'subject_id' => $validated['subject_id'],
            'teacher_id' => $validated['teacher_id'],
            'day_of_week' => $validated['day_of_week'],
            'period_start' => $periodStart,
            'period_count' => $periodCount,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'room' => $validated['room'] ?? null,
        ]);

        return back()->with('success', 'Jadwal pelajaran berhasil ditambahkan.');
    }

    public function destroySchedule(Schedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return back()->with('success', 'Jadwal pelajaran dihapus.');
    }

    public function storeLessonPeriod(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'group_name' => ['required', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:80'],
            'period_number' => ['nullable', 'integer', 'min:1', 'max:20'],
            'type' => ['required', 'in:lesson,break'],
            'start_time' => ['required'],
            'end_time' => ['required'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
        ]);

        $start = Carbon::parse($validated['start_time']);
        $end = Carbon::parse($validated['end_time']);
        $duration = max(1, (int) $start->diffInMinutes($end, false));

        LessonPeriod::query()->create([
            'group_name' => $validated['group_name'],
            'name' => $validated['name'],
            'period_number' => $validated['type'] === 'lesson' ? ($validated['period_number'] ?? 1) : null,
            'type' => $validated['type'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'duration_minutes' => $duration,
            'sort_order' => $validated['sort_order'] ?? ((int) LessonPeriod::query()->where('group_name', $validated['group_name'])->max('sort_order') + 1),
        ]);

        return back()->with('success', 'Slot jam pelajaran / istirahat berhasil ditambahkan.');
    }

    public function destroyLessonPeriod(LessonPeriod $lessonPeriod): RedirectResponse
    {
        $lessonPeriod->delete();

        return back()->with('success', 'Slot jam pelajaran dihapus.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'type' => ['required', 'in:national,religious,school'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        SchoolHoliday::query()->create($validated);

        return back()->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function destroyHoliday(SchoolHoliday $holiday): RedirectResponse
    {
        $holiday->delete();

        return back()->with('success', 'Hari libur dihapus.');
    }

    public function updateWeeklyHolidays(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'days' => ['nullable', 'array'],
            'days.*' => ['in:sabtu,ahad,senin,selasa,rabu,kamis,jumat'],
        ]);

        Setting::setValue('weekly_holidays', implode(',', $validated['days'] ?? []), 'academic');

        return back()->with('success', 'Hari libur mingguan berhasil diperbarui.');
    }
}
