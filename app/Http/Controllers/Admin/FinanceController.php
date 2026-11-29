<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

        return Inertia::render('admin/finance/Index', [
            'invoices' => $query->latest()->paginate(15)->withQueryString(),
            'classes' => SchoolClass::query()->orderBy('name')->get(),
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
            'class_id' => ['nullable', 'exists:classes,id'],
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:spp,gedung,seragam,kegiatan,lainnya'],
            'amount' => ['required', 'numeric', 'min:1000'],
            'due_date' => ['required', 'date'],
        ]);

        $students = $request->filled('class_id')
            ? SchoolClass::query()->findOrFail($validated['class_id'])->students
            : Student::query()->where('status', 'aktif')->get();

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
                Payment::query()->create([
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
                $invoice->payments()->latest('id')->first()?->update([
                    'status' => 'approved',
                    'verified_by' => $request->user()->id,
                ]);
            }

            $invoice->update(['status' => 'paid']);
        });

        return back()->with('success', "Tagihan {$invoice->invoice_number} ditandai LUNAS.");
    }

    public function destroyInvoice(Invoice $invoice): RedirectResponse
    {
        if ($invoice->status === 'paid') {
            return back()->with('error', 'Tagihan yang sudah lunas tidak dapat dihapus.');
        }

        $invoice->delete();

        return back()->with('success', 'Tagihan berhasil dihapus.');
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
}
