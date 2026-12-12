@extends('layouts.staff')

@section('title', $member->exists ? 'Edit board member' : 'Add board member')

@section('content')
<section class="staff-page">
    <div class="staff-page-heading">
        <div>
            <a class="staff-back-link" href="{{ route('staff.editorial-boards.show', $board) }}">← Back to EDB {{ $board->year }}</a>
            <span class="staff-eyebrow">EDB {{ $board->year }}</span>
            <h1>{{ $member->exists ? 'Edit board member' : 'Add a board member' }}</h1>
            <p>{{ $member->exists ? 'Use the member’s preferred name and a clear, current portrait if available.' : 'Add several members together. Use the + button on a card to add another person.' }}</p>
        </div>
    </div>

    @if ($member->exists)
        <form class="staff-settings-form staff-board-form" action="{{ route('staff.editorial-boards.members.update', [$board, $member]) }}" method="post" enctype="multipart/form-data">
            @csrf
            @method('put')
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
                <button class="staff-primary-button" type="submit">Save member</button>
            </div>
        </form>
    @else
        @php($batchMembers = old('members', [[]]) ?: [[]])
        <form class="staff-settings-form staff-board-form" action="{{ route('staff.editorial-boards.members.store', $board) }}" method="post" enctype="multipart/form-data" data-batch-member-form>
            @csrf
            @error('members')<span class="field-error staff-board-batch-error">{{ $message }}</span>@enderror
            <div class="staff-board-member-list" data-member-list>
                @foreach ($batchMembers as $index => $values)
                    @include('staff.editorial-boards.members.partials.batch-fields', [
                        'index' => $index,
                        'values' => is_array($values) ? $values : [],
                    ])
                @endforeach
            </div>
            <template id="batch-member-template">
                @include('staff.editorial-boards.members.partials.batch-fields', [
                    'index' => '__INDEX__',
                    'values' => [],
                ])
            </template>
            <div class="staff-settings-actions">
                <span>Add as many members as needed, then save them together.</span>
                <button class="staff-primary-button" type="submit">Add all members</button>
            </div>
        </form>
    @endif
</section>
@endsection

@push('scripts')
<script>
(() => {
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

    const batchForm = document.querySelector('[data-batch-member-form]');

    if (batchForm) {
        const memberList = batchForm.querySelector('[data-member-list]');
        const memberTemplate = document.getElementById('batch-member-template');

        const memberCards = () => Array.from(memberList.querySelectorAll('[data-board-member-card]'));

        const updateMemberCard = (card, index) => {
            const number = index + 1;
            card.querySelector('[data-member-number]').textContent = `Member ${number}`;
            card.querySelector('[data-member-number-display]').textContent = String(number);

            card.querySelectorAll('[data-member-field]').forEach((field) => {
                const key = field.dataset.memberKey;
                field.name = `members[${index}][${key}]`;
                field.id = `member-${index}-${key}`;
            });
            card.querySelectorAll('label[for]').forEach((label) => {
                label.htmlFor = label.htmlFor.replace(/member-[^-]+-/, `member-${index}-`);
            });

            const hierarchy = card.querySelector('[data-member-hierarchy]');
            const guidance = positionGuidance[hierarchy.value] || positionGuidance.staff;
            const position = card.querySelector('[data-member-position]');
            const reportsTo = card.querySelector('[data-member-reports-to]');
            position.placeholder = guidance.placeholder;
            card.querySelector('[data-member-position-hint]').textContent = guidance.hint;
            reportsTo.hidden = hierarchy.value !== 'staff';

            if (hierarchy.value !== 'staff') {
                card.querySelector('[data-member-head]').value = '';
            }

            card.querySelector('[data-remove-member]').hidden = memberCards().length === 1;
        };

        const updateAllMemberCards = () => {
            memberCards().forEach(updateMemberCard);
        };

        batchForm.addEventListener('change', (event) => {
            if (event.target.matches('[data-member-hierarchy]')) {
                updateAllMemberCards();
            }
        });

        batchForm.addEventListener('click', (event) => {
            const addButton = event.target.closest('[data-add-member]');
            if (addButton) {
                const index = memberCards().length;
                const template = document.createElement('template');
                template.innerHTML = memberTemplate.innerHTML.replace(/__INDEX__/g, String(index));
                const newCard = template.content.querySelector('[data-board-member-card]');
                memberList.append(newCard);
                updateAllMemberCards();
                newCard.querySelector('[data-member-key="name"]').focus();
                return;
            }

            const removeButton = event.target.closest('[data-remove-member]');
            if (removeButton && memberCards().length > 1) {
                removeButton.closest('[data-board-member-card]').remove();
                updateAllMemberCards();
            }
        });

        updateAllMemberCards();
        return;
    }

    const hierarchy = document.getElementById('member-hierarchy');
    const position = document.getElementById('member-position');
    const positionHint = document.getElementById('member-position-hint');
    const reportsTo = document.getElementById('staff-board-reports-to');
    const headSelect = document.getElementById('member-reports-to');

    if (!hierarchy || !position || !positionHint || !reportsTo || !headSelect) {
        return;
    }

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
