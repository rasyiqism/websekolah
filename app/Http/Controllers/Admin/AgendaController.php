<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agenda;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AgendaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/agendas/Index', [
            'agendas' => Agenda::query()->orderByDesc('event_date')->get(),
            'testimonials' => Testimonial::query()->latest()->get(),
        ]);
    }

    public function storeAgenda(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'event_date' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:150'],
        ]);

        Agenda::query()->create([...$validated, 'is_active' => true]);

        return back()->with('success', 'Agenda sekolah ditambahkan.');
    }

    public function destroyAgenda(Agenda $agenda): RedirectResponse
    {
        $agenda->delete();

        return back()->with('success', 'Agenda dihapus.');
    }

    public function storeTestimonial(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'author_name' => ['required', 'string', 'max:150'],
            'author_role' => ['required', 'string', 'max:150'],
            'content' => ['required', 'string', 'max:1000'],
        ]);

        Testimonial::query()->create([...$validated, 'is_active' => true]);

        return back()->with('success', 'Testimoni ditambahkan.');
    }

    public function destroyTestimonial(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();

        return back()->with('success', 'Testimoni dihapus.');
    }
}
