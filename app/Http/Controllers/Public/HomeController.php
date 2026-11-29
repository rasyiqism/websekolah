<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Agenda;
use App\Models\Banner;
use App\Models\Gallery;
use App\Models\Post;
use App\Models\Testimonial;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/Home', [
            'banners' => Banner::query()->active()->get(),
            'latestPosts' => Post::query()
                ->with(['category', 'author:id,name'])
                ->published()
                ->whereIn('type', ['news', 'announcement'])
                ->latest('published_at')
                ->take(6)
                ->get(),
            'achievements' => Post::query()
                ->with('category')
                ->published()
                ->where('type', 'achievement')
                ->latest('published_at')
                ->take(3)
                ->get(),
            'galleries' => Gallery::query()->latest()->take(4)->get(),
            'agendas' => Agenda::query()
                ->where('is_active', true)
                ->whereDate('event_date', '>=', now()->toDateString())
                ->orderBy('event_date')
                ->take(4)
                ->get(),
            'testimonials' => Testimonial::query()
                ->where('is_active', true)
                ->latest()
                ->take(3)
                ->get(),
        ]);
    }
}
