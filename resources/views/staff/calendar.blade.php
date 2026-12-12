@extends('layouts.staff')

@section('title', 'Publishing calendar')

@section('content')
<section class="staff-page">
    <div class="staff-page-heading">
        <div>
            <span class="staff-eyebrow">Plan the newsroom</span>
            <h1>Publishing calendar</h1>
            <p>Keep scheduled releases and published stories in view.</p>
        </div>
        <a class="staff-primary-button" href="{{ route('staff.articles.create') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            <span>Schedule a story</span>
        </a>
    </div>

    <section class="staff-calendar-panel" aria-label="{{ $month->format('F Y') }} publishing calendar">
        <div class="staff-calendar-toolbar">
            <a class="staff-calendar-arrow" href="{{ route('staff.calendar', ['month' => $previousMonth]) }}" aria-label="Previous month">‹</a>
            <h2>{{ $month->format('F Y') }}</h2>
            <a class="staff-calendar-arrow" href="{{ route('staff.calendar', ['month' => $nextMonth]) }}" aria-label="Next month">›</a>
            <a class="staff-calendar-today" href="{{ route('staff.calendar') }}">Today</a>
        </div>
        <div class="staff-calendar-grid">
            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                <div class="staff-calendar-weekday">{{ $weekday }}</div>
            @endforeach
            @foreach ($days as $day)
                <div @class([
                    'staff-calendar-day',
                    'is-outside-month' => ! $day['inMonth'],
                    'is-today' => $day['isToday'],
                ])>
                    <span class="staff-calendar-day-number">{{ $day['date']->day }}</span>
                    <div class="staff-calendar-events">
                        @foreach ($day['articles'] as $article)
                            <a class="staff-calendar-event staff-calendar-event-{{ $article->status }}"
                                href="{{ route('staff.articles.edit', ['article' => $article, 'status' => $article->status]) }}"
                                title="{{ $article->title }} · {{ $article->section->name }}">
                                <span>{{ $article->title }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="staff-calendar-legend">
            <span><i class="staff-calendar-legend-published"></i> Published</span>
            <span><i class="staff-calendar-legend-scheduled"></i> Scheduled</span>
        </div>
    </section>
</section>
@endsection
