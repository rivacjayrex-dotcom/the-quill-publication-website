@extends('layouts.staff')

@section('title', 'Editorial boards')

@section('content')
<section class="staff-page">
    <div class="staff-page-heading">
        <div>
            <span class="staff-eyebrow">People & archives</span>
            <h1>Editorial boards</h1>
            <p>Manage current and past EDB years and the people listed in each archive.</p>
        </div>
        <a class="staff-primary-button" href="{{ route('staff.editorial-boards.create') }}">Create board year <span aria-hidden="true">+</span></a>
    </div>

    <section class="staff-panel" aria-label="Editorial board archive">
        @if ($boards->isNotEmpty())
            <div class="staff-table-scroll">
                <table class="staff-table">
                    <thead>
                        <tr><th>Board year</th><th>Status</th><th>Members</th><th><span class="sr-only">Actions</span></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($boards as $board)
                            <tr>
                                <td><a class="staff-story-title" href="{{ route('staff.editorial-boards.show', $board) }}">EDB {{ $board->year }}</a></td>
                                <td>
                                    @if ($board->is_current)
                                        <span class="staff-status-pill staff-status-published">Current</span>
                                    @else
                                        <span class="staff-status-pill staff-status-draft">Archive</span>
                                    @endif
                                </td>
                                <td>{{ $board->members_count }}</td>
                                <td class="staff-row-action">
                                    <a class="staff-text-link" href="{{ route('staff.editorial-boards.show', $board) }}">Manage board <span aria-hidden="true">→</span></a>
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
                    <h2>No board years yet</h2>
                    <p>Create a year to start adding editorial board members and photos.</p>
                </div>
                <a class="staff-secondary-button" href="{{ route('staff.editorial-boards.create') }}">Create first board</a>
            </div>
        @endif
    </section>
</section>
@endsection
