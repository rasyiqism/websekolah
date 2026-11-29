<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PublicDownload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DownloadController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/downloads/Index', [
            'downloads' => PublicDownload::query()->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $uploadedFile = $request->file('file');
        $path = $uploadedFile->store('downloads', 'public');
        $sizeKb = round($uploadedFile->getSize() / 1024);
        $sizeLabel = $sizeKb >= 1024 ? round($sizeKb / 1024, 2).' MB' : $sizeKb.' KB';

        PublicDownload::query()->create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'file_path' => $path,
            'file_size' => $sizeLabel,
        ]);

        return back()->with('success', 'Dokumen berhasil diunggah.');
    }

    public function destroy(PublicDownload $download): RedirectResponse
    {
        Storage::disk('public')->delete($download->file_path);
        $download->delete();

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }
}
