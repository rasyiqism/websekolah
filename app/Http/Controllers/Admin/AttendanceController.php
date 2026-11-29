<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\StudentLeaveRequest;
use App\Services\AcademicCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $classes = SchoolClass::query()->orderBy('name')->get();
        $selectedClassId = $request->integer('class_id') ?: ($classes->first()?->id ?? 0);
        $date = $request->string('date')->toString() ?: now()->toDateString();
        $month = $request->string('month')->toString() ?: now()->format('Y-m');
        $dayName = AcademicCalendar::dayOfWeekIndonesian($date);
        $selectedScheduleId = $request->integer('schedule_id');

        $daySchedules = collect();
        $selectedSchedule = null;
        $periodStart = 0;

        $students = [];
        $existing = [];
        $monthlySummary = [];
        $approvedLeaves = [];

        if ($selectedClassId) {
            $daySchedules = Schedule::query()
                ->with(['subject:id,name', 'teacher.user:id,name'])
                ->where('class_id', $selectedClassId)
                ->where('day_of_week', $dayName)
                ->orderBy('period_start')
                ->orderBy('start_time')
                ->get();

            if ($selectedScheduleId) {
                $selectedSchedule = $daySchedules->firstWhere('id', $selectedScheduleId);
                if ($selectedSchedule) {
                    $periodStart = (int) $selectedSchedule->period_start;
                } else {
                    $selectedScheduleId = 0;
                }
            }

            $class = SchoolClass::query()->with('students.user:id,name')->find($selectedClassId);
            if ($class) {
                $students = $class->students;
                $studentIds = $students->pluck('id');

                $existing = Attendance::query()
                    ->where('class_id', $selectedClassId)
                    ->where('date', $date)
                    ->where('period_start', $periodStart)
                    ->get()
                    ->keyBy('student_id');

                $approvedLeaves = StudentLeaveRequest::query()
                    ->whereIn('student_id', $studentIds)
                    ->where('status', 'approved')
                    ->whereDate('start_date', '<=', $date)
                    ->whereDate('end_date', '>=', $date)
                    ->get()
                    ->keyBy('student_id');

                $monthRecords = Attendance::query()
                    ->where('class_id', $selectedClassId)
                    ->where('date', 'like', "{$month}%")
                    ->get()
                    ->groupBy('student_id');

                foreach ($students as $student) {
                    $rawRecs = $monthRecords->get($student->id, collect());
                    // Avoid double-counting period_start=0 (auto-leave/daily) when per-schedule JP records exist on the same date
                    $recs = $rawRecs->groupBy(fn ($r) => (string) $r->date)->flatMap(function ($dayRecs) {
                        $hasPeriodRecords = $dayRecs->contains(fn ($r) => (int) $r->period_start > 0);

                        return $hasPeriodRecords ? $dayRecs->filter(fn ($r) => (int) $r->period_start > 0) : $dayRecs;
                    });
                    $totalJp = (int) $recs->sum('period_count');
                    $hadirJp = (int) $recs->where('status', 'hadir')->sum('period_count');
                    $monthlySummary[$student->id] = [
                        'hadir' => $recs->where('status', 'hadir')->count(),
                        'sakit' => $recs->where('status', 'sakit')->count(),
                        'izin' => $recs->where('status', 'izin')->count(),
                        'alpa' => $recs->where('status', 'alpa')->count(),
                        'hadir_jp' => $hadirJp,
                        'sakit_jp' => (int) $recs->where('status', 'sakit')->sum('period_count'),
                        'izin_jp' => (int) $recs->where('status', 'izin')->sum('period_count'),
                        'alpa_jp' => (int) $recs->where('status', 'alpa')->sum('period_count'),
                        'percentage' => $totalJp > 0 ? round(($hadirJp / $totalJp) * 100, 1) : 100,
                    ];
                }
            }
        }

        return Inertia::render('admin/academic/Attendance', [
            'classes' => $classes,
            'selectedClassId' => $selectedClassId,
            'date' => $date,
            'dayName' => $dayName,
            'month' => $month,
            'holiday' => AcademicCalendar::holidayInfoForDate($date),
            'daySchedules' => $daySchedules,
            'selectedScheduleId' => $selectedScheduleId,
            'students' => $students,
            'existing' => $existing,
            'approvedLeaves' => $approvedLeaves,
            'monthlySummary' => $monthlySummary,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'exists:classes,id'],
            'schedule_id' => ['nullable', 'exists:schedules,id'],
            'date' => ['required', 'date'],
            'records' => ['required', 'array'],
            'records.*.student_id' => ['required', 'exists:students,id'],
            'records.*.status' => ['required', 'in:hadir,sakit,izin,alpa'],
            'records.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $schedule = ! empty($validated['schedule_id'])
            ? Schedule::query()->find($validated['schedule_id'])
            : null;

        $periodStart = $schedule ? (int) $schedule->period_start : 0;
        $periodCount = $schedule ? (int) $schedule->period_count : 1;

        foreach ($validated['records'] as $rec) {
            Attendance::query()->updateOrCreate(
                [
                    'student_id' => $rec['student_id'],
                    'date' => $validated['date'],
                    'period_start' => $periodStart,
                ],
                [
                    'class_id' => $validated['class_id'],
                    'schedule_id' => $schedule?->id,
                    'period_count' => $periodCount,
                    'status' => $rec['status'],
                    'notes' => $rec['notes'] ?? null,
                    'recorded_by' => $request->user()->id,
                ]
            );
        }

        return back()->with('success', $schedule
            ? "Presensi {$schedule->subject?->name} ({$periodCount} JP) berhasil disimpan."
            : 'Presensi harian berhasil disimpan.');
    }
}
