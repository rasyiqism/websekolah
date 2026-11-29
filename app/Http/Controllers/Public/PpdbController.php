<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\PpdbDocument;
use App\Models\PpdbRegistration;
use App\Models\PpdbWave;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PpdbController extends Controller
{
    public function index(Request $request): Response
    {
        $settings = Setting::getAllCached();
        abort_if(($settings['module_ppdb'] ?? '1') === '0', 404);
        $isOpen = ($settings['ppdb_is_open'] ?? '1') === '1';
        $activeWave = $isOpen ? PpdbWave::query()->where('is_active', true)->latest()->first() : null;

        $checkResult = null;
        if ($request->filled('registration_number') && $request->filled('nisn')) {
            $checkResult = PpdbRegistration::query()
                ->with('wave:id,name,academic_year,announcement_date')
                ->where('registration_number', $request->string('registration_number')->toString())
                ->where('nisn', $request->string('nisn')->toString())
                ->first();
        }

        return Inertia::render('public/ppdb/Index', [
            'activeWave' => $activeWave,
            'ppdbIsOpen' => $isOpen,
            'waves' => PpdbWave::query()->latest()->get(),
            'checkResult' => $checkResult,
            'checkQuery' => $request->only(['registration_number', 'nisn']),
        ]);
    }

    public function create(Request $request): Response
    {
        $settings = Setting::getAllCached();
        abort_if(($settings['module_ppdb'] ?? '1') === '0', 404);
        $isOpen = ($settings['ppdb_is_open'] ?? '1') === '1';
        $activeWave = $isOpen ? PpdbWave::query()->where('is_active', true)->latest()->first() : null;

        $myRegistration = null;
        if ($request->user()) {
            $myRegistration = PpdbRegistration::query()
                ->with(['wave', 'documents'])
                ->where('user_id', $request->user()->id)
                ->latest()
                ->first();
        }

        return Inertia::render('public/ppdb/Register', [
            'activeWave' => $activeWave,
            'ppdbIsOpen' => $isOpen,
            'myRegistration' => $myRegistration,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $settings = Setting::getAllCached();
        abort_if(($settings['module_ppdb'] ?? '1') === '0', 404);
        if (($settings['ppdb_is_open'] ?? '1') !== '1') {
            return back()->with('error', 'Pendaftaran PPDB saat ini sedang ditutup.');
        }

        $activeWave = PpdbWave::query()->where('is_active', true)->latest()->firstOrFail();

        $validated = $request->validate([
            'entry_track' => ['required', 'in:zonasi,prestasi,afirmasi,mutasi'],
            'full_name' => ['required', 'string', 'max:255'],
            'nisn' => ['required', 'string', 'max:20'],
            'nik' => ['required', 'string', 'max:20'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date'],
            'religion' => ['required', 'string', 'max:50'],
            'address' => ['required', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'distance_to_school' => ['nullable', 'numeric', 'min:0'],
            'previous_school_name' => ['required', 'string', 'max:200'],
            'previous_school_npsn' => ['nullable', 'string', 'max:20'],
            'average_report_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'father_name' => ['nullable', 'string', 'max:150'],
            'father_job' => ['nullable', 'string', 'max:100'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'mother_job' => ['nullable', 'string', 'max:100'],
            'parent_phone' => ['required', 'string', 'max:30'],
            'doc_kk' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'doc_akta' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'doc_rapor' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'doc_sertifikat' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        if (PpdbRegistration::query()->where('wave_id', $activeWave->id)->where('nisn', $validated['nisn'])->exists()) {
            return back()->withErrors(['nisn' => 'NISN ini sudah terdaftar pada gelombang aktif.']);
        }

        if ($activeWave->registrations()->count() >= $activeWave->quota) {
            return back()->with('error', 'Kuota pendaftar untuk gelombang ini telah penuh.');
        }

        $distance = $validated['distance_to_school'] ?? null;
        if (! empty($validated['latitude']) && ! empty($validated['longitude'])) {
            $schoolLat = (float) ($settings['school_latitude'] ?? -6.200000);
            $schoolLng = (float) ($settings['school_longitude'] ?? 106.816666);
            $distance = $this->haversineMeters($schoolLat, $schoolLng, (float) $validated['latitude'], (float) $validated['longitude']);
        }

        $reportScore = (float) ($validated['average_report_score'] ?? 0);
        $finalScore = match ($validated['entry_track']) {
            'zonasi' => round(min(100, ($reportScore * 0.6) + max(0, 40 - (($distance ?? 5000) / 250))), 2),
            'prestasi' => round(min(100, $reportScore + ($request->hasFile('doc_sertifikat') ? 5 : 0)), 2),
            default => round($reportScore, 2),
        };

        $registration = DB::transaction(function () use ($request, $validated, $activeWave, $distance, $finalScore): PpdbRegistration {
            $regNumber = 'PPDB-'.now()->format('Y').'-'.strtoupper(Str::random(5));

            $reg = PpdbRegistration::query()->create([
                'user_id' => $request->user()?->id,
                'wave_id' => $activeWave->id,
                'registration_number' => $regNumber,
                'entry_track' => $validated['entry_track'],
                'full_name' => $validated['full_name'],
                'nisn' => $validated['nisn'],
                'nik' => $validated['nik'],
                'gender' => $validated['gender'],
                'birth_place' => $validated['birth_place'],
                'birth_date' => $validated['birth_date'],
                'religion' => $validated['religion'],
                'address' => $validated['address'],
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'distance_to_school' => $distance,
                'previous_school_name' => $validated['previous_school_name'],
                'previous_school_npsn' => $validated['previous_school_npsn'] ?? null,
                'average_report_score' => $validated['average_report_score'] ?? null,
                'father_name' => $validated['father_name'] ?? null,
                'father_job' => $validated['father_job'] ?? null,
                'mother_name' => $validated['mother_name'] ?? null,
                'mother_job' => $validated['mother_job'] ?? null,
                'parent_phone' => $validated['parent_phone'],
                'status' => 'pending',
                'final_score' => $finalScore,
            ]);

            $docMap = [
                'doc_kk' => 'kk',
                'doc_akta' => 'akta',
                'doc_rapor' => 'rapor',
                'doc_sertifikat' => 'sertifikat',
            ];

            foreach ($docMap as $input => $docType) {
                if ($request->hasFile($input)) {
                    $path = $request->file($input)->store("ppdb/{$reg->registration_number}", 'public');
                    PpdbDocument::query()->create([
                        'registration_id' => $reg->id,
                        'document_type' => $docType,
                        'file_path' => '/storage/'.$path,
                    ]);
                }
            }

            return $reg;
        });

        return redirect()
            ->route('public.ppdb.index', [
                'registration_number' => $registration->registration_number,
                'nisn' => $registration->nisn,
            ])
            ->with('success', "Pendaftaran berhasil! Simpan Nomor Pendaftaran Anda: {$registration->registration_number}");
    }

    private function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);

        return round($earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a)), 2);
    }
}
