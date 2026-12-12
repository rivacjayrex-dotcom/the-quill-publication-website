<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\CreditType;
use App\Models\Section;
use App\Services\ArticleContentWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffArticleController extends Controller
{
    public function create(): View
    {
        return view('staff.articles.form', [
            'article' => new Article(['status' => 'draft']),
            'sections' => Section::query()->orderBy('name')->get(),
            'creditTypes' => CreditType::query()->orderBy('sort_order')->get(),
            'creditValues' => [],
            'tagNames' => '',
        ]);
    }

    public function store(Request $request, ArticleContentWriter $writer): RedirectResponse
    {
        $validated = $this->validated($request);
        $article = $writer->save(
            null,
            $request->user(),
            $validated,
            $validated['tags'] ?? '',
            $request->file('featured_image')
        );

        return redirect()->route('staff.articles.edit', $article)->with('status', 'Your story has been saved.');
    }

    public function edit(Request $request, Article $article): View
    {
        $this->authorizeArticle($request, $article, 'view');

        $article->load(['tags', 'credits.creditType', 'credits.contributor']);
        $creditValues = $article->credits
            ->groupBy(fn ($credit) => $credit->creditType->slug)
            ->map(fn ($credits) => $credits->pluck('contributor.name')->implode(', '))
            ->all();

        return view('staff.articles.form', [
            'article' => $article,
            'sections' => Section::query()->orderBy('name')->get(),
            'creditTypes' => CreditType::query()->orderBy('sort_order')->get(),
            'creditValues' => $creditValues,
            'tagNames' => $article->tags->pluck('name')->implode(', '),
        ]);
    }

    public function update(Request $request, Article $article, ArticleContentWriter $writer): RedirectResponse
    {
        $this->authorizeArticle($request, $article, 'update');
        $validated = $this->validated($request);
        $writer->save(
            $article,
            $request->user(),
            $validated,
            $validated['tags'] ?? '',
            $request->file('featured_image')
        );

        return redirect()->route('staff.articles.edit', $article)->with('status', 'Your story has been updated.');
    }

    public function destroy(Request $request, Article $article): RedirectResponse
    {
        $this->authorizeArticle($request, $article, 'delete');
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
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_featured_image' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['draft', 'review', 'published'])],
            'tags' => ['nullable', 'string', 'max:500'],
            'credits' => ['sometimes', 'array:words-by,photojournalists,layout-by,illustration-by'],
            'credits.*' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function authorizeArticle(Request $request, Article $article, string $ability): void
    {
        abort_unless($request->user()->can($ability, $article), 403);
    }
}
