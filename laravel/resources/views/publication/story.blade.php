@extends('layouts.publication')

@section('title', $article->title)
@section('meta_description', $article->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($article->body), 155))

@section('content')
<article class="story-page wrap">
    <div class="story-heading">
        <a class="eyebrow" href="{{ route('sections.show', $article->section) }}">{{ $article->section->name }} <span>↗</span></a>
        <h1>{{ $article->title }}</h1>
        @if ($article->excerpt)<p class="story-deck">{{ $article->excerpt }}</p>@endif
        <div class="story-credit"><span>By <strong>{{ $article->author->name }}</strong></span><span>{{ $article->published_at->format('F j, Y') }}</span></div>
    </div>
    @if ($article->featured_image_url)
        <figure class="story-cover"><img src="{{ $article->featured_image_url }}" alt=""></figure>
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
                    <article><span class="story-meta">{{ $story->published_at->format('M j, Y') }}</span><h3><a href="{{ route('stories.show', $story->slug) }}">{{ $story->title }}</a></h3><span class="byline">By {{ $story->author->name }}</span></article>
                @endforeach
            </div>
        </div>
    </section>
@endif
@endsection
