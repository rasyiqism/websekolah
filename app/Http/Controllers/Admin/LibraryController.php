<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LibraryBook;
use App\Models\LibraryLoan;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LibraryController extends Controller
{
    public function index(Request $request): Response
    {
        abort_if((Setting::getAllCached()['module_library'] ?? '1') === '0', 404);

        $bookQuery = LibraryBook::query();
        if ($request->filled('search')) {
            $s = $request->string('search')->toString();
            $bookQuery->where(function ($q) use ($s): void {
                $q->where('title', 'like', "%{$s}%")
                    ->orWhere('author', 'like', "%{$s}%")
                    ->orWhere('code', 'like', "%{$s}%")
                    ->orWhere('isbn', 'like', "%{$s}%");
            });
        }

        $finePerDay = (int) (Setting::getAllCached()['library_fine_per_day'] ?? 1000);

        return Inertia::render('admin/library/Index', [
            'initialTab' => $request->string('tab')->toString() ?: 'books',
            'books' => $bookQuery->orderBy('title')->paginate(15)->withQueryString(),
            'loans' => LibraryLoan::query()
                ->with(['book:id,code,title', 'borrower:id,name'])
                ->orderByRaw("CASE WHEN status = 'borrowed' THEN 0 ELSE 1 END")
                ->latest('id')
                ->take(50)
                ->get(),
            'availableBooks' => LibraryBook::query()->where('available_stock', '>', 0)->orderBy('title')->get(['id', 'code', 'title', 'available_stock']),
            'borrowers' => User::query()
                ->whereHas('roles', fn ($q) => $q->whereIn('name', ['siswa', 'guru', 'wali-kelas']))
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'summary' => [
                'total_titles' => LibraryBook::query()->count(),
                'total_stock' => (int) LibraryBook::query()->sum('stock'),
                'available_stock' => (int) LibraryBook::query()->sum('available_stock'),
                'active_loans' => LibraryLoan::query()->where('status', 'borrowed')->count(),
                'overdue_loans' => LibraryLoan::query()->where('status', 'borrowed')->whereDate('due_date', '<', now()->toDateString())->count(),
            ],
            'finePerDay' => $finePerDay,
            'filters' => $request->only(['search']),
        ]);
    }

    public function storeBook(Request $request): RedirectResponse
    {
        abort_if((Setting::getAllCached()['module_library'] ?? '1') === '0', 404);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:library_books,code'],
            'isbn' => ['nullable', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:200'],
            'author' => ['required', 'string', 'max:150'],
            'publisher' => ['nullable', 'string', 'max:150'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'category' => ['required', 'string', 'max:80'],
            'stock' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        LibraryBook::query()->create([
            ...$validated,
            'available_stock' => $validated['stock'],
        ]);

        return back()->with('success', 'Buku berhasil ditambahkan ke katalog perpustakaan.');
    }

    public function updateBook(Request $request, LibraryBook $book): RedirectResponse
    {
        abort_if((Setting::getAllCached()['module_library'] ?? '1') === '0', 404);

        $borrowedCount = max(0, $book->stock - $book->available_stock);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('library_books', 'code')->ignore($book->id)],
            'isbn' => ['nullable', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:200'],
            'author' => ['required', 'string', 'max:150'],
            'publisher' => ['nullable', 'string', 'max:150'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'category' => ['required', 'string', 'max:80'],
            'stock' => ['required', 'integer', 'min:'.max(1, $borrowedCount)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $newAvailable = max(0, $validated['stock'] - $borrowedCount);

        $book->update([
            ...$validated,
            'available_stock' => $newAvailable,
        ]);

        return back()->with('success', 'Data buku berhasil diperbarui.');
    }

    public function destroyBook(LibraryBook $book): RedirectResponse
    {
        abort_if((Setting::getAllCached()['module_library'] ?? '1') === '0', 404);

        if ($book->loans()->where('status', 'borrowed')->exists()) {
            return back()->with('error', 'Buku yang masih dipinjam tidak dapat dihapus.');
        }

        $book->delete();

        return back()->with('success', 'Buku dihapus dari katalog.');
    }

    public function storeLoan(Request $request): RedirectResponse
    {
        abort_if((Setting::getAllCached()['module_library'] ?? '1') === '0', 404);

        $validated = $request->validate([
            'book_id' => ['required', 'exists:library_books,id'],
            'borrower_user_id' => ['required', 'exists:users,id'],
            'loan_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:loan_date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $ok = DB::transaction(function () use ($request, $validated): bool {
            $book = LibraryBook::query()->lockForUpdate()->findOrFail($validated['book_id']);
            if ($book->available_stock < 1) {
                return false;
            }

            LibraryLoan::query()->create([
                'book_id' => $book->id,
                'borrower_user_id' => $validated['borrower_user_id'],
                'loan_code' => 'PINJ-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                'loan_date' => $validated['loan_date'],
                'due_date' => $validated['due_date'],
                'status' => 'borrowed',
                'fine_amount' => 0,
                'notes' => $validated['notes'] ?? null,
                'processed_by' => $request->user()->id,
            ]);

            $book->decrement('available_stock');

            return true;
        });

        if (! $ok) {
            return back()->with('error', 'Stok buku yang tersedia sedang habis.');
        }

        return back()->with('success', 'Peminjaman buku berhasil dicatat.');
    }

    public function returnLoan(Request $request, LibraryLoan $loan): RedirectResponse
    {
        abort_if((Setting::getAllCached()['module_library'] ?? '1') === '0', 404);

        if ($loan->status !== 'borrowed') {
            return back()->with('error', 'Transaksi peminjaman ini sudah selesai.');
        }

        $validated = $request->validate([
            'status' => ['nullable', 'in:returned,lost'],
        ]);

        $targetStatus = $validated['status'] ?? 'returned';
        $finePerDay = (int) (Setting::getAllCached()['library_fine_per_day'] ?? 1000);
        $today = Carbon::today();
        $due = Carbon::parse($loan->due_date);
        $lateDays = $today->greaterThan($due) ? $due->diffInDays($today) : 0;
        $fineAmount = $lateDays * $finePerDay;

        DB::transaction(function () use ($loan, $targetStatus, $today, $fineAmount): void {
            $loan->update([
                'status' => $targetStatus,
                'returned_at' => $today->toDateString(),
                'fine_amount' => $fineAmount,
            ]);

            if ($targetStatus === 'returned') {
                $loan->book()->increment('available_stock');
            } elseif ($targetStatus === 'lost' && $loan->book && $loan->book->stock > 0) {
                $loan->book->decrement('stock');
            }
        });

        return back()->with('success', $fineAmount > 0
            ? 'Buku dikembalikan. Denda keterlambatan: Rp '.number_format($fineAmount, 0, ',', '.')
            : 'Buku berhasil dikembalikan tepat waktu.');
    }
}
