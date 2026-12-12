<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleResource;
use App\Models\Article;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'section' => ['nullable', 'string', Rule::in(Section::NAVIGATION_SLUGS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $term = trim($validated['q'] ?? '');
        $articles = Article::published()
            ->with(['author', 'section', 'tags', 'credits.creditType', 'credits.contributor'])
            ->when($validated['section'] ?? null, fn ($query, $slug) => $query->whereHas(
                'section',
                fn ($sectionQuery) => $sectionQuery->where('slug', $slug)
            ))
            ->when($term !== '', fn ($query) => $query->where(function ($search) use ($term) {
                $search->where('title', 'like', "%{$term}%")
                    ->orWhere('excerpt', 'like', "%{$term}%")
                    ->orWhere('body', 'like', "%{$term}%");
            }))
            ->latest('published_at')
            ->paginate((int) ($validated['per_page'] ?? 10))
            ->withQueryString();

        return ArticleResource::collection($articles);
    }

    public function show(Article $article): ArticleResource
    {
        abort_unless(
            $article->status === 'published'
                && $article->published_at !== null
                && $article->published_at->isPast(),
            404
        );

        return new ArticleResource($article->load([
            'author',
            'section',
            'tags',
            'credits.creditType',
            'credits.contributor',
        ]));
    }
}
