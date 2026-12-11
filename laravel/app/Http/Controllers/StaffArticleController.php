<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Section;
use App\Models\Tag;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffArticleController extends Controller
{
    public function create(): View
    {
        return view('staff.articles.form', [
            'article' => new Article(['status' => 'draft']),
            'sections' => Section::query()->orderBy('name')->get(),
            'tagNames' => '',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $user = $request->user();
        $status = $user->role === 'writer' ? ($validated['status'] ?? 'draft') : $validated['status'];
        $this->ensureCanSetStatus($user->role, $status);

        $article = DB::transaction(function () use ($validated, $user, $status) {
            $article = Article::create($this->articleData($validated, $user->id, $status));
            $article->tags()->sync($this->tagIds($validated['tags'] ?? ''));

            return $article;
        });

        return redirect()->route('staff.articles.edit', $article)->with('status', 'Your story has been saved.');
    }

    public function edit(Request $request, Article $article): View
    {
        $this->authorizeArticle($request, $article);

        return view('staff.articles.form', [
            'article' => $article->load('tags'),
            'sections' => Section::query()->orderBy('name')->get(),
            'tagNames' => $article->tags->pluck('name')->implode(', '),
        ]);
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $this->authorizeArticle($request, $article);
        $validated = $this->validated($request);
        $user = $request->user();
        $status = $user->role === 'writer' ? ($validated['status'] ?? 'draft') : $validated['status'];
        $this->ensureCanSetStatus($user->role, $status);

        DB::transaction(function () use ($article, $validated, $status) {
            $article->update($this->articleData(
                $validated,
                $article->author_id,
                $status,
                $article->id,
                $article->published_at
            ));
            $article->tags()->sync($this->tagIds($validated['tags'] ?? ''));
        });

        return redirect()->route('staff.articles.edit', $article)->with('status', 'Your story has been updated.');
    }

    public function destroy(Request $request, Article $article): RedirectResponse
    {
        $this->authorizeArticle($request, $article);
        $article->delete();

        return redirect()->route('staff.dashboard')->with('status', 'The story has been deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'section_id' => ['required', 'integer', Rule::exists('sections', 'id')],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'min:20'],
            'featured_image_url' => ['nullable', 'url:http,https', 'max:2048'],
            'status' => ['required', Rule::in(['draft', 'review', 'published'])],
            'tags' => ['nullable', 'string', 'max:500'],
        ]);
    }

    private function articleData(
        array $validated,
        int $authorId,
        string $status,
        ?int $articleId = null,
        ?CarbonInterface $existingPublishedAt = null
    ): array {
        $slug = Str::slug($validated['title']);
        $slug = $slug !== '' ? $slug : 'story';
        $existing = Article::query()
            ->where('slug', $slug)
            ->when($articleId, fn ($query) => $query->where('id', '!=', $articleId))
            ->exists();
        if ($existing) {
            $slug .= '-'.Str::lower(Str::random(6));
        }

        return [
            'author_id' => $authorId,
            'section_id' => $validated['section_id'],
            'status' => $status,
            'title' => $validated['title'],
            'slug' => $slug,
            'excerpt' => $validated['excerpt'] ?? null,
            'body' => $validated['body'],
            'featured_image_url' => $validated['featured_image_url'] ?? null,
            'published_at' => $status === 'published' ? ($existingPublishedAt ?? now()) : null,
        ];
    }

    private function tagIds(string $tagNames): array
    {
        return collect(explode(',', $tagNames))
            ->map(fn ($name) => trim($name))
            ->filter()
            ->unique(fn ($name) => Str::lower($name))
            ->map(fn ($name) => Tag::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            )->id)
            ->all();
    }

    private function ensureCanSetStatus(string $role, string $status): void
    {
        abort_if($role === 'writer' && $status === 'published', 403, 'Only editors can publish stories.');
    }

    private function authorizeArticle(Request $request, Article $article): void
    {
        $isEditor = in_array($request->user()->role, ['admin', 'editor'], true);
        abort_unless(
            $isEditor || ($article->author_id === $request->user()->id && $article->status !== 'published'),
            403
        );
    }
}
