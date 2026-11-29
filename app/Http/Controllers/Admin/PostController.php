<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Post::query()->with(['category', 'author:id,name']);

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where('title', 'like', "%{$search}%");
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }

        return Inertia::render('admin/posts/Index', [
            'posts' => $query->latest()->paginate(10)->withQueryString(),
            'categories' => Category::query()->where('type', 'post')->orderBy('name')->get(),
            'filters' => $request->only(['search', 'type']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/posts/Form', [
            'categories' => Category::query()->where('type', 'post')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'type' => ['required', 'in:news,announcement,achievement,page'],
            'status' => ['required', 'in:draft,published,archived'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'thumbnail_file' => ['nullable', 'image', 'max:2048'],
            'thumbnail' => ['nullable', 'string', 'max:255'],
        ]);

        $slug = Str::slug($validated['title']);
        if (Post::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $thumbnailPath = $validated['thumbnail'] ?? null;
        if ($request->hasFile('thumbnail_file')) {
            $path = $request->file('thumbnail_file')->store('posts', 'public');
            $thumbnailPath = '/storage/'.$path;
        }

        $cleanContent = $this->sanitizeHtml($validated['content']);

        Post::query()->create([
            'user_id' => $request->user()->id,
            'category_id' => $validated['category_id'] ?? null,
            'title' => $validated['title'],
            'slug' => $slug,
            'thumbnail' => $thumbnailPath,
            'excerpt' => $validated['excerpt'] ?? Str::limit(strip_tags($cleanContent), 160),
            'content' => $cleanContent,
            'type' => $validated['type'],
            'status' => $validated['status'],
            'published_at' => $validated['status'] === 'published' ? now() : null,
        ]);

        return redirect()->route('admin.posts.index')->with('success', 'Konten berhasil dibuat.');
    }

    public function edit(Post $post): Response
    {
        return Inertia::render('admin/posts/Form', [
            'post' => $post,
            'categories' => Category::query()->where('type', 'post')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'type' => ['required', 'in:news,announcement,achievement,page'],
            'status' => ['required', 'in:draft,published,archived'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'thumbnail_file' => ['nullable', 'image', 'max:2048'],
            'thumbnail' => ['nullable', 'string', 'max:255'],
        ]);

        $thumbnailPath = $validated['thumbnail'] ?? $post->thumbnail;
        if ($request->hasFile('thumbnail_file')) {
            if ($post->thumbnail && str_starts_with($post->thumbnail, '/storage/')) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $post->thumbnail));
            }
            $path = $request->file('thumbnail_file')->store('posts', 'public');
            $thumbnailPath = '/storage/'.$path;
        }

        $cleanContent = $this->sanitizeHtml($validated['content']);

        $post->update([
            'category_id' => $validated['category_id'] ?? null,
            'title' => $validated['title'],
            'thumbnail' => $thumbnailPath,
            'excerpt' => $validated['excerpt'] ?? Str::limit(strip_tags($cleanContent), 160),
            'content' => $cleanContent,
            'type' => $validated['type'],
            'status' => $validated['status'],
            'published_at' => $validated['status'] === 'published' && ! $post->published_at ? now() : $post->published_at,
        ]);

        return redirect()->route('admin.posts.index')->with('success', 'Konten berhasil diperbarui.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        if ($post->thumbnail && str_starts_with($post->thumbnail, '/storage/')) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $post->thumbnail));
        }
        $post->delete();

        return back()->with('success', 'Konten berhasil dihapus.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ]);

        Category::query()->firstOrCreate(
            ['slug' => Str::slug($validated['name'])],
            ['name' => $validated['name'], 'type' => 'post']
        );

        return back()->with('success', 'Kategori ditambahkan.');
    }

    private function sanitizeHtml(string $html): string
    {
        $allowed = '<p><br><b><strong><i><em><u><ul><ol><li><h1><h2><h3><h4><blockquote><a><img><hr>';
        $stripped = strip_tags($html, $allowed);
        $stripped = preg_replace('/\son\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $stripped) ?? $stripped;

        return preg_replace('/javascript\s*:/i', '', $stripped) ?? $stripped;
    }
}
