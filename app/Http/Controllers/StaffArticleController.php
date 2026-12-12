<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\CreditType;
use App\Models\EditorialActivity;
use App\Models\Section;
use App\Services\ArticleContentWriter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffArticleController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'section' => ['nullable', 'string', Rule::exists('sections', 'slug')],
            'status' => ['nullable', Rule::in(['published', 'review', 'draft', 'scheduled'])],
        ]);
        $search = trim($filters['q'] ?? '');
        $selectedSection = $filters['section'] ?? '';
        $status = $filters['status'] ?? 'published';

        $query = Article::query()
            ->with(['articleStatus', 'author', 'section'])
            ->when(
                $status === 'published',
                fn (Builder $query) => $query->published(),
                fn (Builder $query) => $query->where('status', $status)
            )
            ->when($search !== '', fn (Builder $query) => $query->where('title', 'like', '%'.$search.'%'))
            ->when($selectedSection !== '', fn (Builder $query) => $query->whereHas(
                'section',
                fn (Builder $query) => $query->where('slug', $selectedSection)
            ));

        $articles = $query
            ->when($status === 'published', fn (Builder $query) => $query->latest('published_at'))
            ->when($status === 'scheduled', fn (Builder $query) => $query->orderBy('published_at'))
            ->when(in_array($status, ['review', 'draft'], true), fn (Builder $query) => $query->latest('updated_at'))
            ->paginate(15)
            ->withQueryString();

        $sections = Section::query()->orderBy('name')->get();
        $statusCounts = [
            'published' => Article::published()->count(),
            'review' => Article::query()->where('status', 'review')->count(),
            'draft' => Article::query()->where('status', 'draft')->count(),
            'scheduled' => Article::query()->where('status', 'scheduled')->count(),
        ];

        return view('staff.posts.index', compact('articles', 'sections', 'search', 'selectedSection', 'status', 'statusCounts'));
    }

    public function create(): View
    {
        return view('staff.articles.form', [
            'article' => new Article(['status' => 'draft']),
            'sections' => Section::query()->orderBy('name')->get(),
            'creditTypes' => CreditType::query()->orderBy('sort_order')->get(),
            'creditValues' => [],
            'tagNames' => '',
            'returnStatus' => 'published',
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
        $action = match ($article->status) {
            'published' => 'published',
            'scheduled' => 'scheduled',
            'review' => 'submitted_for_review',
            default => 'created',
        };
        $this->recordActivity($request, $action, $article);

        return redirect()->route('staff.articles.edit', ['article' => $article, 'status' => $article->status])
            ->with('status', 'Your story has been saved.');
    }

    public function edit(Request $request, Article $article): View
    {
        $this->authorizeArticle($request, $article, 'view');
        $returnStatus = $request->query('status', 'published');
        abort_unless(in_array($returnStatus, ['published', 'review', 'draft', 'scheduled'], true), 404);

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
            'returnStatus' => $returnStatus,
        ]);
    }

    public function update(Request $request, Article $article, ArticleContentWriter $writer): RedirectResponse
    {
        $this->authorizeArticle($request, $article, 'update');
        $previousStatus = $article->status;
        $validated = $this->validated($request);
        $writer->save(
            $article,
            $request->user(),
            $validated,
            $validated['tags'] ?? '',
            $request->file('featured_image')
        );
        $action = $previousStatus === $article->status
            ? 'updated'
            : match ($article->status) {
                'published' => 'published',
                'scheduled' => 'scheduled',
                'review' => 'submitted_for_review',
                default => 'status_changed',
            };
        $this->recordActivity($request, $action, $article);

        return redirect()->route('staff.articles.edit', ['article' => $article, 'status' => $article->status])
            ->with('status', 'Your story has been updated.');
    }

    public function destroy(Request $request, Article $article): RedirectResponse
    {
        $this->authorizeArticle($request, $article, 'delete');
        $this->recordActivity($request, 'deleted', $article);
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
            'status' => ['required', Rule::in(['draft', 'review', 'published', 'scheduled'])],
            'scheduled_at' => ['nullable', 'required_if:status,scheduled', 'date', 'after:now'],
            'tags' => ['nullable', 'string', 'max:500'],
            'credits' => ['sometimes', 'array:words-by,photojournalists,layout-by,illustration-by'],
            'credits.*' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function authorizeArticle(Request $request, Article $article, string $ability): void
    {
        abort_unless($request->user()->can($ability, $article), 403);
    }

    private function recordActivity(Request $request, string $action, Article $article): void
    {
        EditorialActivity::create([
            'actor_id' => $request->user()->id,
            'article_id' => $article->id,
            'article_title' => $article->title,
            'action' => $action,
        ]);
    }
}
