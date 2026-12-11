@extends('layouts.publication')

@section('title', $article->title)
@section('meta_description', $article->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($article->body), 155))

@section('content')
<article class="story-page wrap">
    <div class="story-heading">
        <a class="eyebrow" href="{{ route('sections.show', $article->section) }}">{{ $article->section->name }} <span>↗</span></a>
        @php($titleLength = \Illuminate\Support\Str::length($article->title))
        <h1 @class([
            'headline-long' => $titleLength > 65 && $titleLength <= 95,
            'headline-very-long' => $titleLength > 95,
        ])>{{ $article->title }}</h1>
        @if ($article->excerpt)<p class="story-deck">{{ $article->excerpt }}</p>@endif
        <div class="story-credit"><span>{{ $article->published_at->format('F j, Y') }}</span></div>
        @if ($article->credits->isNotEmpty())
            <div class="story-contributor-credits" aria-label="Story credits">
                @foreach ($article->credits->sortBy(fn ($credit) => $credit->creditType->sort_order)->groupBy(fn ($credit) => $credit->creditType->slug) as $credits)
                    @php($creditType = $credits->first()->creditType)
                    @php($contributorNames = $credits->pluck('contributor.name')->implode(', '))
                    <span class="story-credit-item" role="group" aria-label="{{ $creditType->label }} {{ $contributorNames }}" title="{{ $creditType->label }}">
                        @switch($creditType->slug)
                            @case('words-by')
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 20h9"/>
                                    <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/>
                                    <path d="m15 5 3 3"/>
                                </svg>
                                @break
                            @case('photojournalists')
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14.5 4h-5L8 7H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3z"/>
                                    <circle cx="12" cy="13" r="3"/>
                                </svg>
                                @break
                            @case('layout-by')
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <path d="M3 9h18M9 21V9"/>
                                </svg>
                                @break
                            @case('illustration-by')
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 22a1 1 0 0 1 0-20 10 10 0 0 1 10 10c0 1.1-.9 2-2 2h-2.5a1.5 1.5 0 0 0-1.1 2.5 1.5 1.5 0 0 1-1.1 2.5H12Z"/>
                                    <circle cx="7.5" cy="10.5" r=".5" fill="currentColor"/>
                                    <circle cx="12" cy="7.5" r=".5" fill="currentColor"/>
                                    <circle cx="16.5" cy="10.5" r=".5" fill="currentColor"/>
                                    <circle cx="12" cy="15" r=".5" fill="currentColor"/>
                                </svg>
                                @break
                        @endswitch
                        <span>{{ $contributorNames }}</span>
                    </span>
                @endforeach
            </div>
        @endif
    </div>
    @if ($article->featured_image_display_url)
        <figure class="story-cover"><img src="{{ $article->featured_image_display_url }}" alt="{{ $article->title }}"></figure>
    @else
        <div class="story-cover story-cover-art"><span>THE QUILL</span><strong>{{ $article->section->name }}</strong></div>
    @endif
    <div class="story-body">
        @foreach (preg_split('/\R{2,}/', trim($article->body)) as $paragraph)
            @if (trim($paragraph) !== '')<p>{{ trim($paragraph) }}</p>@endif
        @endforeach
        @if ($article->tags->isNotEmpty())
            <div class="tag-list">@foreach ($article->tags as $tag)<span>#{{ $tag->name }}</span>@endforeach</div>
        @endif
    </div>
</article>
@if ($relatedStories->isNotEmpty())
    <section class="related-section">
        <div class="wrap">
            <div class="section-heading"><div><span class="eyebrow">Keep reading</span><h2>More from {{ $article->section->name }}</h2></div></div>
            <div class="related-grid">
                @foreach ($relatedStories as $story)
                    @php($titleLength = \Illuminate\Support\Str::length($story->title))
                    <article><span class="story-meta">{{ $story->published_at->format('M j, Y') }}</span><h3 @class([
                        'headline-long' => $titleLength > 65 && $titleLength <= 95,
                        'headline-very-long' => $titleLength > 95,
                    ])><a href="{{ route('stories.show', $story->slug) }}">{{ $story->title }}</a></h3></article>
                @endforeach
            </div>
        </div>
    </section>
@endif
@endsection
