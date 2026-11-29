<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\GalleryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/galleries/Index', [
            'galleries' => Gallery::query()->with('items')->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'cover_file' => ['nullable', 'image', 'max:4096'],
            'cover_image' => ['nullable', 'string', 'max:255'],
        ]);

        $coverPath = $validated['cover_image'] ?? null;
        if ($request->hasFile('cover_file')) {
            $coverPath = '/storage/'.$request->file('cover_file')->store('galleries', 'public');
        }

        $slug = Str::slug($validated['title']);
        if (Gallery::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        Gallery::query()->create([
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'cover_image' => $coverPath,
        ]);

        return back()->with('success', 'Album galeri berhasil dibuat.');
    }

    public function storeItem(Request $request, Gallery $gallery): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', 'in:photo,video'],
            'photo_file' => ['required_without:video_url', 'nullable', 'image', 'max:4096'],
            'video_url' => ['required_without:photo_file', 'nullable', 'url', 'max:255'],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        $type = $validated['video_url'] ?? null ? 'video' : ($validated['type'] ?? 'photo');
        $path = $request->hasFile('photo_file')
            ? '/storage/'.$request->file('photo_file')->store('galleries/items', 'public')
            : null;

        GalleryItem::query()->create([
            'gallery_id' => $gallery->id,
            'type' => $type,
            'file_path' => $path,
            'video_url' => $validated['video_url'] ?? null,
            'caption' => $validated['caption'] ?? null,
            'order_index' => $gallery->items()->count() + 1,
        ]);

        return back()->with('success', $type === 'video' ? 'Video ditambahkan ke album.' : 'Foto ditambahkan ke album.');
    }

    public function destroyItem(GalleryItem $item): RedirectResponse
    {
        if ($item->file_path && str_starts_with($item->file_path, '/storage/')) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $item->file_path));
        }
        $item->delete();

        return back()->with('success', 'Item galeri dihapus.');
    }

    public function destroy(Gallery $gallery): RedirectResponse
    {
        foreach ($gallery->items as $item) {
            if ($item->file_path && str_starts_with($item->file_path, '/storage/')) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $item->file_path));
            }
        }
        $gallery->delete();

        return back()->with('success', 'Album galeri dihapus.');
    }
}
