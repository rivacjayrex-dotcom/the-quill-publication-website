@extends('layouts.staff')

@section('title', 'EDB '.$board->year)

@section('content')
@php
    $members = $board->members;
    $executives = $members->where('hierarchy', 'executive');
    $heads = $members->where('hierarchy', 'head');
    $staff = $members->where('hierarchy', 'staff');
    $advisers = $members->where('hierarchy', 'adviser');
    $unassignedStaff = $staff->whereNull('reports_to_member_id');
@endphp
<section class="staff-page">
    <div class="staff-page-heading">
        <div>
            <a class="staff-back-link" href="{{ route('staff.editorial-boards.index') }}">← All board years</a>
            <span class="staff-eyebrow">Editorial board archive</span>
            <h1>EDB {{ $board->year }}</h1>
            <p>{{ $board->is_current ? 'This is the current editorial board.' : 'This is a historical board archive.' }}</p>
        </div>
        <div class="staff-board-actions">
            <a class="staff-secondary-button" href="{{ route('staff.editorial-boards.edit', $board) }}">Edit year</a>
            <a class="staff-primary-button" href="{{ route('staff.editorial-boards.members.create', $board) }}">Add member <span aria-hidden="true">+</span></a>
        </div>
    </div>

    @if ($members->isEmpty())
        <section class="staff-panel">
            <div class="staff-empty-state">
                <span class="staff-empty-icon" aria-hidden="true">EDB</span>
                <div>
                    <h2>No members added</h2>
                    <p>Add names, positions, biographies, and portrait photos for this board year.</p>
                </div>
                <a class="staff-secondary-button" href="{{ route('staff.editorial-boards.members.create', $board) }}">Add first member</a>
            </div>
        </section>
    @else
        <p class="staff-board-sort-intro">Members are grouped by their role. Drag a member or use the arrow buttons to reorder within their group; the public display order saves automatically.</p>

        @if ($executives->isNotEmpty())
            <section class="staff-board-category" aria-labelledby="board-executives-heading">
                <div class="staff-board-category-heading">
                    <span class="staff-eyebrow">Leadership</span>
                    <h2 id="board-executives-heading">Executives</h2>
                </div>
                @include('staff.editorial-boards.partials.member-group', [
                    'board' => $board,
                    'members' => $executives,
                    'hierarchy' => 'executive',
                    'reportsToMemberId' => null,
                ])
            </section>
        @endif

        @if ($heads->isNotEmpty())
            <section class="staff-board-category" aria-labelledby="board-heads-heading">
                <div class="staff-board-category-heading">
                    <span class="staff-eyebrow">Department leads</span>
                    <h2 id="board-heads-heading">Heads &amp; teams</h2>
                </div>
                @include('staff.editorial-boards.partials.member-group', [
                    'board' => $board,
                    'members' => $heads,
                    'hierarchy' => 'head',
                    'reportsToMemberId' => null,
                ])

                @foreach ($heads as $head)
                    @php($teamMembers = $staff->where('reports_to_member_id', $head->id))
                    @if ($teamMembers->isNotEmpty())
                        <section class="staff-board-team-category" aria-labelledby="team-heading-{{ $head->id }}">
                            <h3 id="team-heading-{{ $head->id }}">{{ $head->position->title }} <span>· {{ $head->name }}’s team</span></h3>
                            @include('staff.editorial-boards.partials.member-group', [
                                'board' => $board,
                                'members' => $teamMembers,
                                'hierarchy' => 'staff',
                                'reportsToMemberId' => $head->id,
                            ])
                        </section>
                    @endif
                @endforeach
            </section>
        @endif

        @if ($unassignedStaff->isNotEmpty())
            <section class="staff-board-category" aria-labelledby="board-unassigned-heading">
                <div class="staff-board-category-heading">
                    <span class="staff-eyebrow">Contributors</span>
                    <h2 id="board-unassigned-heading">Editorial staff</h2>
                    <p>These members have not been assigned to a head.</p>
                </div>
                @include('staff.editorial-boards.partials.member-group', [
                    'board' => $board,
                    'members' => $unassignedStaff,
                    'hierarchy' => 'staff',
                    'reportsToMemberId' => null,
                ])
            </section>
        @endif

        @if ($advisers->isNotEmpty())
            <section class="staff-board-category" aria-labelledby="board-advisers-heading">
                <div class="staff-board-category-heading">
                    <span class="staff-eyebrow">Advisory</span>
                    <h2 id="board-advisers-heading">Moderator / Adviser</h2>
                </div>
                @include('staff.editorial-boards.partials.member-group', [
                    'board' => $board,
                    'members' => $advisers,
                    'hierarchy' => 'adviser',
                    'reportsToMemberId' => null,
                ])
            </section>
        @endif
    @endif
</section>
@endsection

@push('scripts')
<script>
(() => {
    const groups = document.querySelectorAll('[data-member-sort-group]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    groups.forEach((group) => {
        const status = group.querySelector('[data-sort-status]');
        let draggedRow = null;
        let savedOrder = Array.from(group.querySelectorAll('[data-member-row]'));

        const rows = () => Array.from(group.querySelectorAll('[data-member-row]'));

        const updateControls = () => {
            const currentRows = rows();
            currentRows.forEach((row, index) => {
                row.querySelector('[data-member-order]').textContent = String(index + 1);
                row.querySelector('[data-move-member="up"]').disabled = index === 0;
                row.querySelector('[data-move-member="down"]').disabled = index === currentRows.length - 1;
            });
        };

        const showStatus = (message, isError = false) => {
            status.hidden = false;
            status.textContent = message;
            status.classList.toggle('is-error', isError);
        };

        const restoreSavedOrder = () => {
            savedOrder.forEach((row) => group.querySelector('tbody').append(row));
            updateControls();
        };

        const saveOrder = async () => {
            const currentRows = rows();
            const memberIds = currentRows.map((row) => row.dataset.memberId);
            updateControls();

            try {
                const response = await fetch(group.dataset.reorderUrl, {
                    method: 'PUT',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        hierarchy: group.dataset.hierarchy,
                        reports_to_member_id: group.dataset.reportsTo || null,
                        member_ids: memberIds,
                    }),
                });
                const result = await response.json();

                if (!response.ok) {
                    throw new Error(result.message || 'The member order could not be saved.');
                }

                savedOrder = currentRows;
                showStatus(result.message || 'Member order saved.');
            } catch (error) {
                restoreSavedOrder();
                showStatus(error.message || 'The member order could not be saved.', true);
                console.error('Unable to save editorial board member order.', error);
            }
        };

        group.addEventListener('dragstart', (event) => {
            if (!event.target.closest('[data-drag-handle]')) {
                event.preventDefault();
                return;
            }

            draggedRow = event.target.closest('[data-member-row]');
            draggedRow.classList.add('is-dragging');
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', draggedRow.dataset.memberId);
        });

        group.addEventListener('dragover', (event) => {
            if (!draggedRow) {
                return;
            }

            const targetRow = event.target.closest('[data-member-row]');
            if (!targetRow || targetRow === draggedRow) {
                return;
            }

            event.preventDefault();
            const bounds = targetRow.getBoundingClientRect();
            const insertAfter = event.clientY > bounds.top + bounds.height / 2;
            group.querySelector('tbody').insertBefore(
                draggedRow,
                insertAfter ? targetRow.nextElementSibling : targetRow
            );
        });

        group.addEventListener('drop', (event) => {
            if (draggedRow) {
                event.preventDefault();
            }
        });

        group.addEventListener('dragend', () => {
            if (!draggedRow) {
                return;
            }

            draggedRow.classList.remove('is-dragging');
            draggedRow = null;
            saveOrder();
        });

        group.addEventListener('click', (event) => {
            const moveButton = event.target.closest('[data-move-member]');
            if (!moveButton) {
                return;
            }

            const row = moveButton.closest('[data-member-row]');
            const target = moveButton.dataset.moveMember === 'up'
                ? row.previousElementSibling
                : row.nextElementSibling;

            if (!target) {
                return;
            }

            if (moveButton.dataset.moveMember === 'up') {
                row.parentElement.insertBefore(row, target);
            } else {
                row.parentElement.insertBefore(target, row);
            }

            saveOrder();
        });

        updateControls();
    });
})();
</script>
@endpush
