<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SchoolSettingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/settings/Index', [
            'settings' => Setting::getAllCached(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_name' => ['required', 'string', 'max:255'],
            'school_tagline' => ['nullable', 'string', 'max:255'],
            'school_npsn' => ['nullable', 'string', 'max:50'],
            'school_accreditation' => ['nullable', 'string', 'max:50'],
            'school_affiliation' => ['nullable', 'in:kemendikdasmen,kemenag'],
            'school_address' => ['nullable', 'string', 'max:500'],
            'school_phone' => ['nullable', 'string', 'max:50'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'school_email' => ['nullable', 'email', 'max:150'],
            'school_latitude' => ['nullable', 'string', 'max:30'],
            'school_longitude' => ['nullable', 'string', 'max:30'],
            'primary_color' => ['nullable', 'string', 'max:20'],
            'active_theme' => ['nullable', 'string', 'max:60'],
            'social_facebook' => ['nullable', 'string', 'max:255'],
            'social_instagram' => ['nullable', 'string', 'max:255'],
            'social_youtube' => ['nullable', 'string', 'max:255'],
            'social_tiktok' => ['nullable', 'string', 'max:255'],
            'library_url' => ['nullable', 'url', 'max:255'],
            'cbt_lms_url' => ['nullable', 'url', 'max:255'],
            'ppdb_is_open' => ['nullable', 'in:0,1'],
            'module_ppdb' => ['nullable', 'in:0,1'],
            'module_finance' => ['nullable', 'in:0,1'],
            'module_library' => ['nullable', 'in:0,1'],
            'module_gallery' => ['nullable', 'in:0,1'],
            'module_downloads' => ['nullable', 'in:0,1'],
            'library_fine_per_day' => ['nullable', 'integer', 'min:0'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_account_holder' => ['nullable', 'string', 'max:150'],
            'qris_image_file' => ['nullable', 'image', 'max:2048'],
            'school_logo_file' => ['nullable', 'image', 'max:2048'],
            'school_favicon_file' => ['nullable', 'image', 'max:1024'],
            'school_letterhead_file' => ['nullable', 'image', 'max:4096'],
        ]);

        $fileFields = [
            'qris_image_file' => ['key' => 'qris_image_path', 'group' => 'finance'],
            'school_logo_file' => ['key' => 'school_logo_path', 'group' => 'branding'],
            'school_favicon_file' => ['key' => 'school_favicon_path', 'group' => 'branding'],
            'school_letterhead_file' => ['key' => 'school_letterhead_path', 'group' => 'branding'],
        ];

        $cached = Setting::getAllCached();
        foreach ($fileFields as $input => $meta) {
            if ($request->hasFile($input)) {
                $old = $cached[$meta['key']] ?? null;
                if ($old && str_starts_with($old, '/storage/')) {
                    Storage::disk('public')->delete(str_replace('/storage/', '', $old));
                }
                $path = $request->file($input)->store('settings', 'public');
                Setting::setValue($meta['key'], '/storage/'.$path, $meta['group'], 'file');
            }
            unset($validated[$input]);
        }

        foreach ($validated as $key => $value) {
            Setting::setValue($key, $value ?? '');
        }

        return back()->with('success', 'Pengaturan sekolah berhasil disimpan.');
    }

    public function clearCache(): RedirectResponse
    {
        Artisan::call('optimize:clear');
        Setting::clearCache();

        return back()->with('success', 'Cache aplikasi berhasil dibersihkan.');
    }

    public function backupDatabase(): StreamedResponse
    {
        $filename = 'backup-sim-sekolah-'.now()->format('Ymd-His').'.sql';

        return response()->streamDownload(function (): void {
            echo "-- SIM Sekolah SQL Backup\n-- Generated: ".now()->toDateTimeString()."\n\n";
            $driver = DB::getDriverName();

            if ($driver === 'mysql') {
                $tables = DB::select('SHOW TABLES');
                foreach ($tables as $tableObj) {
                    $table = array_values((array) $tableObj)[0];
                    echo "-- Table: `{$table}`\n";
                    $rows = DB::table($table)->get();
                    foreach ($rows as $row) {
                        $rowArr = (array) $row;
                        $cols = implode('`, `', array_keys($rowArr));
                        $vals = implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : DB::getPdo()->quote((string) $v), array_values($rowArr)));
                        echo "INSERT INTO `{$table}` (`{$cols}`) VALUES ({$vals});\n";
                    }
                    echo "\n";
                }
            } else {
                $tables = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
                foreach ($tables as $tableObj) {
                    $table = $tableObj->name;
                    echo "-- Table: {$table}\n";
                    $rows = DB::table($table)->get();
                    foreach ($rows as $row) {
                        $rowArr = (array) $row;
                        $cols = implode(', ', array_keys($rowArr));
                        $vals = implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : DB::getPdo()->quote((string) $v), array_values($rowArr)));
                        echo "INSERT INTO {$table} ({$cols}) VALUES ({$vals});\n";
                    }
                    echo "\n";
                }
            }
        }, $filename, ['Content-Type' => 'application/sql']);
    }
}
