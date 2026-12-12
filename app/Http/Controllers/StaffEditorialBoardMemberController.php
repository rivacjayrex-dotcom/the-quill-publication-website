<?php

namespace App\Http\Controllers;

use App\Models\EditorialActivity;
use App\Models\EditorialBoard;
use App\Models\EditorialBoardMember;
use App\Models\EditorialBoardPosition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class StaffEditorialBoardMemberController extends Controller
{
    public function create(EditorialBoard $editorialBoard): View
    {
        return view('staff.editorial-boards.members.form', [
            'board' => $editorialBoard,
            'member' => new EditorialBoardMember,
            'heads' => $editorialBoard->members()
                ->whereHas('position', fn ($query) => $query->where('hierarchy', 'head'))
                ->with('position')
                ->get(),
        ]);
    }

    public function store(Request $request, EditorialBoard $editorialBoard): RedirectResponse
    {
        $validated = $this->validated($request, $editorialBoard);
        $photoPath = $this->storePhoto($request);
        try {
            $member = DB::transaction(function () use ($validated, $editorialBoard, $photoPath): EditorialBoardMember {
                return $editorialBoard->members()->create([
                    ...$this->memberAttributes($validated),
                    'photo_path' => $photoPath,
                ]);
            });
        } catch (Throwable $exception) {
            $this->removeStoredPhoto($photoPath, $exception);
            throw $exception;
        }

        $this->recordActivity($request, 'board_member_created', $editorialBoard, $member);

        return redirect()->route('staff.editorial-boards.show', $editorialBoard)
            ->with('status', 'The editorial board member was added.');
    }

    public function edit(EditorialBoard $editorialBoard, EditorialBoardMember $member): View
    {
        $this->ensureMemberBelongsToBoard($editorialBoard, $member);

        return view('staff.editorial-boards.members.form', [
            'board' => $editorialBoard,
            'member' => $member,
            'heads' => $editorialBoard->members()
                ->whereHas('position', fn ($query) => $query->where('hierarchy', 'head'))
                ->where('id', '!=', $member->id)
                ->with('position')
                ->get(),
        ]);
    }

    public function update(Request $request, EditorialBoard $editorialBoard, EditorialBoardMember $member): RedirectResponse
    {
        $this->ensureMemberBelongsToBoard($editorialBoard, $member);
        $validated = $this->validated($request, $editorialBoard);
        if ($member->teamMembers()->exists() && $validated['hierarchy'] !== 'head') {
            throw ValidationException::withMessages([
                'hierarchy' => 'Reassign this head’s team members before changing their hierarchy level.',
            ]);
        }
        $oldPhotoPath = $member->photo_path;
        $newPhotoPath = $this->storePhoto($request);
        $validated['reports_to_member_id'] = $validated['hierarchy'] === 'staff'
            ? ($validated['reports_to_member_id'] ?? null)
            : null;

        $photoPath = $newPhotoPath
            ?? ($request->boolean('remove_photo') ? null : $oldPhotoPath);

        try {
            DB::transaction(function () use ($member, $validated, $photoPath): void {
                $member->update([
                    ...$this->memberAttributes($validated),
                    'photo_path' => $photoPath,
                ]);
            });
        } catch (Throwable $exception) {
            $this->removeStoredPhoto($newPhotoPath, $exception);
            throw $exception;
        }

        if ($oldPhotoPath && $oldPhotoPath !== $photoPath) {
            $this->deletePhoto($oldPhotoPath);
        }

        $this->recordActivity($request, 'board_member_updated', $editorialBoard, $member);

        return redirect()->route('staff.editorial-boards.show', $editorialBoard)
            ->with('status', 'The editorial board member was updated.');
    }

    public function destroy(Request $request, EditorialBoard $editorialBoard, EditorialBoardMember $member): RedirectResponse
    {
        $this->ensureMemberBelongsToBoard($editorialBoard, $member);
        $photoPath = $member->photo_path;
        $subject = $this->memberSubject($editorialBoard, $member);

        DB::transaction(fn () => $member->delete());
        EditorialActivity::create([
            'actor_id' => $request->user()->id,
            'action' => 'board_member_deleted',
            'subject' => $subject,
        ]);

        if ($photoPath) {
            $this->deletePhoto($photoPath);
        }

        return redirect()->route('staff.editorial-boards.show', $editorialBoard)
            ->with('status', 'The editorial board member was removed.');
    }

    private function validated(Request $request, EditorialBoard $board): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:150'],
            'hierarchy' => ['required', Rule::in(array_keys(EditorialBoardPosition::HIERARCHY))],
            'reports_to_member_id' => [
                'nullable',
                'integer',
                Rule::excludeIf($request->input('hierarchy') !== 'staff'),
                Rule::exists('editorial_board_members', 'id')
                    ->where('editorial_board_id', $board->id),
            ],
            'bio' => ['nullable', 'string', 'max:1600'],
            'display_order' => ['required', 'integer', 'between:0,999'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['reports_to_member_id'])) {
            $reportsToIsHead = EditorialBoardMember::query()
                ->whereKey($validated['reports_to_member_id'])
                ->where('editorial_board_id', $board->id)
                ->whereHas('position', fn ($query) => $query->where('hierarchy', 'head'))
                ->exists();

            if (! $reportsToIsHead) {
                throw ValidationException::withMessages([
                    'reports_to_member_id' => 'Choose a head from this board.',
                ]);
            }
        }

        return $validated;
    }

    private function memberAttributes(array $validated): array
    {
        $position = EditorialBoardPosition::query()->firstOrCreate([
            'title' => trim($validated['position']),
            'hierarchy' => $validated['hierarchy'],
        ]);

        return [
            ...Arr::only($validated, ['name', 'reports_to_member_id', 'bio', 'display_order']),
            'position_id' => $position->id,
        ];
    }

    private function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        $path = $request->file('photo')->store('editorial-board', 'public');

        if (! is_string($path)) {
            throw new RuntimeException('The editorial board photo could not be stored.');
        }

        return $path;
    }

    private function removeStoredPhoto(?string $path, Throwable $exception): void
    {
        if ($path && ! Storage::disk('public')->delete($path)) {
            report(new RuntimeException('The uploaded board photo could not be cleaned up after the member failed to save.', 0, $exception));
        }
    }

    private function deletePhoto(string $path): void
    {
        if (! Storage::disk('public')->delete($path)) {
            report(new RuntimeException('The editorial board photo could not be removed from storage.'));
        }
    }

    private function ensureMemberBelongsToBoard(EditorialBoard $board, EditorialBoardMember $member): void
    {
        abort_unless($member->editorial_board_id === $board->id, 404);
    }

    private function recordActivity(
        Request $request,
        string $action,
        EditorialBoard $board,
        EditorialBoardMember $member
    ): void {
        EditorialActivity::create([
            'actor_id' => $request->user()->id,
            'action' => $action,
            'subject' => $this->memberSubject($board, $member),
        ]);
    }

    private function memberSubject(EditorialBoard $board, EditorialBoardMember $member): string
    {
        return $member->name.' — '.$member->position->title.' (EDB '.$board->year.')';
    }
}
