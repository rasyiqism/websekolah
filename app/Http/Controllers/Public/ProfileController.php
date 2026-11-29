<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\PublicDownload;
use App\Models\Setting;
use App\Models\Teacher;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('public/Profile', [
            'teachers' => Teacher::query()
                ->with('user:id,name')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function downloads(): Response
    {
        abort_if((Setting::getAllCached()['module_downloads'] ?? '1') === '0', 404);

        return Inertia::render('public/Downloads', [
            'downloads' => PublicDownload::query()->latest()->get(),
        ]);
    }
}
