<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Services\AcademicCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeacherAttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $date = $request->string('date')->toString() ?: now()->toDateString();
        $month = $request->string('month')->toString() ?: now()->format('Y-m');
        $dayName = AcademicCalendar::dayOfWeekIndonesian($date);
        $user = $request->user();
        $isAdminOrOperator = $user?->hasAnyRole(['super-admin', 'operator']) ?? false;
        $teacherId = $request->integer('teacher_id');
        if (! $teacherId && ! $isAdminOrOperator) {
            $teacherId = $user?->teacher?->id ?? 0;
        }
        $classId = $request->integer('class_id');

        $activeYearId = AcademicYear::query()->where('is_active', true)->value('id');

        $schedules = Schedule::query()
            ->with(['schoolClass:id,name,schedule_group', 'subject:id,name', 'teacher.user:id,name'])
            ->where('day_of_week', $dayName)
            ->when($activeYearId, fn ($q) => $q->whereHas('schoolClass', fn ($c) => $c->where('academic_year_id', $activeYearId)))
            ->when($teacherId, fn ($q) => $q->where('teacher_id', $teacherId))
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->orderBy('period_start')
            ->orderBy('start_time')
            ->get();

        $existing = TeacherAttendance::query()
            ->where('date', $date)
            ->get()
            ->keyBy('schedule_id');

        $monthRecords = TeacherAttendance::query()
            ->where('date', 'like', "{$month}%")
            ->get()
            ->groupBy('teacher_id');

        $weeklyJpByTeacher = Schedule::query()
            ->when($activeYearId, fn ($q) => $q->whereHas('schoolClass', fn ($c) => $c->where('academic_year_id', $activeYearId)))
            ->selectRaw('teacher_id, COALESCE(SUM(period_count), 0) as weekly_jp')
            ->groupBy('teacher_id')
            ->pluck('weekly_jp', 'teacher_id');

        $teachers = Teacher::query()->with('user:id,name')->get();
        $monthlySummary = $teachers->map(function (Teacher $teacher) use ($monthRecords, $weeklyJpByTeacher): array {
            $recs = $monthRecords->get($teacher->id, collect());

            return [
                'teacher_id' => $teacher->id,
                'name' => $teacher->user?->name ?? '-',
                'nip' => $teacher->nip,
                'weekly_jp' => (int) ($weeklyJpByTeacher[$teacher->id] ?? 0),
                'hadir_jp' => (int) $recs->where('status', 'hadir')->sum('period_count'),
                'izin_jp' => (int) $recs->where('status', 'izin')->sum('period_count'),
                'sakit_jp' => (int) $recs->where('status', 'sakit')->sum('period_count'),
                'alpa_jp' => (int) $recs->where('status', 'alpa')->sum('period_count'),
                'digantikan_jp' => (int) $recs->where('status', 'digantikan')->sum('period_count'),
            ];
        })->values();

        return Inertia::render('admin/academic/TeacherAttendance', [
            'date' => $date,
            'dayName' => $dayName,
            'month' => $month,
            'holiday' => AcademicCalendar::holidayInfoForDate($date),
            'schedules' => $schedules,
            'existing' => $existing,
            'teachers' => $teachers,
            'classes' => SchoolClass::query()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'teacher_id' => $teacherId ? (string) $teacherId : '',
                'class_id' => $classId ? (string) $classId : '',
            ],
            'monthlySummary' => $monthlySummary,
        ]);
    }

    public function mySchedule(Request $request): Response
    {
        $user = $request->user();
        $canSelectTeacher = $user?->hasAnyRole(['super-admin', 'operator']) ?? false;
        $teachers = Teacher::query()->with('user:id,name')->get()->sortBy(fn (Teacher $t) => $t->user?->name ?? '')->values();

        $ownTeacherId = $user?->teacher?->id;
        $selectedTeacherId = $canSelectTeacher && $request->filled('teacher_id')
            ? $request->integer('teacher_id')
            : ($ownTeacherId ?: ($canSelectTeacher ? $teachers->first()?->id : null));

        $activeYearId = AcademicYear::query()->where('is_active', true)->value('id');
        $today = now()->toDateString();

        $schedules = $selectedTeacherId
            ? Schedule::query()
                ->with(['schoolClass:id,name', 'subject:id,name', 'teacher.user:id,name'])
                ->where('teacher_id', $selectedTeacherId)
                ->when($activeYearId, fn ($q) => $q->whereHas('schoolClass', fn ($c) => $c->where('academic_year_id', $activeYearId)))
                ->orderByRaw(AcademicCalendar::dayOrderSql())
                ->orderBy('period_start')
                ->orderBy('start_time')
                ->get()
            : collect();

        return Inertia::render('admin/academic/TeacherSchedule', [
            'schedules' => $schedules,
            'teachers' => $canSelectTeacher ? $teachers : [],
            'selectedTeacherId' => $selectedTeacherId,
            'canSelectTeacher' => $canSelectTeacher,
            'todayDayName' => AcademicCalendar::dayOfWeekIndonesian($today),
            'todayHoliday' => AcademicCalendar::holidayInfoForDate($today),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'records' => ['required', 'array'],
            'records.*.schedule_id' => ['required', 'exists:schedules,id'],
            'records.*.status' => ['required', 'in:hadir,izin,sakit,alpa,digantikan'],
            'records.*.substitute_teacher_id' => ['nullable', 'exists:teachers,id'],
            'records.*.teaching_topic' => ['nullable', 'string', 'max:255'],
            'records.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $schedules = Schedule::query()
            ->whereIn('id', collect($validated['records'])->pluck('schedule_id'))
            ->get()
            ->keyBy('id');

        foreach ($validated['records'] as $rec) {
            $sch = $schedules->get($rec['schedule_id']);
            if (! $sch) {
                continue;
            }

            TeacherAttendance::query()->updateOrCreate(
                [
                    'schedule_id' => $sch->id,
                    'date' => $validated['date'],
                ],
                [
                    'teacher_id' => $sch->teacher_id,
                    'class_id' => $sch->class_id,
                    'subject_id' => $sch->subject_id,
                    'period_start' => $sch->period_start,
                    'period_count' => $sch->period_count,
                    'status' => $rec['status'],
                    'substitute_teacher_id' => $rec['status'] === 'digantikan' ? ($rec['substitute_teacher_id'] ?? null) : null,
                    'teaching_topic' => $rec['teaching_topic'] ?? null,
                    'notes' => $rec['notes'] ?? null,
                    'recorded_by' => $request->user()->id,
                ]
            );
        }

        return back()->with('success', 'Presensi mengajar guru berhasil disimpan.');
    }
}
