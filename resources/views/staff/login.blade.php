@extends('layouts.publication')

@section('title', 'Newsroom login')

@section('content')
<section class="login-panel">
    <div class="login-card">
        <h1><b>Welcome!</b></h1>
        <form action="{{ route('login.store') }}" method="post" class="staff-form">
            @csrf
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username">
            @error('email')<span class="field-error">{{ $message }}</span>@enderror
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
            <label class="checkbox-label"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button type="submit" class="button-primary">Sign in <span>↗</span></button>
        </form>
    </div>
</section>
@endsection
