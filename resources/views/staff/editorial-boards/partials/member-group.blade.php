<section
    class="staff-board-sort-group"
    data-member-sort-group
    data-hierarchy="{{ $hierarchy }}"
    data-reports-to="{{ $reportsToMemberId ?? '' }}"
    data-reorder-url="{{ route('staff.editorial-boards.members.reorder', $board) }}"
>
    <div class="staff-table-scroll">
        <table class="staff-table staff-sortable-table">
            <thead>
                <tr><th>Order</th><th>Member</th><th>Position</th><th><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
                @foreach ($members as $member)
                    <tr data-member-row data-member-id="{{ $member->id }}">
                        <td>
                            <div class="staff-member-order">
                                <span data-member-order>{{ $member->display_order + 1 }}</span>
                                <div class="staff-member-order-controls">
                                    <button
                                        class="staff-reorder-button staff-drag-handle"
                                        type="button"
                                        draggable="true"
                                        data-drag-handle
                                        aria-label="Drag {{ $member->name }} to reorder"
                                        title="Drag to reorder"
                                    >
                                        <svg viewBox="0 0 16 20" aria-hidden="true"><path d="M5 4h.01M11 4h.01M5 10h.01M11 10h.01M5 16h.01M11 16h.01"/></svg>
                                    </button>
                                    <button class="staff-reorder-button" type="button" data-move-member="up" aria-label="Move {{ $member->name }} up" title="Move up">↑</button>
                                    <button class="staff-reorder-button" type="button" data-move-member="down" aria-label="Move {{ $member->name }} down" title="Move down">↓</button>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="staff-board-person">
                                @if ($member->photo_path)
                                    <img src="{{ asset('storage/'.$member->photo_path) }}" alt="" loading="lazy">
                                @else
                                    <span class="staff-board-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($member->name, 0, 1)) }}</span>
                                @endif
                                <strong>{{ $member->name }}</strong>
                            </span>
                        </td>
                        <td>{{ $member->position->title }}</td>
                        <td class="staff-row-action">
                            <a class="staff-text-link" href="{{ route('staff.editorial-boards.members.edit', [$board, $member]) }}">Edit <span aria-hidden="true">→</span></a>
                            <form
                                class="staff-inline-delete"
                                action="{{ route('staff.editorial-boards.members.destroy', [$board, $member]) }}"
                                method="post"
                                data-confirm-title="Remove board member?"
                                data-confirm-message="Remove {{ $member->name }} from EDB {{ $board->year }}? This cannot be undone."
                                data-confirm-action="Yes, remove member"
                            >
                                @csrf
                                @method('delete')
                                <button class="delete-button" type="submit">Remove</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="staff-sort-status" data-sort-status role="status" aria-live="polite" hidden></p>
</section>
