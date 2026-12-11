@extends('layouts.publication')

@section('title', $section->name)

@section('content')
<section class="page-intro wrap">
    <span class="eyebrow">The Quill / Section</span>
    <h1>{{ $section->name }}</h1>
    <p>{{ $section->description }}</p>
</section>
<section class="wrap archive-grid">
    @forelse ($stories as $story)
        <article class="archive-card">
            <a class="story-art" href="{{ route('stories.show', $story->slug) }}">
                @if ($story->featured_image_url)
                    <img src="{{ $story->featured_image_url }}" alt="">
                @else
                    <span class="art-letter">Q</span><span class="art-label">{{ $section->name }}</span>
                @endif
            </a>
            <div class="story-meta"><span>{{ $story->published_at->format('M j, Y') }}</span></div>
            <h2><a href="{{ route('stories.show', $story->slug) }}">{{ $story->title }}</a></h2>
            <p>{{ $story->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($story->body), 150) }}</p>
            <span class="byline">By {{ $story->author->name }}</span>
        </article>
    @empty
        <div class="empty-stories archive-empty"><h3>No stories in this section yet.</h3><p>Check back soon for the latest from our newsroom.</p></div>
    @endforelse
</section>
<div class="wrap pagination-wrap">{{ $stories->links() }}</div>
@endsection
