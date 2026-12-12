@extends('layouts.publication')

@section('title', 'Campus stories & student voices')

@section('content')
<section class="hero wrap">
    <div class="hero-copy">
        <h1>Your Blood<br><em>Is Our Ink</em></h1>
        <p>News, ideas, and the people shaping life at Holy Trinity College of General Santos City — reported by students, for everyone.</p>
        <a class="text-link" href="#latest">Explore the latest <span>↘</span></a>
    </div>
    <div class="hero-art">
        <img class="hero-art-logo" src="{{ asset('assets/quill-hero-logo.png') }}" alt="The Quill feather and circle logo">
    </div>
</section>

<section
    class="latest-section"
    id="latest"
    data-live-article-feed
    data-articles-endpoint="{{ route('api.v1.articles.index') }}"
    data-latest-article-id="{{ $stories->first()?->id ?? '' }}"
>
    <div class="wrap">
        <div class="section-heading">
            <div><span class="eyebrow">From the Quill</span><h2><b>Latest stories</b></h2></div>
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
                    @php($leadTitleLength = \Illuminate\Support\Str::length($leadStory->title))
                    <a class="story-art story-art-lead" href="{{ route('stories.show', $leadStory->slug) }}">
                        @if ($leadStory->featured_image_display_url)
                            <img src="{{ $leadStory->featured_image_display_url }}" alt="{{ $leadStory->title }}">
                        @else
                            <span class="art-letter">Q</span><span class="art-label">{{ $leadStory->section->name }}</span>
                        @endif
                    </a>
                    <div class="story-meta"><a href="{{ route('sections.show', $leadStory->section) }}">{{ $leadStory->section->name }}</a><span>{{ $leadStory->published_at->format('M j, Y') }}</span></div>
                    <h3 @class([
                        'headline-long' => $leadTitleLength > 65 && $leadTitleLength <= 95,
                        'headline-very-long' => $leadTitleLength > 95,
                    ])><a href="{{ route('stories.show', $leadStory->slug) }}">{{ $leadStory->title }}</a></h3>
                    <p>{{ $leadStory->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($leadStory->body), 170) }}</p>
                </article>
                <div class="story-list">
                    @foreach ($stories->skip(1) as $story)
                        <article class="story-row">
                            <div class="row-number">{{ sprintf('%02d', $loop->iteration + 1) }}</div>
                            <div>
                                @php($titleLength = \Illuminate\Support\Str::length($story->title))
                                <div class="story-meta"><a href="{{ route('sections.show', $story->section) }}">{{ $story->section->name }}</a><span>{{ $story->published_at->format('M j, Y') }}</span></div>
                                <h3 @class([
                                    'headline-long' => $titleLength > 65 && $titleLength <= 95,
                                    'headline-very-long' => $titleLength > 95,
                                ])><a href="{{ route('stories.show', $story->slug) }}">{{ $story->title }}</a></h3>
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

@if ($editorialBoard)
    <section class="home-board-section">
        <div class="wrap home-board-inner">
            <div>
                <span class="eyebrow">The people behind the publication</span>
                <h2>Meet EDB {{ $editorialBoard->year }}</h2>
                <p>Get to know the editors and staff who bring The Quill to life.</p>
            </div>
            <div class="home-board-people">
                @forelse ($editorialBoard->members->take(4) as $member)
                    <span><strong>{{ $member->name }}</strong><small>{{ $member->position->title }}</small></span>
                @empty
                    <span><strong>Board members coming soon</strong><small>Our editorial team will be introduced here.</small></span>
                @endforelse
                <a class="text-link" href="{{ route('editorial-board.index', ['year' => $editorialBoard->year]) }}">Meet the whole board <span>↗</span></a>
            </div>
        </div>
    </section>
@endif
@endsection

@push('scripts')
<script>
(() => {
    const feed = document.querySelector('[data-live-article-feed]');
    const status = document.getElementById('story-update-status');

    if (!feed || !status) {
        return;
    }

    const latestArticleId = feed.dataset.latestArticleId;
    const endpoint = new URL(feed.dataset.articlesEndpoint, window.location.href);
    endpoint.searchParams.set('per_page', '1');
    let checking = false;

    const checkForNewStories = async () => {
        if (checking || document.hidden) {
            return;
        }

        checking = true;

        try {
            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });

            if (!response.ok) {
                throw new Error(`Story check failed with HTTP ${response.status}`);
            }

            const result = await response.json();
            const newestStory = result.data?.[0];
            const newestStoryId = newestStory ? String(newestStory.id) : '';

            if (newestStoryId !== latestArticleId) {
                window.location.reload();
                return;
            }

            status.textContent = 'Auto-updates every 30 seconds · checked just now';
            status.classList.remove('is-error');
        } catch (error) {
            status.textContent = 'Auto-updates unavailable. Refresh to check for new stories.';
            status.classList.add('is-error');
            console.error('Unable to check for new published stories.', error);
        } finally {
            checking = false;
        }
    };

    window.setInterval(checkForNewStories, 30000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            checkForNewStories();
        }
    });
})();
</script>
@endpush
