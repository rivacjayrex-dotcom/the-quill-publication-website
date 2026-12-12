<?php

namespace App\Http\Controllers;

use App\Models\EditorialActivity;
use App\Models\EditorialBoard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffEditorialBoardController extends Controller
{
    public function index(): View
    {
        $boards = EditorialBoard::query()
            ->withCount('members')
            ->orderByDesc('year')
            ->get();

        return view('staff.editorial-boards.index', compact('boards'));
    }

    public function create(): View
    {
        return view('staff.editorial-boards.form', [
            'board' => new EditorialBoard(['year' => now()->year]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'between:1900,2100', Rule::unique('editorial_boards', 'year')],
            'is_current' => ['nullable', 'boolean'],
        ]);
        $isCurrent = $request->boolean('is_current');

        $board = DB::transaction(function () use ($validated, $isCurrent): EditorialBoard {
            if ($isCurrent) {
                EditorialBoard::query()->where('is_current', true)->update(['is_current' => false]);
            }

            return EditorialBoard::create([
                'year' => $validated['year'],
                'is_current' => $isCurrent,
            ]);
        });

        EditorialActivity::create([
            'actor_id' => $request->user()->id,
            'action' => 'board_created',
            'subject' => 'EDB '.$board->year,
        ]);

        return redirect()->route('staff.editorial-boards.show', $board)
            ->with('status', 'The editorial board was created.');
    }

    public function show(EditorialBoard $editorialBoard): View
    {
        $editorialBoard->load(['members.position', 'members.reportsTo']);

        return view('staff.editorial-boards.show', ['board' => $editorialBoard]);
    }

    public function edit(EditorialBoard $editorialBoard): View
    {
        return view('staff.editorial-boards.form', ['board' => $editorialBoard]);
    }

    public function update(Request $request, EditorialBoard $editorialBoard): RedirectResponse
    {
        $validated = $request->validate([
            'year' => [
                'required',
                'integer',
                'between:1900,2100',
                Rule::unique('editorial_boards', 'year')->ignore($editorialBoard->id),
            ],
            'is_current' => ['nullable', 'boolean'],
        ]);
        $isCurrent = $request->boolean('is_current');

        DB::transaction(function () use ($validated, $editorialBoard, $isCurrent): void {
            if ($isCurrent) {
                EditorialBoard::query()
                    ->where('is_current', true)
                    ->where('id', '!=', $editorialBoard->id)
                    ->update(['is_current' => false]);
            }

            $editorialBoard->update([
                'year' => $validated['year'],
                'is_current' => $isCurrent,
            ]);
        });

        EditorialActivity::create([
            'actor_id' => $request->user()->id,
            'action' => 'board_updated',
            'subject' => 'EDB '.$editorialBoard->year,
        ]);

        return redirect()->route('staff.editorial-boards.show', $editorialBoard)
            ->with('status', 'The editorial board was updated.');
    }
}
