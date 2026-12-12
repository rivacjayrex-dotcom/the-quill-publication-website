@extends('layouts.publication')

@section('title', 'Editorial Board & Staff')
@section('meta_description', 'Meet The Quill editorial board & staff. Explore the publication’s board archives.')

@section('content')
<section class="board-intro wrap">
    <span class="eyebrow">The people behind the stories</span>
    <h1>Editorial Board & Staff</h1>
    <p>Meet the student journalists and staff who shape each edition of The Quill.</p>

    @if ($boards->isNotEmpty())
        <form class="board-year-picker" action="{{ route('editorial-board.index') }}" method="get">
            <label for="board-year">Explore an archive</label>
            <select id="board-year" name="year">
                @foreach ($boards as $archive)
                    <option value="{{ $archive->year }}" @selected($board?->id === $archive->id)>
                        EDB {{ $archive->year }}{{ $archive->is_current ? ' · Current' : '' }}
                    </option>
                @endforeach
            </select>
            <button type="submit">View board</button>
        </form>
    @endif
</section>

@if ($board)
    @php
        $executives = $board->members->where('hierarchy', 'executive');
        $heads = $board->members->where('hierarchy', 'head');
        $staff = $board->members->where('hierarchy', 'staff');
        $advisers = $board->members->where('hierarchy', 'adviser');
        $unassignedStaff = $staff->whereNull('reports_to_member_id');
    @endphp
    <section class="board-archive-section">
        <div class="wrap">
            <div class="board-archive-heading">
                <div>
                    <span class="eyebrow">The Quill · {{ $board->year }}</span>
                    <h2>EDB {{ $board->year }}</h2>
                </div>
                @if ($board->is_current)
                    <span class="board-current-badge">Current board</span>
                @endif
            </div>
            @if ($board->members->isNotEmpty())
                @if ($executives->isNotEmpty())
                    <section class="board-hierarchy-section" aria-labelledby="board-executives">
                        <h3 id="board-executives" class="board-hierarchy-title">Executives</h3>
                        <div class="board-member-grid">
                            @foreach ($executives as $member)
                                @include('publication.partials.board-member-card', ['member' => $member])
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($heads->isNotEmpty())
                    <section class="board-hierarchy-section" aria-labelledby="board-heads">
                        <h3 id="board-heads" class="board-hierarchy-title">Heads &amp; their teams</h3>
                        @foreach ($heads as $head)
                            <section class="board-team-group" aria-label="{{ $head->position->title }} team">
                                <div class="board-member-grid">
                                    @include('publication.partials.board-member-card', ['member' => $head])
                                </div>
                                @if ($head->teamMembers->isNotEmpty())
                                    <div class="board-team-members">
                                        <h4>{{ $head->position->title }} team</h4>
                                        <div class="board-member-grid">
                                            @foreach ($head->teamMembers as $member)
                                                @include('publication.partials.board-member-card', ['member' => $member])
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </section>
                        @endforeach
                    </section>
                @endif

                @if ($unassignedStaff->isNotEmpty())
                    <section class="board-hierarchy-section" aria-labelledby="board-editorial-staff">
                        <h3 id="board-editorial-staff" class="board-hierarchy-title">Editorial staff</h3>
                        <p class="board-hierarchy-note">These members have not been assigned to a head.</p>
                        <div class="board-member-grid">
                            @foreach ($unassignedStaff as $member)
                                @include('publication.partials.board-member-card', ['member' => $member])
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($advisers->isNotEmpty())
                    <section class="board-hierarchy-section" aria-labelledby="board-advisers">
                        <h3 id="board-advisers" class="board-hierarchy-title">Moderator / Adviser</h3>
                        <div class="board-member-grid">
                            @foreach ($advisers as $member)
                                @include('publication.partials.board-member-card', ['member' => $member])
                            @endforeach
                        </div>
                    </section>
                @endif
            @else
                <div class="board-empty-state">
                    <h3>Board members coming soon</h3>
                    <p>The team for this year has not been added yet.</p>
                </div>
            @endif
        </div>
    </section>
@else
    <section class="board-archive-section">
        <div class="wrap">
            <div class="board-empty-state">
                <h2>Editorial board archives are coming soon</h2>
                <p>Check back to meet the people behind The Quill.</p>
            </div>
        </div>
    </section>
@endif
@endsection
