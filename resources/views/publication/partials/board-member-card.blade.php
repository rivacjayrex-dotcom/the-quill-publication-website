<article class="board-member-card">
    <div class="board-member-photo">
        @if ($member->photo_path)
            <img src="{{ asset('storage/'.$member->photo_path) }}" alt="Portrait of {{ $member->name }}" loading="lazy">
        @else
            <span aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($member->name, 0, 1)) }}</span>
        @endif
    </div>
    <div class="board-member-details">
        <span class="board-member-position">{{ $member->position->title }}</span>
        <h3>{{ $member->name }}</h3>
        @if ($member->bio)
            <p>{{ $member->bio }}</p>
        @endif
    </div>
</article>
