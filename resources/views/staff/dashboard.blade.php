@extends('layouts.publication')

@section('title', 'Newsroom')

@section('content')
<section class="staff-page wrap">
    <div class="staff-heading">
        <div><span class="eyebrow">The Quill / Newsroom</span><h1>Your newsroom.</h1><p>Welcome, {{ auth()->user()->name }}. Here’s what’s on the desk.</p></div>
        <div class="staff-actions">
            <a class="button-primary" href="{{ route('staff.articles.create') }}">Write a story <span>↗</span></a>
            <form action="{{ route('staff.logout') }}" method="post">@csrf<button class="button-quiet" type="submit">Sign out</button></form>
        </div>
    </div>
    <div class="dashboard-stats">
        <div><span>Drafts</span><strong>{{ $counts->get('draft', 0) }}</strong></div>
        <div><span>In review</span><strong>{{ $counts->get('review', 0) }}</strong></div>
        <div><span>Published</span><strong>{{ $counts->get('published', 0) }}</strong></div>
    </div>
    <div class="table-heading"><h2>Stories</h2><span>{{ $articles->total() }} total</span></div>
    <div class="table-scroll">
        <table class="stories-table">
            <thead><tr><th>Story</th><th>Section</th><th>Author</th><th>Status</th><th>Updated</th><th></th></tr></thead>
            <tbody>
            @forelse ($articles as $article)
                <tr>
                    <td><a class="table-title" href="{{ route('staff.articles.edit', $article) }}">{{ $article->title }}</a></td>
                    <td>{{ $article->section->name }}</td>
                    <td>{{ $article->author->name }}</td>
                    <td><span class="status-badge status-{{ $article->status }}">{{ $article->articleStatus->name }}</span></td>
                    <td>{{ $article->updated_at->format('M j, Y') }}</td>
                    <td><a class="table-edit" href="{{ route('staff.articles.edit', $article) }}">Edit ↗</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="table-empty">No stories yet. Start your first draft.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $articles->links() }}</div>
</section>
@endsection
