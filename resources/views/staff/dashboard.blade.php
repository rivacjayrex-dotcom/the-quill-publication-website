@extends('layouts.staff')

@section('title', 'Newsroom home')

@section('content')
<section class="staff-dashboard">
    <div class="staff-page-heading">
        <div>
            <span class="staff-eyebrow">Your editorial workspace</span>
            <h1>Good day, {{ auth()->user()->name }}.</h1>
            <p>Here’s the latest from your newsroom.</p>
        </div>
        <a class="staff-primary-button" href="{{ route('staff.articles.create') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            <span>Write a story</span>
        </a>
    </div>

    <div class="staff-stat-grid">
        <a class="staff-stat-card" href="{{ route('staff.posts.index') }}">
            <span class="staff-stat-icon staff-stat-icon-published" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg>
            </span>
            <span class="staff-stat-label">Published stories</span>
            <strong>{{ $publishedCount }}</strong>
            <span class="staff-stat-foot">Visible to readers <span aria-hidden="true">→</span></span>
        </a>
        <a class="staff-stat-card" href="{{ route('staff.posts.index', ['status' => 'review']) }}">
            <span class="staff-stat-icon staff-stat-icon-review" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </span>
            <span class="staff-stat-label">In review</span>
            <strong>{{ $counts->get('review', 0) }}</strong>
            <span class="staff-stat-foot">Stories awaiting attention <span aria-hidden="true">→</span></span>
        </a>
        <a class="staff-stat-card" href="{{ route('staff.posts.index', ['status' => 'draft']) }}">
            <span class="staff-stat-icon staff-stat-icon-draft" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h8"/></svg>
            </span>
            <span class="staff-stat-label">Drafts</span>
            <strong>{{ $counts->get('draft', 0) }}</strong>
            <span class="staff-stat-foot">Keep shaping your stories <span aria-hidden="true">→</span></span>
        </a>
    </div>

    <section class="staff-panel" aria-labelledby="recent-posts-heading">
        <div class="staff-panel-heading">
            <div>
                <span class="staff-eyebrow">Fresh off the press</span>
                <h2 id="recent-posts-heading">Recently published</h2>
            </div>
            <a class="staff-text-link" href="{{ route('staff.posts.index') }}">All published posts <span aria-hidden="true">→</span></a>
        </div>
        @if ($recentArticles->isEmpty())
            <div class="staff-empty-state">
                <span class="staff-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M5 3.75h14A1.25 1.25 0 0 1 20.25 5v14A1.25 1.25 0 0 1 19 20.25H5A1.25 1.25 0 0 1 3.75 19V5A1.25 1.25 0 0 1 5 3.75Z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
                </span>
                <div><h3>No published stories yet</h3><p>When a story goes live, it’ll appear here.</p></div>
                <a class="staff-secondary-button" href="{{ route('staff.articles.create') }}">Start a story</a>
            </div>
        @else
            <div class="staff-table-scroll">
                <table class="staff-table">
                    <thead><tr><th>Story</th><th>Section</th><th>By</th><th>Published</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($recentArticles as $article)
                        <tr>
                            <td><a class="staff-story-title" href="{{ route('staff.articles.edit', $article) }}">{{ $article->title }}</a></td>
                            <td><span class="staff-section-pill">{{ $article->section->name }}</span></td>
                            <td>{{ $article->author->name }}</td>
                            <td>{{ $article->published_at->format('M j, Y') }}</td>
                            <td><a class="staff-row-action" href="{{ route('staff.articles.edit', $article) }}">Edit <span aria-hidden="true">↗</span></a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</section>
@endsection
