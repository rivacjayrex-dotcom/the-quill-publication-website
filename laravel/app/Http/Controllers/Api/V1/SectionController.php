<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleResource;
use App\Http\Resources\SectionResource;
use App\Models\Article;
use App\Models\Section;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    public function index()
    {
        $sections = Section::query()
            ->whereIn('slug', Section::NAVIGATION_SLUGS)
            ->withCount(['articles as published_articles_count' => fn ($query) => $query->published()])
            ->get()
            ->sortBy(fn (Section $section) => array_search($section->slug, Section::NAVIGATION_SLUGS, true))
            ->values();

        return SectionResource::collection($sections);
    }

    public function show(Section $section): SectionResource
    {
        $this->ensurePublicSection($section);

        return new SectionResource($section->loadCount([
            'articles as published_articles_count' => fn ($query) => $query->published(),
        ]));
    }

    public function articles(Request $request, Section $section)
    {
        $this->ensurePublicSection($section);
        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $articles = Article::published()
            ->where('section_id', $section->id)
            ->with(['author', 'section', 'tags', 'credits.creditType', 'credits.contributor'])
            ->latest('published_at')
            ->paginate((int) ($validated['per_page'] ?? 10))
            ->withQueryString();

        return ArticleResource::collection($articles);
    }

    private function ensurePublicSection(Section $section): void
    {
        abort_unless(in_array($section->slug, Section::NAVIGATION_SLUGS, true), 404);
    }
}
