<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\DisciplineRecord;
use App\Models\Invoice;
use App\Models\LibraryBook;
use App\Models\LibraryLoan;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\StudentLeaveRequest;
use App\Services\AcademicCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $children = $user->children()->with(['user:id,name', 'classes:id,name'])->get();

        $student = $user->student?->load(['user:id,name', 'classes:id,name']);
        if (! $student && $children->isNotEmpty()) {
            $requestedId = $request->integer('student_id');
            $student = $requestedId ? $children->firstWhere('id', $requestedId) : $children->first();
        }

        if (! $student) {
            return Inertia::render('student/Portal', [
                'student' => null,
                'children' => [],
                'schedules' => [],
                'attendances' => [],
                'invoices' => [],
                'disciplineRecords' => [],
                'leaveRequests' => [],
                'libraryLoans' => [],
                'libraryBooks' => [],
            ]);
        }

        $classIds = $student->classes->pluck('id');
        $settings = Setting::getAllCached();
        $financeEnabled = ($settings['module_finance'] ?? '1') !== '0';
        $libraryEnabled = ($settings['module_library'] ?? '1') !== '0';

        $today = now()->toDateString();

        return Inertia::render('student/Portal', [
            'initialTab' => $request->string('tab')->toString() ?: 'overview',
            'todayDayName' => AcademicCalendar::dayOfWeekIndonesian($today),
            'todayHoliday' => AcademicCalendar::holidayInfoForDate($today),
            'student' => $student,
            'children' => $children,
            'schedules' => Schedule::query()
                ->with(['subject:id,name', 'teacher.user:id,name', 'schoolClass:id,name'])
                ->whereIn('class_id', $classIds)
                ->orderByRaw(AcademicCalendar::dayOrderSql())
                ->orderBy('period_start')
                ->orderBy('start_time')
                ->get(),
            'attendances' => Attendance::query()
                ->with(['schedule.subject:id,name'])
                ->where('student_id', $student->id)
                ->latest('date')
                ->latest('period_start')
                ->take(40)
                ->get(),
            'invoices' => $financeEnabled
                ? Invoice::query()
                    ->with(['payments' => fn ($q) => $q->latest('id')])
                    ->where('student_id', $student->id)
                    ->latest()
                    ->get()
                : [],
            'disciplineRecords' => DisciplineRecord::query()
                ->with('rule:id,name,type,points')
                ->where('student_id', $student->id)
                ->latest('occurred_at')
                ->get(),
            'leaveRequests' => StudentLeaveRequest::query()
                ->with('reviewer:id,name')
                ->where('student_id', $student->id)
                ->latest('id')
                ->get(),
            'libraryLoans' => $libraryEnabled
                ? LibraryLoan::query()
                    ->with('book:id,code,title,author')
                    ->where('borrower_user_id', $student->user_id)
                    ->latest('id')
                    ->get()
                : [],
            'libraryBooks' => $libraryEnabled
                ? LibraryBook::query()
                    ->where('available_stock', '>', 0)
                    ->orderBy('title')
                    ->take(24)
                    ->get(['id', 'code', 'title', 'author', 'category', 'available_stock'])
                : [],
        ]);
    }

    public function uploadPaymentProof(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_if((Setting::getAllCached()['module_finance'] ?? '1') === '0', 404);

        $user = $request->user();
        $allowedStudentIds = collect([$user->student?->id])
            ->merge($user->children()->pluck('students.id'))
            ->filter()
            ->unique();

        if (! $allowedStudentIds->contains($invoice->student_id)) {
            abort(403);
        }

        if ($invoice->status !== 'unpaid') {
            return back()->with('error', 'Tagihan ini tidak dapat menerima bukti pembayaran baru.');
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'in:qris_static,bank_transfer'],
            'proof_file' => ['required', 'image', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $invoice, $validated): void {
            $path = $request->file('proof_file')->store('payments', 'public');

            Payment::query()->create([
                'invoice_id' => $invoice->id,
                'payment_number' => 'PAY-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                'payment_method' => $validated['payment_method'],
                'amount_paid' => $invoice->amount,
                'payment_proof_path' => '/storage/'.$path,
                'status' => 'pending',
                'paid_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            $invoice->update(['status' => 'pending_verification']);
        });

        return back()->with('success', 'Bukti pembayaran berhasil dikirim. Menunggu konfirmasi bendahara.');
    }

    public function storeLeaveRequest(Request $request): RedirectResponse
    {
        $user = $request->user();
        $allowedStudentIds = collect([$user->student?->id])
            ->merge($user->children()->pluck('students.id'))
            ->filter()
            ->unique();

        $validated = $request->validate([
            'student_id' => ['nullable', 'exists:students,id'],
            'type' => ['required', 'in:sakit,izin,dispen'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
            'attachment_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        $targetStudentId = $validated['student_id'] ?? $user->student?->id ?? $allowedStudentIds->first();
        if (! $targetStudentId || ! $allowedStudentIds->contains((int) $targetStudentId)) {
            abort(403);
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment_file')) {
            $attachmentPath = '/storage/'.$request->file('attachment_file')->store('leave-attachments', 'public');
        }

        StudentLeaveRequest::query()->create([
            'student_id' => (int) $targetStudentId,
            'submitted_by' => $user->id,
            'type' => $validated['type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'reason' => $validated['reason'],
            'attachment_path' => $attachmentPath,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Surat izin berhasil diajukan dan menunggu persetujuan wali kelas.');
    }
}
