<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\Setting;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function index(): Response
    {
        abort_if((Setting::getAllCached()['module_gallery'] ?? '1') === '0', 404);

        return Inertia::render('public/Galleries/Index', [
            'galleries' => Gallery::query()->withCount('items')->latest()->paginate(12),
        ]);
    }

    public function show(string $slug): Response
    {
        abort_if((Setting::getAllCached()['module_gallery'] ?? '1') === '0', 404);

        $gallery = Gallery::query()->with('items')->where('slug', $slug)->firstOrFail();

        return Inertia::render('public/Galleries/Show', [
            'gallery' => $gallery,
        ]);
    }
}
