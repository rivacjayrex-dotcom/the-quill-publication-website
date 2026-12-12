<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticleDailyView;
use App\Models\EditorialActivity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class StaffDashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = CarbonImmutable::today(config('app.timezone'));
        $thirtyDaysAgo = $today->subDays(29)->toDateString();
        $counts = Article::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $publishedCount = Article::published()->count();
        $scheduledCount = $counts->get('scheduled', 0);
        $recentArticles = Article::published()
            ->with(['author', 'section'])
            ->latest('published_at')
            ->limit(5)
            ->get();
        $dailyTotals = ArticleDailyView::query()
            ->selectRaw('view_date, sum(views) as total')
            ->where('view_date', '>=', $today->subDays(13)->toDateString())
            ->groupBy('view_date')
            ->pluck('total', 'view_date');
        $dailyViews = collect(range(0, 13))->map(function (int $daysAgo) use ($today, $dailyTotals): array {
            $date = $today->subDays(13 - $daysAgo);

            return [
                'date' => $date,
                'views' => (int) $dailyTotals->get($date->toDateString(), 0),
            ];
        });
        $maxDailyViews = max(1, $dailyViews->max('views'));
        $viewTotal30Days = ArticleDailyView::query()
            ->where('view_date', '>=', $thirtyDaysAgo)
            ->sum('views');
        $topStories = Article::published()
            ->with('section')
            ->withSum([
                'dailyViews as recent_views' => fn (Builder $query) => $query->where('view_date', '>=', $thirtyDaysAgo),
            ], 'views')
            ->orderByDesc('recent_views')
            ->limit(5)
            ->get();
        $upcomingArticles = Article::query()
            ->where('status', 'scheduled')
            ->where('published_at', '>', now())
            ->with('section')
            ->orderBy('published_at')
            ->limit(5)
            ->get();
        $activities = EditorialActivity::query()
            ->with('actor')
            ->latest()
            ->limit(8)
            ->get();

        return view('staff.dashboard', compact(
            'counts',
            'publishedCount',
            'scheduledCount',
            'recentArticles',
            'dailyViews',
            'maxDailyViews',
            'viewTotal30Days',
            'topStories',
            'upcomingArticles',
            'activities'
        ));
    }
}
