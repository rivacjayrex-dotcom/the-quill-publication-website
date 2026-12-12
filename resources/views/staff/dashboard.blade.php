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
        <a class="staff-stat-card" href="{{ route('staff.posts.index', ['status' => 'scheduled']) }}">
            <span class="staff-stat-icon staff-stat-icon-scheduled" aria-hidden="true">
                <svg viewBox="0 0 24 24"><rect x="3.75" y="5.75" width="16.5" height="14.5" rx="1.5"/><path d="M8 3.75v4M16 3.75v4M4 10h16M12 13v3l2 1"/></svg>
            </span>
            <span class="staff-stat-label">Scheduled</span>
            <strong>{{ $counts->get('scheduled', 0) }}</strong>
            <span class="staff-stat-foot">Set to publish later <span aria-hidden="true">→</span></span>
        </a>
    </div>

    <section class="staff-panel staff-analytics-panel" id="staff-analytics" aria-labelledby="analytics-heading">
        <div class="staff-panel-heading">
            <div>
                <span class="staff-eyebrow">Reader interest</span>
                <h2 id="analytics-heading">Story readership</h2>
            </div>
            <span class="staff-analytics-total">{{ number_format($viewTotal30Days) }} views <small>in the last 30 days</small></span>
        </div>
        <div class="staff-analytics-grid">
            <div class="staff-views-chart" role="img" aria-label="Daily story views during the last 14 days">
                @foreach ($dailyViews as $day)
                    @php($barHeight = $day['views'] > 0 ? max(8, (int) round($day['views'] / $maxDailyViews * 100)) : 3)
                    <div class="staff-chart-column" aria-label="{{ $day['date']->format('M j') }}: {{ $day['views'] }} views">
                        <span class="staff-chart-value">{{ $day['views'] ?: '' }}</span>
                        <div class="staff-chart-track"><span style="height: {{ $barHeight }}%"></span></div>
                        <time datetime="{{ $day['date']->toDateString() }}">{{ $day['date']->format('j') }}</time>
                    </div>
                @endforeach
            </div>
            <div class="staff-top-stories">
                <h3>Most-read stories</h3>
                @forelse ($topStories as $story)
                    <a class="staff-top-story" href="{{ route('staff.articles.edit', ['article' => $story, 'status' => 'published']) }}">
                        <span><strong>{{ $story->title }}</strong><small>{{ $story->section->name }}</small></span>
                        <b>{{ number_format($story->recent_views ?? 0) }}</b>
                    </a>
                @empty
                    <p class="staff-quiet-note">Published stories will show up here as readers visit them.</p>
                @endforelse
            </div>
        </div>
        <p class="staff-analytics-note">Daily totals are anonymous aggregate page views. No IP addresses, accounts, or tracking cookies are stored.</p>
    </section>

    <div class="staff-dashboard-columns">
        <section class="staff-panel staff-activity-panel" aria-labelledby="activity-heading">
            <div class="staff-panel-heading">
                <div>
                    <span class="staff-eyebrow">The newsroom pulse</span>
                    <h2 id="activity-heading">Recent activity</h2>
                </div>
                <a class="staff-text-link" href="{{ route('staff.activity.index') }}">View all <span aria-hidden="true">→</span></a>
            </div>
            @forelse ($activities as $activity)
                <div class="staff-activity-item">
                    <span class="staff-activity-marker" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg>
                    </span>
                    <div class="staff-activity-copy">
                        <p><strong>{{ $activity->actor?->name ?? 'Newsroom system' }}</strong>
                            @switch($activity->action)
                                @case('created') created a draft @break
                                @case('submitted_for_review') sent a story for review @break
                                @case('published') published a story @break
                                @case('scheduled') scheduled a story @break
                                @case('updated') updated a story @break
                                @case('status_changed') changed a story’s status @break
                                @case('deleted') deleted a story @break
                                @case('auto_published') automatically published a story @break
                                @case('profile_updated') updated their profile @break
                                @case('password_changed') changed their password @break
                                @case('signed_in') signed in @break
                                @case('signed_out') signed out @break
                                @case('board_created') created an editorial board @break
                                @case('board_updated') updated an editorial board @break
                                @case('board_member_created') added a board member @break
                                @case('board_member_updated') updated a board member @break
                                @case('board_member_deleted') removed a board member @break
                                @default performed a newsroom action
                            @endswitch
                        </p>
                        @if ($activity->article_title)<span class="staff-activity-article">{{ $activity->article_title }}</span>@endif
                        @if ($activity->subject)<span class="staff-activity-article">{{ $activity->subject }}</span>@endif
                        <time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->diffForHumans() }}</time>
                    </div>
                </div>
            @empty
                <p class="staff-quiet-note">Publishing and account events will appear here.</p>
            @endforelse
        </section>

        <section class="staff-panel staff-upcoming-panel" aria-labelledby="upcoming-heading">
            <div class="staff-panel-heading">
                <div>
                    <span class="staff-eyebrow">Coming up</span>
                    <h2 id="upcoming-heading">Scheduled stories</h2>
                </div>
                <a class="staff-text-link" href="{{ route('staff.calendar') }}">Calendar <span aria-hidden="true">→</span></a>
            </div>
            @forelse ($upcomingArticles as $article)
                <a class="staff-upcoming-story" href="{{ route('staff.articles.edit', ['article' => $article, 'status' => 'scheduled']) }}">
                    <span class="staff-upcoming-date">
                        <strong>{{ $article->published_at->format('j') }}</strong>
                        <small>{{ $article->published_at->format('M') }}</small>
                    </span>
                    <span class="staff-upcoming-copy"><strong>{{ $article->title }}</strong><small>{{ $article->section->name }} · {{ $article->published_at->format('g:i A') }}</small></span>
                </a>
            @empty
                <div class="staff-empty-state staff-upcoming-empty">
                    <div><h3>No upcoming stories</h3><p>Schedule an article to plan your next release.</p></div>
                    <a class="staff-secondary-button" href="{{ route('staff.articles.create') }}">Schedule one</a>
                </div>
            @endforelse
        </section>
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
