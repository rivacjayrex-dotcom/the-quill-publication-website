@extends('layouts.staff')

@section('title', 'EDB '.$board->year)

@section('content')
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

    <section class="staff-panel" aria-label="Editorial board members">
        @if ($board->members->isNotEmpty())
            <div class="staff-table-scroll">
                <table class="staff-table">
                    <thead>
                        <tr><th>Member</th><th>Position</th><th>Hierarchy</th><th>Reports to</th><th>Display order</th><th><span class="sr-only">Actions</span></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($board->members as $member)
                            <tr>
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
                                <td>{{ \Illuminate\Support\Str::headline($member->hierarchy) }}</td>
                                <td>{{ $member->reportsTo?->name ?? '—' }}</td>
                                <td>{{ $member->display_order }}</td>
                                <td class="staff-row-action">
                                    <a class="staff-text-link" href="{{ route('staff.editorial-boards.members.edit', [$board, $member]) }}">Edit <span aria-hidden="true">→</span></a>
                                    <form class="staff-inline-delete" action="{{ route('staff.editorial-boards.members.destroy', [$board, $member]) }}" method="post" onsubmit="return confirm('Remove this member from EDB {{ $board->year }}?')">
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
        @else
            <div class="staff-empty-state">
                <span class="staff-empty-icon" aria-hidden="true">EDB</span>
                <div>
                    <h2>No members added</h2>
                    <p>Add names, positions, biographies, and portrait photos for this board year.</p>
                </div>
                <a class="staff-secondary-button" href="{{ route('staff.editorial-boards.members.create', $board) }}">Add first member</a>
            </div>
        @endif
    </section>
</section>
@endsection
