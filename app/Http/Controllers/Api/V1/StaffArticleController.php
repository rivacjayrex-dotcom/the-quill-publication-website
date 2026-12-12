<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleResource;
use App\Models\Article;
use App\Services\ArticleContentWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StaffArticleController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Article::class);
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['draft', 'review', 'published'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $articles = Article::query()
            ->with(['author', 'section', 'tags', 'articleStatus', 'credits.creditType', 'credits.contributor'])
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('updated_at')
            ->paginate((int) ($validated['per_page'] ?? 10))
            ->withQueryString();

        return ArticleResource::collection($articles);
    }

    public function show(Request $request, Article $article): ArticleResource
    {
        Gate::authorize('view', $article);

        return new ArticleResource($article->load([
            'author',
            'section',
            'tags',
            'articleStatus',
            'credits.creditType',
            'credits.contributor',
        ]));
    }

    public function store(Request $request, ArticleContentWriter $writer)
    {
        $validated = $this->validated($request);
        $article = $writer->save(
            null,
            $request->user(),
            $validated,
            $validated['tags'] ?? [],
            $request->file('featured_image')
        );

        return (new ArticleResource($article))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.v1.staff.articles.show', $article));
    }

    public function update(Request $request, Article $article, ArticleContentWriter $writer): ArticleResource
    {
        Gate::authorize('update', $article);
        $validated = $this->validated($request, true);
        $attributes = array_merge([
            'title' => $article->title,
            'section_id' => $article->section_id,
            'excerpt' => $article->excerpt,
            'body' => $article->body,
            'featured_image_url' => $article->featured_image_url,
            'status' => $article->status,
        ], $validated);
        $tagNames = array_key_exists('tags', $validated)
            ? $validated['tags']
            : $article->tags()->pluck('name')->all();

        return new ArticleResource($writer->save(
            $article,
            $request->user(),
            $attributes,
            $tagNames,
            $request->file('featured_image')
        ));
    }

    public function destroy(Request $request, Article $article)
    {
        Gate::authorize('delete', $article);
        $article->delete();

        return response()->noContent();
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'title' => [$required, 'string', 'max:255'],
            'section_id' => [$required, 'integer', Rule::exists('sections', 'id')],
            'excerpt' => ['sometimes', 'nullable', 'string', 'max:500'],
            'body' => [$required, 'string', 'min:20'],
            'featured_image_url' => ['sometimes', 'nullable', 'url:http,https', 'max:2048'],
            'featured_image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_featured_image' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'required', Rule::in(['draft', 'review', 'published'])],
            'tags' => ['sometimes', 'array', 'max:10'],
            'tags.*' => ['string', 'max:80'],
            'credits' => ['sometimes', 'array:words-by,photojournalists,layout-by,illustration-by'],
            'credits.*' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
