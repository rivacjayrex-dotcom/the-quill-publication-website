<?php

namespace App\Http\Controllers;

use App\Models\EditorialActivity;
use App\Models\EditorialBoard;
use App\Models\EditorialBoardMember;
use App\Models\EditorialBoardPosition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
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
        $validated = $request->validate([
            'members' => ['required', 'array', 'min:1'],
            'members.*.name' => ['required', 'string', 'max:255'],
            'members.*.position' => ['required', 'string', 'max:150'],
            'members.*.hierarchy' => ['required', Rule::in(array_keys(EditorialBoardPosition::HIERARCHY))],
            'members.*.reports_to_member_id' => [
                'nullable',
                'integer',
                Rule::exists('editorial_board_members', 'id')
                    ->where('editorial_board_id', $editorialBoard->id),
            ],
            'members.*.bio' => ['nullable', 'string', 'max:1600'],
            'members.*.photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $members = $validated['members'];

        foreach ($members as &$memberData) {
            $memberData['reports_to_member_id'] = $memberData['hierarchy'] === 'staff'
                ? (isset($memberData['reports_to_member_id']) ? (int) $memberData['reports_to_member_id'] : null)
                : null;

            if ($memberData['reports_to_member_id'] !== null) {
                $this->ensureHeadOfBoard($memberData['reports_to_member_id'], $editorialBoard);
            }
        }
        unset($memberData);

        $photoPaths = [];
        try {
            foreach ($members as $index => $memberData) {
                $photoPaths[$index] = $this->storePhoto($request, "members.$index.photo");
            }

            $createdMembers = DB::transaction(function () use ($members, $photoPaths, $editorialBoard): array {
                $created = [];

                foreach ($members as $index => $memberData) {
                    $this->normalizeGroupOrder(
                        $editorialBoard,
                        $memberData['hierarchy'],
                        $memberData['reports_to_member_id']
                    );
                    $memberData['display_order'] = $this->membersInGroup(
                        $editorialBoard,
                        $memberData['hierarchy'],
                        $memberData['reports_to_member_id']
                    )->count();

                    $created[] = $editorialBoard->members()->create([
                        ...$this->memberAttributes($memberData),
                        'photo_path' => $photoPaths[$index],
                    ]);
                }

                return $created;
            });
        } catch (Throwable $exception) {
            foreach ($photoPaths as $photoPath) {
                $this->removeStoredPhoto($photoPath, $exception);
            }

            throw $exception;
        }

        foreach ($createdMembers as $member) {
            $this->recordActivity($request, 'board_member_created', $editorialBoard, $member);
        }

        return redirect()->route('staff.editorial-boards.show', $editorialBoard)
            ->with('status', count($createdMembers) === 1
                ? 'The editorial board member was added.'
                : count($createdMembers).' editorial board members were added.');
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
        $oldHierarchy = $member->hierarchy;
        $oldReportsToMemberId = $member->reports_to_member_id;
        $validated['reports_to_member_id'] = $validated['hierarchy'] === 'staff'
            ? (isset($validated['reports_to_member_id']) ? (int) $validated['reports_to_member_id'] : null)
            : null;
        $groupChanged = $member->hierarchy !== $validated['hierarchy']
            || $member->reports_to_member_id !== $validated['reports_to_member_id'];

        $photoPath = $newPhotoPath
            ?? ($request->boolean('remove_photo') ? null : $oldPhotoPath);

        try {
            DB::transaction(function () use (
                $member,
                $editorialBoard,
                $validated,
                $photoPath,
                $groupChanged,
                $oldHierarchy,
                $oldReportsToMemberId
            ): void {
                if ($groupChanged) {
                    $this->normalizeGroupOrder(
                        $editorialBoard,
                        $validated['hierarchy'],
                        $validated['reports_to_member_id']
                    );
                    $validated['display_order'] = $this->membersInGroup(
                        $editorialBoard,
                        $validated['hierarchy'],
                        $validated['reports_to_member_id']
                    )->count();
                } else {
                    $validated['display_order'] = $member->display_order;
                }

                $member->update([
                    ...$this->memberAttributes($validated),
                    'photo_path' => $photoPath,
                ]);

                if ($groupChanged) {
                    $this->normalizeGroupOrder($editorialBoard, $oldHierarchy, $oldReportsToMemberId);
                }
            });
        } catch (Throwable $exception) {
            $this->removeStoredPhoto($newPhotoPath, $exception);
            throw $exception;
        }

        $member->unsetRelation('position');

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
        $member->loadMissing('position');
        $photoPath = $member->photo_path;
        $subject = $this->memberSubject($editorialBoard, $member);
        $hierarchy = $member->hierarchy;
        $reportsToMemberId = $member->reports_to_member_id;

        DB::transaction(function () use ($member, $editorialBoard, $hierarchy, $reportsToMemberId): void {
            $member->delete();
            $this->normalizeGroupOrder($editorialBoard, $hierarchy, $reportsToMemberId);

            if ($hierarchy === 'head') {
                $this->normalizeGroupOrder($editorialBoard, 'staff', null);
            }
        });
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

    public function reorder(Request $request, EditorialBoard $editorialBoard): JsonResponse
    {
        $validated = $request->validate([
            'hierarchy' => ['required', Rule::in(array_keys(EditorialBoardPosition::HIERARCHY))],
            'reports_to_member_id' => [
                'nullable',
                'integer',
                Rule::excludeIf($request->input('hierarchy') !== 'staff'),
                Rule::exists('editorial_board_members', 'id')
                    ->where('editorial_board_id', $editorialBoard->id),
            ],
            'member_ids' => ['required', 'array', 'min:1'],
            'member_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('editorial_board_members', 'id')
                    ->where('editorial_board_id', $editorialBoard->id),
            ],
        ]);
        $reportsToId = $validated['hierarchy'] === 'staff'
            ? (isset($validated['reports_to_member_id']) ? (int) $validated['reports_to_member_id'] : null)
            : null;

        if ($reportsToId !== null) {
            $this->ensureHeadOfBoard($reportsToId, $editorialBoard);
        }

        $memberIds = array_map('intval', $validated['member_ids']);

        DB::transaction(function () use ($editorialBoard, $validated, $reportsToId, $memberIds): void {
            $expectedIds = $this->membersInGroup(
                $editorialBoard,
                $validated['hierarchy'],
                $reportsToId
            )
                ->lockForUpdate()
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $sortedExpectedIds = $expectedIds;
            $sortedMemberIds = $memberIds;
            sort($sortedExpectedIds);
            sort($sortedMemberIds);

            if ($sortedMemberIds !== $sortedExpectedIds) {
                throw ValidationException::withMessages([
                    'member_ids' => 'The submitted order must contain every member in this group exactly once.',
                ]);
            }

            foreach ($memberIds as $displayOrder => $memberId) {
                EditorialBoardMember::query()
                    ->where('editorial_board_id', $editorialBoard->id)
                    ->whereKey($memberId)
                    ->update(['display_order' => $displayOrder]);
            }
        });

        return response()->json(['message' => 'Member order saved.']);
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
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['reports_to_member_id'])) {
            $this->ensureHeadOfBoard((int) $validated['reports_to_member_id'], $board);
        }

        return $validated;
    }

    private function ensureHeadOfBoard(int $memberId, EditorialBoard $board): void
    {
        $isHead = EditorialBoardMember::query()
            ->whereKey($memberId)
            ->where('editorial_board_id', $board->id)
            ->whereHas('position', fn ($query) => $query->where('hierarchy', 'head'))
            ->exists();

        if (! $isHead) {
            throw ValidationException::withMessages([
                'reports_to_member_id' => 'Choose a head from this board.',
            ]);
        }
    }

    private function membersInGroup(
        EditorialBoard $board,
        string $hierarchy,
        ?int $reportsToMemberId
    ): Builder {
        return EditorialBoardMember::query()
            ->where('editorial_board_id', $board->id)
            ->whereHas('position', fn ($query) => $query->where('hierarchy', $hierarchy))
            ->when(
                $reportsToMemberId === null,
                fn ($query) => $query->whereNull('reports_to_member_id'),
                fn ($query) => $query->where('reports_to_member_id', $reportsToMemberId)
            );
    }

    private function normalizeGroupOrder(
        EditorialBoard $board,
        string $hierarchy,
        ?int $reportsToMemberId
    ): void {
        $members = $this->membersInGroup($board, $hierarchy, $reportsToMemberId)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        foreach ($members as $displayOrder => $member) {
            if ($member->display_order !== $displayOrder) {
                $member->update(['display_order' => $displayOrder]);
            }
        }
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

    private function storePhoto(Request $request, string $field = 'photo'): ?string
    {
        if (! $request->hasFile($field)) {
            return null;
        }

        $path = $request->file($field)->store('editorial-board', 'public');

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
