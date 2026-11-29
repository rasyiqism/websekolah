<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\SchoolClass;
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

        $students = [];
        $existing = [];
        $monthlySummary = [];

        if ($selectedClassId) {
            $class = SchoolClass::query()->with('students.user:id,name')->find($selectedClassId);
            if ($class) {
                $students = $class->students;
                $existing = Attendance::query()
                    ->where('class_id', $selectedClassId)
                    ->where('date', $date)
                    ->get()
                    ->keyBy('student_id');

                $monthRecords = Attendance::query()
                    ->where('class_id', $selectedClassId)
                    ->where('date', 'like', "{$month}%")
                    ->get()
                    ->groupBy('student_id');

                foreach ($students as $student) {
                    $recs = $monthRecords->get($student->id, collect());
                    $total = $recs->count();
                    $hadir = $recs->where('status', 'hadir')->count();
                    $monthlySummary[$student->id] = [
                        'hadir' => $hadir,
                        'sakit' => $recs->where('status', 'sakit')->count(),
                        'izin' => $recs->where('status', 'izin')->count(),
                        'alpa' => $recs->where('status', 'alpa')->count(),
                        'percentage' => $total > 0 ? round(($hadir / $total) * 100, 1) : 100,
                    ];
                }
            }
        }

        return Inertia::render('admin/academic/Attendance', [
            'classes' => $classes,
            'selectedClassId' => $selectedClassId,
            'date' => $date,
            'month' => $month,
            'students' => $students,
            'existing' => $existing,
            'monthlySummary' => $monthlySummary,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'exists:classes,id'],
            'date' => ['required', 'date'],
            'records' => ['required', 'array'],
            'records.*.student_id' => ['required', 'exists:students,id'],
            'records.*.status' => ['required', 'in:hadir,sakit,izin,alpa'],
            'records.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($validated['records'] as $rec) {
            Attendance::query()->updateOrCreate(
                [
                    'student_id' => $rec['student_id'],
                    'date' => $validated['date'],
                ],
                [
                    'class_id' => $validated['class_id'],
                    'status' => $rec['status'],
                    'notes' => $rec['notes'] ?? null,
                    'recorded_by' => $request->user()->id,
                ]
            );
        }

        return back()->with('success', 'Presensi harian berhasil disimpan.');
    }
}
