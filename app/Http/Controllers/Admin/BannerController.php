<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class BannerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/banners/Index', [
            'banners' => Banner::query()->orderBy('order_index')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image_file' => ['nullable', 'image', 'max:4096'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'button_text' => ['nullable', 'string', 'max:100'],
            'button_link' => ['nullable', 'string', 'max:255'],
            'order_index' => ['integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $imagePath = $validated['image_path'] ?? '';
        if ($request->hasFile('image_file')) {
            $imagePath = '/storage/'.$request->file('image_file')->store('banners', 'public');
        }

        if (! $imagePath) {
            return back()->withErrors(['image_path' => 'Gambar atau URL gambar wajib diisi.']);
        }

        Banner::query()->create([
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'image_path' => $imagePath,
            'button_text' => $validated['button_text'] ?? null,
            'button_link' => $validated['button_link'] ?? null,
            'order_index' => $validated['order_index'] ?? 0,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return back()->with('success', 'Banner berhasil ditambahkan.');
    }

    public function toggle(Banner $banner): RedirectResponse
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return back()->with('success', 'Status banner diperbarui.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        if (str_starts_with($banner->image_path, '/storage/')) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $banner->image_path));
        }
        $banner->delete();

        return back()->with('success', 'Banner dihapus.');
    }
}
