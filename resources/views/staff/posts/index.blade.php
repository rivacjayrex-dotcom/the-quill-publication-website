@extends('layouts.staff')

@section('title', ucfirst($status).' posts')

@section('content')
<section class="staff-page">
    <div class="staff-page-heading">
        <div>
            <span class="staff-eyebrow">The archive</span>
            <h1>{{ $status === 'review' ? 'In review' : ucfirst($status).' posts' }}</h1>
            <p>{{ $status === 'published' ? 'Browse, find, and update stories currently live on the publication.' : 'Track and update stories in your newsroom.' }}</p>
        </div>
        <a class="staff-primary-button" href="{{ route('staff.articles.create') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            <span>Write a story</span>
        </a>
    </div>

    <nav class="staff-post-tabs" aria-label="Filter stories by status">
        @foreach (['published' => 'Published', 'scheduled' => 'Scheduled', 'review' => 'In review', 'draft' => 'Drafts'] as $tabStatus => $tabLabel)
            <a @class(['staff-post-tab', 'is-active' => $status === $tabStatus]) href="{{ route('staff.posts.index', ['status' => $tabStatus]) }}" @if ($status === $tabStatus) aria-current="page" @endif>
                <span>{{ $tabLabel }}</span><strong>{{ $statusCounts[$tabStatus] }}</strong>
            </a>
        @endforeach
    </nav>

    <div class="staff-posts-toolbar">
        <form class="staff-posts-filters" action="{{ route('staff.posts.index') }}" method="get">
            <input type="hidden" name="status" value="{{ $status }}">
            <label class="staff-search-field">
                <span class="sr-only">Search stories</span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="Search story titles">
            </label>
            <label class="staff-filter-select">
                <span class="sr-only">Filter by section</span>
                <select name="section">
                    <option value="">All sections</option>
                    @foreach ($sections as $section)
                        <option value="{{ $section->slug }}" @selected($selectedSection === $section->slug)>{{ $section->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="staff-secondary-button" type="submit">Apply filters</button>
            @if ($search !== '' || $selectedSection !== '')
                <a class="staff-clear-filter" href="{{ route('staff.posts.index', ['status' => $status]) }}">Clear</a>
            @endif
        </form>
        <span class="staff-results-count">{{ $articles->total() }} {{ \Illuminate\Support\Str::plural('story', $articles->total()) }}</span>
    </div>

    @if ($articles->isEmpty())
        <div class="staff-empty-state staff-posts-empty">
            <span class="staff-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M5 3.75h14A1.25 1.25 0 0 1 20.25 5v14A1.25 1.25 0 0 1 19 20.25H5A1.25 1.25 0 0 1 3.75 19V5A1.25 1.25 0 0 1 5 3.75Z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
            </span>
            <div>
                <h2>{{ $search !== '' || $selectedSection !== '' ? 'No stories match these filters' : ($status === 'published' ? 'Nothing published yet' : ($status === 'scheduled' ? 'No stories scheduled' : ($status === 'review' ? 'No stories in review' : 'No drafts yet'))) }}</h2>
                <p>{{ $search !== '' || $selectedSection !== '' ? 'Try another search or clear the filters.' : 'Stories in this section will appear here for the whole newsroom.' }}</p>
            </div>
            @if ($search !== '' || $selectedSection !== '')
                <a class="staff-secondary-button" href="{{ route('staff.posts.index', ['status' => $status]) }}">Clear filters</a>
            @endif
        </div>
    @else
        <div class="staff-table-scroll staff-posts-table-wrap">
            <table class="staff-table staff-posts-table">
                <thead><tr><th>Story</th><th>Section</th><th>Author</th><th>Status</th><th>{{ $status === 'published' ? 'Published' : 'Updated' }}</th><th></th></tr></thead>
                <tbody>
                @foreach ($articles as $article)
                    <tr>
                        <td>
                            <a class="staff-story-title" href="{{ route('staff.articles.edit', ['article' => $article, 'status' => $status]) }}">{{ $article->title }}</a>
                            <span class="staff-story-slug">{{ $article->slug }}</span>
                        </td>
                        <td><span class="staff-section-pill">{{ $article->section->name }}</span></td>
                        <td>{{ $article->author->name }}</td>
                        <td><span class="staff-status-pill staff-status-{{ $article->status }}">{{ $article->articleStatus->name }}</span></td>
                        <td>{{ in_array($status, ['published', 'scheduled'], true) ? $article->published_at->format('M j, Y g:i A') : $article->updated_at->format('M j, Y') }}</td>
                        <td class="staff-post-actions">
                            <a class="staff-row-action" href="{{ route('staff.articles.edit', ['article' => $article, 'status' => $status]) }}">Edit <span aria-hidden="true">↗</span></a>
                            <a class="staff-icon-action" href="{{ route('stories.show', $article->slug) }}" target="_blank" rel="noopener" aria-label="View {{ $article->title }} on the publication" title="View on publication">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9"/><path d="M18 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h5"/></svg>
                            </a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($articles->hasPages())
            <div class="staff-pagination">{{ $articles->links() }}</div>
        @endif
    @endif
</section>
@endsection
