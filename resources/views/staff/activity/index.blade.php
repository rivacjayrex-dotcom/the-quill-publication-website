@extends('layouts.staff')

@section('title', 'Editorial activity')

@section('content')
<section class="staff-page">
    <div class="staff-page-heading">
        <div>
            <span class="staff-eyebrow">Newsroom history</span>
            <h1>Editorial activity</h1>
            <p>A shared timeline of publishing and account actions.</p>
        </div>
        <a class="staff-secondary-button" href="{{ route('staff.dashboard') }}">Back to home</a>
    </div>

    <section class="staff-activity-page-panel" aria-label="Recent newsroom activity">
        @forelse ($activities as $activity)
            <article class="staff-activity-item">
                <span class="staff-activity-marker" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg>
                </span>
                <div class="staff-activity-copy">
                    <p>
                        <strong>{{ $activity->actor?->name ?? 'Newsroom system' }}</strong>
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
                    @if ($activity->article_title)
                        <span class="staff-activity-article">{{ $activity->article_title }}</span>
                    @endif
                    @if ($activity->subject)
                        <span class="staff-activity-article">{{ $activity->subject }}</span>
                    @endif
                    <time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->diffForHumans() }}</time>
                </div>
            </article>
        @empty
            <div class="staff-activity-empty">
                <h2>No newsroom activity yet</h2>
                <p>Story updates and publishing events will appear here.</p>
            </div>
        @endforelse
        @if ($activities->hasPages())
            <div class="staff-pagination">{{ $activities->links() }}</div>
        @endif
    </section>
</section>
@endsection
