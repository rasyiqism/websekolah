<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SchoolProfileController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/profile/Index', [
            'settings' => Setting::getAllCached(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'headmaster_name' => ['nullable', 'string', 'max:150'],
            'headmaster_greeting' => ['nullable', 'string', 'max:1000'],
            'school_vision' => ['nullable', 'string', 'max:1000'],
            'school_mission' => ['nullable', 'string', 'max:2000'],
            'school_history' => ['nullable', 'string', 'max:5000'],
            'school_organization' => ['nullable', 'string', 'max:3000'],
            'school_facilities' => ['nullable', 'string', 'max:3000'],
            'school_extracurriculars' => ['nullable', 'string', 'max:1000'],
            'school_pillars' => ['nullable', 'string', 'max:5000'],
            'school_faqs' => ['nullable', 'string', 'max:10000'],
            'stat_students' => ['nullable', 'string', 'max:20'],
            'stat_teachers' => ['nullable', 'string', 'max:20'],
            'stat_classes' => ['nullable', 'string', 'max:20'],
            'stat_achievements' => ['nullable', 'string', 'max:20'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::setValue($key, $value ?? '', 'profile');
        }

        return back()->with('success', 'Profil & Beranda sekolah berhasil disimpan.');
    }
}
