<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Schedule;
use App\Models\StudentLeaveRequest;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\TeacherLeaveRequest;
use App\Services\AcademicCalendar;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LeaveRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $canReviewTeacherLeaves = $user?->hasAnyRole(['super-admin', 'operator']) ?? false;
        $ownTeacherId = $user?->teacher?->id;

        $studentLeaves = StudentLeaveRequest::query()
            ->with(['student.user:id,name', 'student.classes:id,name', 'reviewer:id,name'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('id')
            ->take(80)
            ->get();

        $teacherLeaves = TeacherLeaveRequest::query()
            ->with(['teacher.user:id,name', 'substituteTeacher.user:id,name', 'reviewer:id,name'])
            ->when(! $canReviewTeacherLeaves && $ownTeacherId, fn ($q) => $q->where('teacher_id', $ownTeacherId))
            ->when(! $canReviewTeacherLeaves && ! $ownTeacherId, fn ($q) => $q->whereRaw('1 = 0'))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('id')
            ->take(80)
            ->get();

        $teachers = Teacher::query()->with('user:id,name')->get()->sortBy(fn (Teacher $t) => $t->user?->name ?? '')->values();

        return Inertia::render('admin/academic/Leaves', [
            'initialTab' => $request->string('tab')->toString() ?: 'student',
            'studentLeaves' => $studentLeaves,
            'teacherLeaves' => $teacherLeaves,
            'teachers' => $teachers,
            'canReviewTeacherLeaves' => $canReviewTeacherLeaves,
            'ownTeacherId' => $ownTeacherId,
        ]);
    }

    public function storeTeacher(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isAdmin = $user?->hasAnyRole(['super-admin', 'operator']) ?? false;
        $ownTeacherId = $user?->teacher?->id;

        $validated = $request->validate([
            'teacher_id' => [$isAdmin ? 'required' : 'nullable', 'exists:teachers,id'],
            'type' => ['required', 'in:sakit,izin,cuti,dinas'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:255'],
            'substitute_teacher_id' => ['nullable', 'exists:teachers,id'],
            'attachment_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ]);

        $teacherId = $isAdmin ? (int) $validated['teacher_id'] : (int) $ownTeacherId;
        if (! $teacherId) {
            return back()->with('error', 'Akun Anda belum terhubung ke data guru.');
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment_file')) {
            $attachmentPath = '/storage/'.$request->file('attachment_file')->store('teacher-leave-attachments', 'public');
        }

        TeacherLeaveRequest::query()->create([
            'teacher_id' => $teacherId,
            'type' => $validated['type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'reason' => $validated['reason'],
            'substitute_teacher_id' => $validated['substitute_teacher_id'] ?: null,
            'attachment_path' => $attachmentPath,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Pengajuan izin guru berhasil dikirim.');
    }

    public function reviewTeacher(Request $request, TeacherLeaveRequest $teacherLeaveRequest): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(['super-admin', 'operator']), 403);

        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'review_notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $teacherLeaveRequest, $validated): void {
            $teacherLeaveRequest->update([
                'status' => $validated['status'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $validated['review_notes'] ?? null,
            ]);

            if ($validated['status'] === 'approved') {
                $activeYearId = AcademicYear::query()->where('is_active', true)->value('id');
                $schedules = Schedule::query()
                    ->where('teacher_id', $teacherLeaveRequest->teacher_id)
                    ->when($activeYearId, fn ($q) => $q->whereHas('schoolClass', fn ($c) => $c->where('academic_year_id', $activeYearId)))
                    ->get()
                    ->groupBy('day_of_week');

                $attendanceStatus = $teacherLeaveRequest->substitute_teacher_id
                    ? 'digantikan'
                    : ($teacherLeaveRequest->type === 'sakit' ? 'sakit' : 'izin');

                $period = CarbonPeriod::create($teacherLeaveRequest->start_date, $teacherLeaveRequest->end_date);
                foreach ($period as $date) {
                    $dateStr = $date->toDateString();
                    if (AcademicCalendar::holidayInfoForDate($dateStr)) {
                        continue;
                    }

                    $dayName = AcademicCalendar::dayOfWeekIndonesian($dateStr);
                    foreach ($schedules->get($dayName, collect()) as $schedule) {
                        TeacherAttendance::query()->updateOrCreate(
                            [
                                'teacher_id' => $teacherLeaveRequest->teacher_id,
                                'schedule_id' => $schedule->id,
                                'date' => $dateStr,
                            ],
                            [
                                'status' => $attendanceStatus,
                                'period_count' => $schedule->period_count,
                                'substitute_teacher_id' => $teacherLeaveRequest->substitute_teacher_id,
                                'notes' => "Surat {$teacherLeaveRequest->type} disetujui: {$teacherLeaveRequest->reason}",
                                'recorded_by' => $request->user()->id,
                            ]
                        );
                    }
                }
            }
        });

        $label = $validated['status'] === 'approved' ? 'disetujui' : 'ditolak';

        return back()->with('success', "Pengajuan izin guru berhasil {$label}.");
    }

    public function review(Request $request, StudentLeaveRequest $leaveRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'review_notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $leaveRequest, $validated): void {
            $leaveRequest->update([
                'status' => $validated['status'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $validated['review_notes'] ?? null,
            ]);

            if ($validated['status'] === 'approved') {
                $student = $leaveRequest->student()->with('classes:id')->first();
                $classId = $student?->classes->first()?->id;

                if ($classId) {
                    $attendanceStatus = $leaveRequest->type === 'sakit' ? 'sakit' : 'izin';
                    $period = CarbonPeriod::create($leaveRequest->start_date, $leaveRequest->end_date);

                    foreach ($period as $date) {
                        $dateStr = $date->toDateString();
                        if (AcademicCalendar::holidayInfoForDate($dateStr)) {
                            continue;
                        }

                        Attendance::query()->updateOrCreate(
                            [
                                'student_id' => $leaveRequest->student_id,
                                'date' => $dateStr,
                                'period_start' => 0,
                            ],
                            [
                                'class_id' => $classId,
                                'status' => $attendanceStatus,
                                'period_count' => 1,
                                'notes' => "Surat {$leaveRequest->type} disetujui: {$leaveRequest->reason}",
                                'leave_request_id' => $leaveRequest->id,
                                'recorded_by' => $request->user()->id,
                            ]
                        );
                    }
                }
            }
        });

        $label = $validated['status'] === 'approved' ? 'disetujui' : 'ditolak';

        return back()->with('success', "Pengajuan surat izin berhasil {$label}.");
    }
}
