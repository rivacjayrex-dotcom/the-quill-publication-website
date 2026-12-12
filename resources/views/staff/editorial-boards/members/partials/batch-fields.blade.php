<fieldset class="staff-settings-card staff-board-member-card" data-board-member-card>
    <legend class="sr-only" data-member-number>Member {{ is_numeric($index) ? (int) $index + 1 : $index }}</legend>
    <div class="staff-board-member-card-heading">
        <strong>Member <span data-member-number-display>{{ is_numeric($index) ? (int) $index + 1 : $index }}</span></strong>
        <div>
            <button class="staff-board-member-control" type="button" data-add-member aria-label="Add another member" title="Add another member">+</button>
            <button class="staff-board-member-control" type="button" data-remove-member aria-label="Remove this member" title="Remove member">−</button>
        </div>
    </div>

    <label for="member-{{ $index }}-name">Name</label>
    <input id="member-{{ $index }}-name" data-member-field data-member-key="name" name="members[{{ $index }}][name]" value="{{ $values['name'] ?? '' }}" required maxlength="255" autocomplete="name">
    @error('members.'.$index.'.name')<span class="field-error">{{ $message }}</span>@enderror

    <label for="member-{{ $index }}-position">Position / title</label>
    <input id="member-{{ $index }}-position" data-member-field data-member-key="position" data-member-position name="members[{{ $index }}][position]" value="{{ $values['position'] ?? '' }}" required maxlength="150" placeholder="Writer">
    @error('members.'.$index.'.position')<span class="field-error">{{ $message }}</span>@enderror
    <span class="staff-field-hint" data-member-position-hint>Examples: Writer, Photojournalist (PJ), Videographer, Layout Artist, Cartoonist, and other staff roles.</span>

    <label for="member-{{ $index }}-hierarchy">Hierarchy level</label>
    <select id="member-{{ $index }}-hierarchy" data-member-field data-member-key="hierarchy" data-member-hierarchy name="members[{{ $index }}][hierarchy]" required>
        @foreach (\App\Models\EditorialBoardPosition::HIERARCHY as $value => $label)
            <option value="{{ $value }}" @selected(($values['hierarchy'] ?? 'staff') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    @error('members.'.$index.'.hierarchy')<span class="field-error">{{ $message }}</span>@enderror

    <div class="staff-board-reports-to" data-member-reports-to @if (($values['hierarchy'] ?? 'staff') !== 'staff') hidden @endif>
        <label for="member-{{ $index }}-reports-to">Reports to head <span>For editorial staff</span></label>
        <select id="member-{{ $index }}-reports-to" data-member-field data-member-key="reports_to_member_id" data-member-head name="members[{{ $index }}][reports_to_member_id]">
            <option value="">Not assigned to a head</option>
            @foreach ($heads as $head)
                <option value="{{ $head->id }}" @selected((string) ($values['reports_to_member_id'] ?? '') === (string) $head->id)>
                    {{ $head->position->title }} — {{ $head->name }}
                </option>
            @endforeach
        </select>
        @error('members.'.$index.'.reports_to_member_id')<span class="field-error">{{ $message }}</span>@enderror
        <span class="staff-field-hint">Add the head before assigning their team members.</span>
    </div>

    <label for="member-{{ $index }}-bio">Biography <span>Optional</span></label>
    <textarea id="member-{{ $index }}-bio" data-member-field data-member-key="bio" name="members[{{ $index }}][bio]" rows="4" maxlength="1600">{{ $values['bio'] ?? '' }}</textarea>
    @error('members.'.$index.'.bio')<span class="field-error">{{ $message }}</span>@enderror

    <label for="member-{{ $index }}-photo">Portrait photo <span>Optional · JPG, PNG, or WebP · up to 5 MB</span></label>
    <input id="member-{{ $index }}-photo" class="staff-board-photo-input" data-member-field data-member-key="photo" name="members[{{ $index }}][photo]" type="file" accept="image/jpeg,image/png,image/webp">
    @error('members.'.$index.'.photo')<span class="field-error">{{ $message }}</span>@enderror
</fieldset>
