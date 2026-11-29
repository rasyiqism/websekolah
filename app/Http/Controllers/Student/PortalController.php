<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\DisciplineRecord;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Setting;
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
            ]);
        }

        $classIds = $student->classes->pluck('id');

        $financeEnabled = (Setting::getAllCached()['module_finance'] ?? '1') !== '0';

        return Inertia::render('student/Portal', [
            'student' => $student,
            'children' => $children,
            'schedules' => Schedule::query()
                ->with(['subject:id,name', 'teacher.user:id,name', 'schoolClass:id,name'])
                ->whereIn('class_id', $classIds)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get(),
            'attendances' => Attendance::query()
                ->where('student_id', $student->id)
                ->latest('date')
                ->take(30)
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
}
