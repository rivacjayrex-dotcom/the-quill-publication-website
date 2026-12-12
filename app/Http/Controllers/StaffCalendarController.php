<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffCalendarController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = CarbonImmutable::createFromFormat(
            '!Y-m',
            $validated['month'] ?? now()->format('Y-m'),
            config('app.timezone')
        );
        $monthStart = $month->startOfMonth();
        $gridStart = $monthStart->startOfWeek();
        $gridEnd = $monthStart->endOfMonth()->endOfWeek();

        $articlesByDate = Article::query()
            ->whereIn('status', ['published', 'scheduled'])
            ->whereBetween('published_at', [$gridStart, $gridEnd])
            ->with('section')
            ->orderBy('published_at')
            ->get()
            ->groupBy(fn (Article $article) => $article->published_at->toDateString());

        $days = collect();
        for ($date = $gridStart; $date <= $gridEnd; $date = $date->addDay()) {
            $days->push([
                'date' => $date,
                'articles' => $articlesByDate->get($date->toDateString(), collect()),
                'inMonth' => $date->month === $monthStart->month,
                'isToday' => $date->isToday(),
            ]);
        }

        return view('staff.calendar', [
            'month' => $monthStart,
            'days' => $days,
            'previousMonth' => $monthStart->subMonth()->format('Y-m'),
            'nextMonth' => $monthStart->addMonth()->format('Y-m'),
        ]);
    }
}
