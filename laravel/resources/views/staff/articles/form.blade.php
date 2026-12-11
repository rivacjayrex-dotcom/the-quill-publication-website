@extends('layouts.publication')

@section('title', $article->exists ? 'Edit story' : 'Write a story')

@section('content')
<section class="staff-page wrap editor-page">
    <a class="back-link" href="{{ route('staff.dashboard') }}">← Back to newsroom</a>
    <div class="staff-heading">
        <div><span class="eyebrow">The Quill / Story editor</span><h1>{{ $article->exists ? 'Shape the story.' : 'Start a story.' }}</h1></div>
    </div>
    <form class="editor-form" action="{{ $article->exists ? route('staff.articles.update', $article) : route('staff.articles.store') }}" method="post">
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
                    @php($allowedStatuses = auth()->user()->role === 'writer' ? ['draft' => 'Draft', 'review' => 'Submit for review'] : ['draft' => 'Draft', 'review' => 'In review', 'published' => 'Published'])
                    @foreach ($allowedStatuses as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $article->status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')<span class="field-error">{{ $message }}</span>@enderror

                <label for="tags">Tags <span>Comma-separated</span></label>
                <input id="tags" name="tags" value="{{ old('tags', $tagNames) }}" placeholder="student life, campus">
                @error('tags')<span class="field-error">{{ $message }}</span>@enderror

                <label for="featured_image_url">Featured image URL <span>Optional · HTTPS recommended</span></label>
                <input id="featured_image_url" name="featured_image_url" type="url" value="{{ old('featured_image_url', $article->featured_image_url) }}" placeholder="https://...">
                @error('featured_image_url')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <button class="button-primary button-full" type="submit">Save story <span>↗</span></button>
            @if ($article->exists && $article->status === 'published')
                <a class="preview-link" href="{{ route('stories.show', $article->slug) }}" target="_blank" rel="noopener">Open published story ↗</a>
            @endif
        </aside>
    </form>
    @if ($article->exists)
        <form action="{{ route('staff.articles.destroy', $article) }}" method="post" class="delete-form" onsubmit="return confirm('Delete this story permanently?')">
            @csrf @method('delete')
            <button type="submit" class="delete-button">Delete story</button>
        </form>
    @endif
</section>
@endsection
