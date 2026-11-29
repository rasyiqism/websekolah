<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeedbackMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FeedbackController extends Controller
{
    public function index(Request $request): Response
    {
        $query = FeedbackMessage::query();

        if ($request->filled('search')) {
            $s = trim($request->string('search')->toString());
            $query->where(function ($q) use ($s) {
                $q->where('ticket_number', 'like', "%{$s}%")
                    ->orWhere('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('subject', 'like', "%{$s}%")
                    ->orWhere('message', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }

        $counts = FeedbackMessage::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $summary = [
            'total' => (int) $counts->sum(),
            'unread' => (int) ($counts['unread'] ?? 0),
            'read' => (int) ($counts['read'] ?? 0),
            'responded' => (int) ($counts['responded'] ?? 0),
            'closed' => (int) ($counts['closed'] ?? 0),
        ];

        return Inertia::render('admin/feedback/Index', [
            'messages' => $query->latest()->paginate(15)->withQueryString(),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $request->string('status')->toString(),
                'type' => $request->string('type')->toString(),
            ],
            'summary' => $summary,
        ]);
    }

    public function update(Request $request, FeedbackMessage $feedback): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:unread,read,responded,closed'],
            'admin_response' => ['nullable', 'string', 'max:2000'],
        ]);

        $feedback->update($validated);

        return back()->with('success', 'Status pesan berhasil diperbarui.');
    }

    public function destroy(FeedbackMessage $feedback): RedirectResponse
    {
        $feedback->delete();

        return back()->with('success', 'Pesan berhasil dihapus.');
    }
}
