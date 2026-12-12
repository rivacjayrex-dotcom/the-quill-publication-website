@extends('layouts.publication')

@section('title', $term === '' ? 'Search stories' : 'Search: '.$term)

@section('content')
<section class="page-intro wrap">
    <span class="eyebrow">The Quill / Search</span>
    <h1>Stories &amp; voices</h1>
    <form action="{{ route('search') }}" method="get" class="large-search">
        <label class="sr-only" for="story-search">Search published stories</label>
        <input id="story-search" name="q" value="{{ $term }}" placeholder="What are you looking for?">
        <button type="submit">Search <span>↗</span></button>
    </form>
</section>
<section class="wrap archive-grid">
    @forelse ($stories as $story)
        <article class="archive-card">
            <div class="story-meta"><a href="{{ route('sections.show', $story->section) }}">{{ $story->section->name }}</a><span>{{ $story->published_at->format('M j, Y') }}</span></div>
            @php($titleLength = \Illuminate\Support\Str::length($story->title))
            <h2 @class([
                'headline-long' => $titleLength > 65 && $titleLength <= 95,
                'headline-very-long' => $titleLength > 95,
            ])><a href="{{ route('stories.show', $story->slug) }}">{{ $story->title }}</a></h2>
            <p>{{ $story->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($story->body), 150) }}</p>
        </article>
    @empty
        <div class="empty-stories archive-empty">
            <h3>{{ $term === '' ? 'Start with a search.' : 'No stories found.' }}</h3>
            <p>{{ $term === '' ? 'Search published stories from The Quill.' : 'Try another phrase or browse a section.' }}</p>
        </div>
    @endforelse
</section>
<div class="wrap pagination-wrap">{{ $stories->links() }}</div>
@endsection
