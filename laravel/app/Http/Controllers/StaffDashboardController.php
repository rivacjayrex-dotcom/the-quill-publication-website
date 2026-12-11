<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $articles = Article::query()
            ->with(['author', 'section', 'articleStatus'])
            ->latest('updated_at')
            ->paginate(12);

        $counts = Article::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('staff.dashboard', compact('articles', 'counts'));
    }
}
