@extends('layouts.publication')

@section('title', 'Campus stories & student voices')

@section('content')
<section class="hero wrap">
    <div class="hero-copy">
        <div class="eyebrow"><span class="eyebrow-line"></span> The student press of Holy Trinity College</div>
        <h1>Our campus.<br><em>Our stories.</em></h1>
        <p>News, ideas, and the people shaping life at Holy Trinity College of General Santos City — reported by students, for everyone.</p>
        <a class="text-link" href="#latest">Explore the latest <span>↘</span></a>
    </div>
    <div class="hero-art">
        <img class="hero-art-logo" src="{{ asset('assets/quill-hero-logo.png') }}" alt="The Quill feather and circle logo">
    </div>
    <div class="hero-index"><span>01</span> &nbsp; A student-led publication</div>
</section>

<section class="latest-section" id="latest">
    <div class="wrap">
        <div class="section-heading">
            <div><span class="eyebrow">From the newsroom</span><h2>Latest stories</h2></div>
            <span class="heading-aside">Curiosity, with a campus address.</span>
        </div>
        @if ($stories->isEmpty())
            <div class="empty-stories">
                <span class="empty-icon">✳</span>
                <h3>The next story starts here.</h3>
                <p>Our newsroom is getting ready to share the voices, ideas, and moments that make this campus ours.</p>
                <a class="text-link" href="{{ route('login') }}">Visit the newsroom <span>↗</span></a>
            </div>
        @else
            @php($leadStory = $stories->first())
            <div class="story-grid">
                <article class="story-card story-lead">
                    <a class="story-art story-art-lead" href="{{ route('stories.show', $leadStory->slug) }}">
                        @if ($leadStory->featured_image_url)
                            <img src="{{ $leadStory->featured_image_url }}" alt="">
                        @else
                            <span class="art-letter">Q</span><span class="art-label">{{ $leadStory->section->name }}</span>
                        @endif
                    </a>
                    <div class="story-meta"><a href="{{ route('sections.show', $leadStory->section) }}">{{ $leadStory->section->name }}</a><span>{{ $leadStory->published_at->format('M j, Y') }}</span></div>
                    <h3><a href="{{ route('stories.show', $leadStory->slug) }}">{{ $leadStory->title }}</a></h3>
                    <p>{{ $leadStory->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($leadStory->body), 170) }}</p>
                    <span class="byline">By {{ $leadStory->author->name }}</span>
                </article>
                <div class="story-list">
                    @foreach ($stories->skip(1) as $story)
                        <article class="story-row">
                            <div class="row-number">{{ sprintf('%02d', $loop->iteration + 1) }}</div>
                            <div>
                                <div class="story-meta"><a href="{{ route('sections.show', $story->section) }}">{{ $story->section->name }}</a><span>{{ $story->published_at->format('M j, Y') }}</span></div>
                                <h3><a href="{{ route('stories.show', $story->slug) }}">{{ $story->title }}</a></h3>
                                <span class="byline">By {{ $story->author->name }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>

<section class="sections-band">
    <div class="wrap section-band-inner">
        <div><span class="eyebrow">Read what moves you</span><h2>Find your story.</h2></div>
        <div class="section-pills">
            @forelse ($sections as $section)
                <a href="{{ route('sections.show', $section) }}">{{ $section->name }} <span>↗</span></a>
            @empty
                <span>Campus · News · Features · Opinion</span>
            @endforelse
        </div>
    </div>
</section>
@endsection
