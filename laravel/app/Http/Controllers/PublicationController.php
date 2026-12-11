<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicationController extends Controller
{
    public function home(): View
    {
        $stories = Article::published()
            ->with(['author', 'section', 'tags'])
            ->latest('published_at')
            ->take(7)
            ->get();

        $sections = Section::query()
            ->withCount(['articles as published_articles_count' => fn ($query) => $query->published()])
            ->orderBy('name')
            ->get();

        return view('publication.home', compact('stories', 'sections'));
    }

    public function section(Section $section): View
    {
        $stories = $section->articles()
            ->published()
            ->with(['author', 'section', 'tags'])
            ->latest('published_at')
            ->paginate(9);

        return view('publication.section', compact('section', 'stories'));
    }

    public function story(string $slug): View
    {
        $article = Article::published()
            ->with(['author', 'section', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedStories = Article::published()
            ->with(['author', 'section'])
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
            ->with(['author', 'section', 'tags'])
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('publication.search', compact('stories', 'term'));
    }
}
