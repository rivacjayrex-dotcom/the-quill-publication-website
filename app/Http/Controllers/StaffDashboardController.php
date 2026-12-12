<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\View\View;

class StaffDashboardController extends Controller
{
    public function __invoke(): View
    {
        $counts = Article::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $publishedCount = Article::published()->count();
        $recentArticles = Article::published()
            ->with(['author', 'section'])
            ->latest('published_at')
            ->limit(5)
            ->get();

        return view('staff.dashboard', compact('counts', 'publishedCount', 'recentArticles'));
    }
}
