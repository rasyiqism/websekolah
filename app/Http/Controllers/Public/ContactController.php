<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\FeedbackMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function index(Request $request): Response
    {
        $trackedTicket = null;
        if ($request->filled('ticket')) {
            $trackedTicket = FeedbackMessage::query()
                ->select(['ticket_number', 'subject', 'type', 'status', 'admin_response', 'created_at', 'updated_at'])
                ->where('ticket_number', trim($request->string('ticket')->toString()))
                ->first();
        }

        return Inertia::render('public/Contact', [
            'trackedTicket' => $trackedTicket,
            'ticketQuery' => $request->string('ticket')->toString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Honeypot anti-spam check
        if ($request->filled('website')) {
            return back()->with('success', 'Pesan Anda telah diterima.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:2000'],
            'type' => ['required', 'in:guestbook,contact,complaint,suggestion'],
        ]);

        $ticket = 'TKT-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));

        FeedbackMessage::query()->create([
            ...$validated,
            'ticket_number' => $ticket,
            'status' => 'unread',
        ]);

        return back()->with('success', "Pesan Anda berhasil terkirim dengan nomor tiket: {$ticket}");
    }
}
