<?php

namespace App\Http\Controllers;

use App\Models\EditorialActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('staff.settings', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'required_with:current_password', 'confirmed', Password::min(12)],
        ]);

        $user = $request->user();
        $user->name = $validated['name'];

        if (! empty($validated['new_password'])) {
            $user->password = $validated['new_password'];
        }

        $user->save();
        EditorialActivity::create([
            'actor_id' => $user->id,
            'action' => empty($validated['new_password']) ? 'profile_updated' : 'password_changed',
        ]);

        return redirect()->route('staff.settings.edit')->with('status', 'Your account settings have been updated.');
    }
}
