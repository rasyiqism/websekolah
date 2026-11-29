<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Inertia\Inertia;
use Inertia\Response;

class IntegrationController extends Controller
{
    public function index(): Response
    {
        $settings = Setting::getAllCached();

        return Inertia::render('admin/integrations/Index', [
            'affiliation' => $settings['school_affiliation'] ?? 'kemendikdasmen',
            'internalApps' => [
                'library_url' => $settings['library_url'] ?? '',
                'cbt_lms_url' => $settings['cbt_lms_url'] ?? '',
            ],
        ]);
    }
}
