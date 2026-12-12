@extends('layouts.staff')

@section('title', $article->exists ? 'Edit story' : 'Write a story')

@section('content')
<section class="staff-page wrap editor-page">
    <a class="back-link" href="{{ route('staff.posts.index', ['status' => $returnStatus]) }}">← Back to {{ $returnStatus === 'review' ? 'stories in review' : ($returnStatus === 'scheduled' ? 'scheduled stories' : $returnStatus.' posts') }}</a>
    <div class="staff-heading">
        <div>
            <span class="eyebrow">The Quill / Article editor</span>
            <h1>{{ $article->exists ? 'Shape the story.' : 'Start a story.' }}</h1>
        </div>
    </div>
    <form class="editor-form" action="{{ $article->exists ? route('staff.articles.update', $article) : route('staff.articles.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        @if ($article->exists) @method('put') @endif
        <div class="editor-main">
            <label for="title">Headline</label>
            <input id="title" name="title" class="headline-input" value="{{ old('title', $article->title) }}" required maxlength="255" placeholder="Give your story a clear headline">
            @error('title')<span class="field-error">{{ $message }}</span>@enderror

            <label for="excerpt">Short summary <span>Optional · up to 500 characters</span></label>
            <textarea id="excerpt" name="excerpt" rows="3" maxlength="500" placeholder="A short introduction for readers">{{ old('excerpt', $article->excerpt) }}</textarea>
            @error('excerpt')<span class="field-error">{{ $message }}</span>@enderror

            <label for="body">Story</label>
            <textarea id="body" name="body" class="body-input" rows="18" required placeholder="Write the story here. Separate paragraphs with a blank line.">{{ old('body', $article->body) }}</textarea>
            @error('body')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <aside class="editor-side">
            <div class="editor-box">
                <h2>Story details</h2>
                <label for="section_id">Section</label>
                <select id="section_id" name="section_id" required>
                    <option value="">Choose a section</option>
                    @foreach ($sections as $section)
                        <option value="{{ $section->id }}" @selected(old('section_id', $article->section_id) == $section->id)>{{ $section->name }}</option>
                    @endforeach
                </select>
                @error('section_id')<span class="field-error">{{ $message }}</span>@enderror

                <label for="status">Status</label>
                <select id="status" name="status" required>
                    @foreach (['draft' => 'Draft', 'review' => 'In review', 'scheduled' => 'Scheduled', 'published' => 'Publish now'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $article->status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')<span class="field-error">{{ $message }}</span>@enderror

                <div class="schedule-date-field" id="schedule-date-field">
                    <label for="scheduled_at">Publish date and time</label>
                    <input
                        id="scheduled_at"
                        name="scheduled_at"
                        type="datetime-local"
                        value="{{ old('scheduled_at', $article->status === 'scheduled' ? $article->published_at?->format('Y-m-d\TH:i') : '') }}"
                    >
                    <span class="photo-upload-help">Times use {{ config('app.timezone') }}.</span>
                    @error('scheduled_at')<span class="field-error">{{ $message }}</span>@enderror
                </div>

                <label for="tags">Tags <span>Comma-separated</span></label>
                <input id="tags" name="tags" value="{{ old('tags', $tagNames) }}" placeholder="student life, campus">
                @error('tags')<span class="field-error">{{ $message }}</span>@enderror

            </div>
            <div class="editor-box photo-editor-box">
                <h2>Featured photo</h2>
                <p class="photo-upload-help">JPG, PNG, or WebP. Maximum 5 MB.</p>
                <label class="photo-upload-control" title="Upload featured photo">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none">
                        <path d="M4 7.5h3l1.5-2h7l1.5 2h3A1.5 1.5 0 0 1 21.5 9v9A1.5 1.5 0 0 1 20 19.5H4A1.5 1.5 0 0 1 2.5 18V9A1.5 1.5 0 0 1 4 7.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                        <circle cx="12" cy="13" r="3.25" stroke="currentColor" stroke-width="1.7"/>
                        <path d="M17.5 10h.01" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                    </svg>
                    <span class="sr-only">Choose a featured photo</span>
                    <input id="featured_image" class="photo-upload-input" name="featured_image" type="file" accept="image/jpeg,image/png,image/webp">
                </label>
                <span id="featured-image-filename" class="photo-upload-filename" aria-live="polite">No photo selected</span>
                @error('featured_image')<span class="field-error">{{ $message }}</span>@enderror
                @if ($article->featured_image_display_url)
                    <figure class="photo-preview">
                        <img src="{{ $article->featured_image_display_url }}" alt="Current featured photo for {{ $article->title }}">
                    </figure>
                    <label class="checkbox-label remove-photo-label">
                        <input type="checkbox" name="remove_featured_image" value="1" @checked(old('remove_featured_image'))>
                        Remove current photo
                    </label>
                @endif
            </div>
            <div class="editor-box credits-editor-box">
                <h2>Credits</h2>
                <p class="photo-upload-help">Separate multiple names with commas.</p>
                @foreach ($creditTypes as $creditType)
                    <label for="credit-{{ $creditType->slug }}">{{ $creditType->label }}</label>
                    <input
                        id="credit-{{ $creditType->slug }}"
                        name="credits[{{ $creditType->slug }}]"
                        value="{{ old('credits.'.$creditType->slug, $creditValues[$creditType->slug] ?? '') }}"
                        maxlength="255"
                        placeholder="Contributor name(s)"
                    >
                    @error('credits.'.$creditType->slug)<span class="field-error">{{ $message }}</span>@enderror
                @endforeach
            </div>
            <button class="button-primary button-full" type="submit">Save story <span>↗</span></button>
            @if ($article->exists && $article->status === 'published')
                <a class="preview-link" href="{{ route('stories.show', $article->slug) }}" target="_blank" rel="noopener">Open published story ↗</a>
            @endif
        </aside>
    </form>
    @if ($article->exists)
        <form
            action="{{ route('staff.articles.destroy', $article) }}"
            method="post"
            class="delete-form"
            data-confirm-title="Delete this story?"
            data-confirm-message="Delete “{{ $article->title }}” permanently? This cannot be undone."
            data-confirm-action="Yes, delete story"
        >
            @csrf @method('delete')
            <button type="submit" class="delete-button">Delete story</button>
        </form>
    @endif
</section>
@endsection

@push('scripts')
<script>
    const featuredImageInput = document.getElementById('featured_image');
    const featuredImageFilename = document.getElementById('featured-image-filename');
    const statusInput = document.getElementById('status');
    const scheduleDateField = document.getElementById('schedule-date-field');
    const scheduledAtInput = document.getElementById('scheduled_at');

    const updateScheduleFields = () => {
        const isScheduled = statusInput?.value === 'scheduled';
        scheduleDateField.hidden = !isScheduled;
        scheduledAtInput.required = isScheduled;
    };

    if (statusInput && scheduleDateField && scheduledAtInput) {
        updateScheduleFields();
        statusInput.addEventListener('change', updateScheduleFields);
    }

    if (featuredImageInput && featuredImageFilename) {
        featuredImageInput.addEventListener('change', () => {
            featuredImageFilename.textContent = featuredImageInput.files.length
                ? featuredImageInput.files[0].name
                : 'No photo selected';
        });
    }
</script>
@endpush
