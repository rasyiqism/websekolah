<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\BudgetPlan;
use App\Models\FinancialTransaction;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    public function index(Request $request): Response
    {
        abort_if((Setting::getAllCached()['module_finance'] ?? '1') === '0', 404);

        $query = Invoice::query()->with([
            'student.user:id,name',
            'payments' => fn ($q) => $q->latest('id'),
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhereHas('student.user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        $academicYears = AcademicYear::query()->orderByDesc('is_active')->orderByDesc('id')->get();
        $activeYearId = $request->integer('academic_year_id') ?: ($academicYears->first()?->id ?? null);

        // Ensure any previously approved/seeded payments are reflected in the cash ledger
        $unsyncedPayments = Payment::query()
            ->with('invoice')
            ->where('status', 'approved')
            ->whereDoesntHave('transaction')
            ->get();

        foreach ($unsyncedPayments as $payment) {
            $inv = $payment->invoice;
            if (! $inv) {
                continue;
            }
            FinancialTransaction::query()->firstOrCreate(
                ['payment_id' => $payment->id],
                [
                    'academic_year_id' => $activeYearId,
                    'type' => 'income',
                    'category' => $inv->type,
                    'title' => "Pembayaran {$inv->title} ({$inv->invoice_number})",
                    'amount' => $payment->amount_paid,
                    'transaction_date' => $payment->paid_at?->toDateString() ?? now()->toDateString(),
                    'reference_number' => $payment->payment_number,
                    'recorded_by' => $payment->verified_by,
                ]
            );
        }

        $budgetPlans = BudgetPlan::query()
            ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->withSum('transactions as realized_amount', 'amount')
            ->orderBy('type')
            ->orderBy('code')
            ->get();

        $transactionsQuery = FinancialTransaction::query()
            ->with(['budgetPlan:id,code,title', 'recorder:id,name'])
            ->when($activeYearId, fn ($q) => $q->where(fn ($sub) => $sub->where('academic_year_id', $activeYearId)->orWhereNull('academic_year_id')));

        $allTransactions = (clone $transactionsQuery)->get();
        $totalIncome = (float) $allTransactions->where('type', 'income')->sum('amount');
        $totalExpense = (float) $allTransactions->where('type', 'expense')->sum('amount');

        $monthlySummary = $allTransactions
            ->groupBy(fn (FinancialTransaction $t) => substr((string) $t->transaction_date, 0, 7))
            ->map(fn ($group, $month) => [
                'month' => $month,
                'income' => (float) $group->where('type', 'income')->sum('amount'),
                'expense' => (float) $group->where('type', 'expense')->sum('amount'),
            ])
            ->sortKeysDesc()
            ->values();

        return Inertia::render('admin/finance/Index', [
            'initialTab' => $request->string('tab')->toString() ?: 'invoices',
            'invoices' => $query->latest()->paginate(15)->withQueryString(),
            'classes' => SchoolClass::query()->orderBy('name')->get(['id', 'name']),
            'students' => Student::query()->with('user:id,name')->where('status', 'aktif')->orderBy('nis')->get(['id', 'user_id', 'nis']),
            'academicYears' => $academicYears,
            'selectedYearId' => $activeYearId,
            'budgetPlans' => $budgetPlans,
            'transactions' => $transactionsQuery->latest('transaction_date')->latest('id')->take(40)->get(),
            'report' => [
                'total_income' => $totalIncome,
                'total_expense' => $totalExpense,
                'net_balance' => $totalIncome - $totalExpense,
                'planned_income' => (float) $budgetPlans->where('type', 'income')->sum('planned_amount'),
                'planned_expense' => (float) $budgetPlans->where('type', 'expense')->sum('planned_amount'),
                'monthly' => $monthlySummary,
            ],
            'summary' => [
                'total_paid' => Invoice::query()->where('status', 'paid')->sum('amount'),
                'total_unpaid' => Invoice::query()->whereIn('status', ['unpaid', 'pending_verification'])->sum('amount'),
                'pending_verification' => Invoice::query()->where('status', 'pending_verification')->count(),
                'paid_count' => Invoice::query()->where('status', 'paid')->count(),
                'unpaid_count' => Invoice::query()->where('status', 'unpaid')->count(),
            ],
            'filters' => $request->only(['status', 'search']),
        ]);
    }

    public function generateInvoices(Request $request): RedirectResponse
    {
        abort_if((Setting::getAllCached()['module_finance'] ?? '1') === '0', 404);

        $validated = $request->validate([
            'student_id' => ['nullable', 'exists:students,id'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:spp,gedung,sumbangan,seragam,kegiatan,lainnya'],
            'amount' => ['required', 'numeric', 'min:1000'],
            'due_date' => ['required', 'date'],
        ]);

        if ($request->filled('student_id')) {
            $students = Student::query()->whereKey($validated['student_id'])->get();
        } elseif ($request->filled('class_id')) {
            $students = SchoolClass::query()->findOrFail($validated['class_id'])->students;
        } else {
            $students = Student::query()->where('status', 'aktif')->get();
        }

        $created = 0;
        DB::transaction(function () use ($students, $validated, &$created): void {
            foreach ($students as $student) {
                Invoice::query()->create([
                    'student_id' => $student->id,
                    'invoice_number' => 'INV-'.now()->format('Ym').'-'.strtoupper(Str::random(5)),
                    'title' => $validated['title'],
                    'type' => $validated['type'],
                    'amount' => $validated['amount'],
                    'due_date' => $validated['due_date'],
                    'status' => 'unpaid',
                ]);
                $created++;
            }
        });

        return back()->with('success', "{$created} tagihan berhasil dibuat.");
    }

    public function confirmPayment(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_if((Setting::getAllCached()['module_finance'] ?? '1') === '0', 404);

        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject,cash'],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['action'] === 'reject') {
            DB::transaction(function () use ($request, $invoice, $validated): void {
                $invoice->payments()->latest('id')->first()?->update([
                    'status' => 'rejected',
                    'verified_by' => $request->user()->id,
                    'rejection_reason' => $validated['rejection_reason'] ?? 'Bukti pembayaran tidak valid.',
                ]);
                $invoice->update(['status' => 'unpaid']);
            });

            return back()->with('success', 'Bukti pembayaran ditolak; status kembali ke belum bayar.');
        }

        DB::transaction(function () use ($request, $invoice, $validated): void {
            if ($validated['action'] === 'cash') {
                $payment = Payment::query()->create([
                    'invoice_id' => $invoice->id,
                    'payment_number' => 'PAY-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                    'payment_method' => 'cash',
                    'amount_paid' => $invoice->amount,
                    'status' => 'approved',
                    'paid_at' => now(),
                    'verified_by' => $request->user()->id,
                    'notes' => 'Pembayaran tunai di loket bendahara',
                ]);
            } else {
                $payment = $invoice->payments()->latest('id')->first();
                $payment?->update([
                    'status' => 'approved',
                    'verified_by' => $request->user()->id,
                ]);
            }

            $invoice->update(['status' => 'paid']);

            if ($payment) {
                $activeYear = AcademicYear::query()->where('is_active', true)->first();
                FinancialTransaction::query()->firstOrCreate(
                    ['payment_id' => $payment->id],
                    [
                        'academic_year_id' => $activeYear?->id,
                        'type' => 'income',
                        'category' => $invoice->type,
                        'title' => "Pembayaran {$invoice->title} ({$invoice->invoice_number})",
                        'amount' => $payment->amount_paid,
                        'transaction_date' => now()->toDateString(),
                        'reference_number' => $payment->payment_number,
                        'recorded_by' => $request->user()->id,
                    ]
                );
            }
        });

        return back()->with('success', "Tagihan {$invoice->invoice_number} ditandai LUNAS.");
    }

    public function destroyInvoice(Invoice $invoice): RedirectResponse
    {
        abort_if((Setting::getAllCached()['module_finance'] ?? '1') === '0', 404);

        if ($invoice->status === 'paid') {
            return back()->with('error', 'Tagihan yang sudah lunas tidak dapat dihapus.');
        }

        $invoice->delete();

        return back()->with('success', 'Tagihan berhasil dihapus.');
    }

    public function storeBudgetPlan(Request $request): RedirectResponse
    {
        abort_if((Setting::getAllCached()['module_finance'] ?? '1') === '0', 404);

        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('budget_plans', 'code')->where('academic_year_id', $request->input('academic_year_id')),
            ],
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:income,expense'],
            'category' => ['required', 'in:bos,komite,operasional,sarpras,kegiatan,gaji_honor,lainnya'],
            'planned_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        BudgetPlan::query()->create([
            ...$validated,
            'status' => 'draft',
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Pos RAB berhasil ditambahkan.');
    }

    public function approveBudgetPlan(BudgetPlan $budgetPlan): RedirectResponse
    {
        abort_if((Setting::getAllCached()['module_finance'] ?? '1') === '0', 404);

        $budgetPlan->update(['status' => $budgetPlan->status === 'approved' ? 'draft' : 'approved']);

        return back()->with('success', 'Status RAB berhasil diperbarui.');
    }

    public function destroyBudgetPlan(BudgetPlan $budgetPlan): RedirectResponse
    {
        abort_if((Setting::getAllCached()['module_finance'] ?? '1') === '0', 404);

        $budgetPlan->delete();

        return back()->with('success', 'Pos RAB berhasil dihapus.');
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        abort_if((Setting::getAllCached()['module_finance'] ?? '1') === '0', 404);

        $validated = $request->validate([
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'budget_plan_id' => ['nullable', 'exists:budget_plans,id'],
            'type' => ['required', 'in:income,expense'],
            'category' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'numeric', 'min:1'],
            'transaction_date' => ['required', 'date'],
            'reference_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
            'proof_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        if (! empty($validated['budget_plan_id'])) {
            $budgetPlan = BudgetPlan::query()->findOrFail($validated['budget_plan_id']);
            if ($budgetPlan->type !== $validated['type']) {
                return back()->withErrors([
                    'budget_plan_id' => 'Jenis transaksi (pemasukan/pengeluaran) harus sama dengan jenis Pos RAB yang dipilih.',
                ]);
            }
        }

        $proofPath = null;
        if ($request->hasFile('proof_file')) {
            $proofPath = '/storage/'.$request->file('proof_file')->store('finance-proofs', 'public');
        }

        FinancialTransaction::query()->create([
            'academic_year_id' => $validated['academic_year_id'] ?? AcademicYear::query()->where('is_active', true)->value('id'),
            'budget_plan_id' => $validated['budget_plan_id'] ?? null,
            'type' => $validated['type'],
            'category' => $validated['category'],
            'title' => $validated['title'],
            'amount' => $validated['amount'],
            'transaction_date' => $validated['transaction_date'],
            'reference_number' => $validated['reference_number'] ?? ('TRX-'.now()->format('Ymd').'-'.strtoupper(Str::random(4))),
            'proof_path' => $proofPath,
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Transaksi realisasi keuangan berhasil dicatat.');
    }

    public function destroyTransaction(FinancialTransaction $transaction): RedirectResponse
    {
        abort_if((Setting::getAllCached()['module_finance'] ?? '1') === '0', 404);

        if ($transaction->payment_id !== null) {
            return back()->with('error', 'Transaksi otomatis dari pembayaran tagihan siswa tidak dapat dihapus langsung.');
        }

        $transaction->delete();

        return back()->with('success', 'Transaksi realisasi berhasil dihapus.');
    }

    public function exportCsv(): StreamedResponse
    {
        abort_if((Setting::getAllCached()['module_finance'] ?? '1') === '0', 404);

        $invoices = Invoice::query()->with(['student.user:id,name', 'payments' => fn ($q) => $q->latest('id')])->latest()->get();

        return response()->streamDownload(function () use ($invoices): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['No Invoice', 'NISN', 'Nama Siswa', 'Tagihan', 'Jenis', 'Nominal', 'Jatuh Tempo', 'Status', 'Metode Bayar']);

            foreach ($invoices as $inv) {
                fputcsv($handle, [
                    $inv->invoice_number,
                    $inv->student?->nisn,
                    $inv->student?->user?->name,
                    $inv->title,
                    $inv->type,
                    $inv->amount,
                    $inv->due_date,
                    $inv->status,
                    $inv->payments->first()?->payment_method ?? '-',
                ]);
            }

            fclose($handle);
        }, 'laporan-keuangan-spp-'.now()->format('Ymd').'.csv');
    }

    public function exportReportCsv(): StreamedResponse
    {
        abort_if((Setting::getAllCached()['module_finance'] ?? '1') === '0', 404);

        $transactions = FinancialTransaction::query()->with('budgetPlan:id,code,title')->orderByDesc('transaction_date')->get();

        return response()->streamDownload(function () use ($transactions): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Tanggal', 'No Referensi', 'Jenis', 'Kategori', 'Pos RAB', 'Uraian', 'Nominal']);

            foreach ($transactions as $trx) {
                fputcsv($handle, [
                    $trx->transaction_date,
                    $trx->reference_number,
                    $trx->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
                    $trx->category,
                    $trx->budgetPlan ? "{$trx->budgetPlan->code} - {$trx->budgetPlan->title}" : '-',
                    $trx->title,
                    $trx->amount,
                ]);
            }

            fclose($handle);
        }, 'laporan-kas-rab-'.now()->format('Ymd').'.csv');
    }
}
