@extends('layouts.staff')

@section('title', $board->exists ? 'Edit board year' : 'Create board year')

@section('content')
<section class="staff-page">
    <div class="staff-page-heading">
        <div>
            <a class="staff-back-link" href="{{ $board->exists ? route('staff.editorial-boards.show', $board) : route('staff.editorial-boards.index') }}">← Back to board years</a>
            <span class="staff-eyebrow">Editorial board archive</span>
            <h1>{{ $board->exists ? 'Edit board year' : 'Create a board year' }}</h1>
            <p>Each year has its own member list and public archive page.</p>
        </div>
    </div>

    <form class="staff-settings-form staff-board-form" action="{{ $board->exists ? route('staff.editorial-boards.update', $board) : route('staff.editorial-boards.store') }}" method="post">
        @csrf
        @if ($board->exists) @method('put') @endif
        <section class="staff-settings-card">
            <label for="board-year">Year</label>
            <input id="board-year" name="year" type="number" min="1900" max="2100" value="{{ old('year', $board->year) }}" required>
            @error('year')<span class="field-error">{{ $message }}</span>@enderror
            <label class="staff-board-checkbox" for="board-current">
                <input id="board-current" type="checkbox" name="is_current" value="1" @checked(old('is_current', $board->is_current))>
                Set as the current board
            </label>
            @error('is_current')<span class="field-error">{{ $message }}</span>@enderror
            <span class="staff-field-hint">Only one year can be marked current. Selecting this will archive the previous current board.</span>
        </section>
        <div class="staff-settings-actions">
            <span>Member entries are managed after you save this year.</span>
            <button class="staff-primary-button" type="submit">{{ $board->exists ? 'Save changes' : 'Create board year' }}</button>
        </div>
    </form>
</section>
@endsection
