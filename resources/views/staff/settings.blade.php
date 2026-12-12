@extends('layouts.staff')

@section('title', 'Account settings')

@section('content')
<section class="staff-page">
    <div class="staff-page-heading">
        <div>
            <span class="staff-eyebrow">Your account</span>
            <h1>Settings</h1>
            <p>Manage your newsroom profile and sign-in security.</p>
        </div>
    </div>

    <form class="staff-settings-form" action="{{ route('staff.settings.update') }}" method="post">
        @csrf
        @method('put')
        <section class="staff-settings-card">
            <div class="staff-settings-card-heading">
                <span class="staff-settings-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/></svg>
                </span>
                <div><h2>Profile</h2><p>These details identify you in the newsroom.</p></div>
            </div>
            <label for="settings-name">Display name</label>
            <input id="settings-name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">
            @error('name')<span class="field-error">{{ $message }}</span>@enderror
            <label for="settings-email">Email address</label>
            <input id="settings-email" value="{{ $user->email }}" readonly>
            <span class="staff-field-hint">Contact an administrator if your account email needs to change.</span>
            <div class="staff-settings-meta">
                <span>Editorial role</span>
                <strong>{{ \Illuminate\Support\Str::headline($user->role) }}</strong>
            </div>
        </section>

        <section class="staff-settings-card">
            <div class="staff-settings-card-heading">
                <span class="staff-settings-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3"/></svg>
                </span>
                <div><h2>Password</h2><p>Leave these fields blank if you don’t want to change your password.</p></div>
            </div>
            <label for="current-password">Current password</label>
            <input id="current-password" name="current_password" type="password" autocomplete="current-password">
            @error('current_password')<span class="field-error">{{ $message }}</span>@enderror
            <label for="new-password">New password</label>
            <input id="new-password" name="new_password" type="password" autocomplete="new-password">
            @error('new_password')<span class="field-error">{{ $message }}</span>@enderror
            <label for="new-password-confirmation">Confirm new password</label>
            <input id="new-password-confirmation" name="new_password_confirmation" type="password" autocomplete="new-password">
        </section>

        <div class="staff-settings-actions">
            <span>Password changes require your current password and at least 12 characters.</span>
            <button class="staff-primary-button" type="submit">Save settings</button>
        </div>
    </form>
</section>
@endsection
