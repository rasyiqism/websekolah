<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Post::query()
            ->with(['category', 'author:id,name'])
            ->published()
            ->where('type', '!=', 'page');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->string('category')->toString()));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }

        return Inertia::render('public/Posts/Index', [
            'posts' => $query->latest('published_at')->paginate(9)->withQueryString(),
            'categories' => Category::query()->where('type', 'post')->orderBy('name')->get(),
            'filters' => $request->only(['search', 'category', 'type']),
        ]);
    }

    public function show(string $slug): Response
    {
        $post = Post::query()
            ->with(['category', 'author:id,name'])
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $post->increment('views_count');

        $related = Post::query()
            ->with('category')
            ->published()
            ->where('id', '!=', $post->id)
            ->where('type', $post->type)
            ->latest('published_at')
            ->take(3)
            ->get();

        return Inertia::render('public/Posts/Show', [
            'post' => $post,
            'relatedPosts' => $related,
        ]);
    }
}
