@extends('layouts.staff')

@section('title', $member->exists ? 'Edit board member' : 'Add board member')

@section('content')
<section class="staff-page">
    <div class="staff-page-heading">
        <div>
            <a class="staff-back-link" href="{{ route('staff.editorial-boards.show', $board) }}">← Back to EDB {{ $board->year }}</a>
            <span class="staff-eyebrow">EDB {{ $board->year }}</span>
            <h1>{{ $member->exists ? 'Edit board member' : 'Add a board member' }}</h1>
            <p>Use the member’s preferred name and a clear, current portrait if available.</p>
        </div>
    </div>

    <form class="staff-settings-form staff-board-form" action="{{ $member->exists ? route('staff.editorial-boards.members.update', [$board, $member]) : route('staff.editorial-boards.members.store', $board) }}" method="post" enctype="multipart/form-data">
        @csrf
        @if ($member->exists) @method('put') @endif
        <section class="staff-settings-card">
            <label for="member-name">Name</label>
            <input id="member-name" name="name" value="{{ old('name', $member->name) }}" required maxlength="255" autocomplete="name">
            @error('name')<span class="field-error">{{ $message }}</span>@enderror

            <label for="member-position">Position / title</label>
            <input id="member-position" name="position" value="{{ old('position', $member->position?->title) }}" required maxlength="150" placeholder="Head Writer">
            @error('position')<span class="field-error">{{ $message }}</span>@enderror
            <span class="staff-field-hint" id="member-position-hint"></span>

            <label for="member-hierarchy">Hierarchy level</label>
            <select id="member-hierarchy" name="hierarchy" required>
                @foreach (\App\Models\EditorialBoardPosition::HIERARCHY as $value => $label)
                    <option value="{{ $value }}" @selected(old('hierarchy', $member->hierarchy ?? 'staff') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('hierarchy')<span class="field-error">{{ $message }}</span>@enderror

            <div class="staff-board-reports-to" id="staff-board-reports-to">
                <label for="member-reports-to">Reports to head <span>For editorial staff</span></label>
                <select id="member-reports-to" name="reports_to_member_id">
                    <option value="">Not assigned to a head</option>
                    @foreach ($heads as $head)
                        <option value="{{ $head->id }}" @selected((string) old('reports_to_member_id', $member->reports_to_member_id) === (string) $head->id)>
                            {{ $head->position->title }} — {{ $head->name }}
                        </option>
                    @endforeach
                </select>
                @error('reports_to_member_id')<span class="field-error">{{ $message }}</span>@enderror
                <span class="staff-field-hint">Add the head before assigning their team members.</span>
            </div>

            <label for="member-bio">Biography <span>Optional</span></label>
            <textarea id="member-bio" name="bio" rows="4" maxlength="1600">{{ old('bio', $member->bio) }}</textarea>
            @error('bio')<span class="field-error">{{ $message }}</span>@enderror

            <label for="member-order">Display order</label>
            <input id="member-order" name="display_order" type="number" min="0" max="999" value="{{ old('display_order', $member->display_order ?? 0) }}" required>
            <span class="staff-field-hint">Lower numbers appear first; ties are ordered by name.</span>
            @error('display_order')<span class="field-error">{{ $message }}</span>@enderror

            <label for="member-photo">Portrait photo <span>Optional · JPG, PNG, or WebP · up to 5 MB</span></label>
            <input id="member-photo" class="staff-board-photo-input" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
            @error('photo')<span class="field-error">{{ $message }}</span>@enderror
            @if ($member->photo_path)
                <figure class="staff-board-photo-preview">
                    <img src="{{ asset('storage/'.$member->photo_path) }}" alt="Current portrait of {{ $member->name }}">
                </figure>
                <label class="staff-board-checkbox" for="remove-member-photo">
                    <input id="remove-member-photo" type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo'))>
                    Remove current photo
                </label>
                @error('remove_photo')<span class="field-error">{{ $message }}</span>@enderror
            @endif
        </section>
        <div class="staff-settings-actions">
            <span>Names and positions appear on the public archive.</span>
            <button class="staff-primary-button" type="submit">{{ $member->exists ? 'Save member' : 'Add member' }}</button>
        </div>
    </form>
</section>
@endsection

@push('scripts')
<script>
(() => {
    const hierarchy = document.getElementById('member-hierarchy');
    const position = document.getElementById('member-position');
    const positionHint = document.getElementById('member-position-hint');
    const reportsTo = document.getElementById('staff-board-reports-to');
    const headSelect = document.getElementById('member-reports-to');

    if (!hierarchy || !position || !positionHint || !reportsTo || !headSelect) {
        return;
    }

    const positionGuidance = {
        executive: {
            placeholder: 'Editor-in-Chief',
            hint: 'Examples: Editor-in-Chief, Associate Editor-in-Chief, Managing Editor, Circulation Editor.',
        },
        head: {
            placeholder: 'Head Writer',
            hint: 'Examples: Head Writer, Head Photojournalist, Head Videographer, Head Layout Artists, Head Cartoonist.',
        },
        staff: {
            placeholder: 'Writer',
            hint: 'Examples: Writer, Photojournalist (PJ), Videographer, Layout Artist, Cartoonist, and other staff roles.',
        },
        adviser: {
            placeholder: 'Moderator/Adviser',
            hint: 'Use Moderator/Adviser for the publication’s moderator or adviser.',
        },
    };

    const updateReportsToVisibility = () => {
        const isStaff = hierarchy.value === 'staff';
        const guidance = positionGuidance[hierarchy.value];

        position.placeholder = guidance.placeholder;
        positionHint.textContent = guidance.hint;
        reportsTo.hidden = !isStaff;

        if (!isStaff) {
            headSelect.value = '';
        }
    };

    hierarchy.addEventListener('change', updateReportsToVisibility);
    updateReportsToVisibility();
})();
</script>
@endpush
