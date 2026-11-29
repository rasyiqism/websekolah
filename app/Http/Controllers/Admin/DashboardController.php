<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeedbackMessage;
use App\Models\Post;
use App\Models\PpdbRegistration;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $canManageContent = $user->hasAnyRole(['super-admin', 'operator']);
        $canManagePpdb = $user->hasAnyRole(['super-admin', 'panitia-ppdb']);

        return Inertia::render('Dashboard', [
            'stats' => [
                'published_posts' => $canManageContent ? Post::query()->where('status', 'published')->count() : null,
                'unread_feedback' => $canManageContent ? FeedbackMessage::query()->where('status', 'unread')->count() : null,
                'total_ppdb' => $canManagePpdb ? PpdbRegistration::query()->count() : null,
                'verified_ppdb' => $canManagePpdb ? PpdbRegistration::query()->whereIn('status', ['verified', 'passed'])->count() : null,
            ],
            'recentPosts' => $canManageContent
                ? Post::query()->with('category')->latest()->take(5)->get()
                : [],
            'recentFeedback' => $canManageContent
                ? FeedbackMessage::query()->latest()->take(5)->get()
                : [],
        ]);
    }
}
