<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticleDailyView;
use App\Models\EditorialBoard;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicationController extends Controller
{
    public function home(): View
    {
        $stories = Article::published()
            ->with(['section', 'tags'])
            ->latest('published_at')
            ->take(7)
            ->get();

        $sections = Section::query()
            ->withCount(['articles as published_articles_count' => fn ($query) => $query->published()])
            ->orderBy('name')
            ->get();

        $editorialBoard = EditorialBoard::query()
            ->with('members.position')
            ->orderByDesc('is_current')
            ->orderByDesc('year')
            ->first();

        return view('publication.home', compact('stories', 'sections', 'editorialBoard'));
    }

    public function editorialBoard(Request $request): View
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', Rule::exists('editorial_boards', 'year')],
        ]);
        $boards = EditorialBoard::query()
            ->with(['members.position', 'members.teamMembers.position'])
            ->withCount('members')
            ->orderByDesc('year')
            ->get();
        $currentBoard = $boards->firstWhere('is_current', true) ?? $boards->first();
        $board = isset($validated['year'])
            ? $boards->firstWhere('year', (int) $validated['year'])
            : $currentBoard;

        return view('publication.editorial-board', compact('boards', 'board', 'currentBoard'));
    }

    public function section(Section $section): View
    {
        $stories = $section->articles()
            ->published()
            ->with(['section', 'tags'])
            ->latest('published_at')
            ->paginate(9);

        return view('publication.section', compact('section', 'stories'));
    }

    public function story(string $slug): View
    {
        $article = Article::published()
            ->with(['section', 'tags', 'credits.creditType', 'credits.contributor'])
            ->where('slug', $slug)
            ->firstOrFail();

        if (auth()->guest()) {
            $dailyView = ArticleDailyView::query()->firstOrCreate(
                ['article_id' => $article->id, 'view_date' => today()->toDateString()],
                ['views' => 0]
            );
            $dailyView->increment('views');
        }

        $relatedStories = Article::published()
            ->with(['section'])
            ->where('section_id', $article->section_id)
            ->where('id', '!=', $article->id)
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('publication.story', compact('article', 'relatedStories'));
    }

    public function search(Request $request): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = trim($validated['q'] ?? '');

        $stories = Article::published()
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($search) use ($term) {
                    $search->where('title', 'like', "%{$term}%")
                        ->orWhere('excerpt', 'like', "%{$term}%")
                        ->orWhere('body', 'like', "%{$term}%");
                });
            })
            ->with(['section', 'tags'])
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('publication.search', compact('stories', 'term'));
    }
}
