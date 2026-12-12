<form action="{{ route('login.store') }}" method="post" class="staff-form">
    @csrf
    <label for="{{ $idPrefix }}email">Email address</label>
    <input id="{{ $idPrefix }}email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username">
    @error('email')<span class="field-error">{{ $message }}</span>@enderror
    <label for="{{ $idPrefix }}password">Password</label>
    <input id="{{ $idPrefix }}password" name="password" type="password" required autocomplete="current-password">
    @error('password')<span class="field-error">{{ $message }}</span>@enderror
    <label class="checkbox-label"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me signed in</label>
    <button type="submit" class="button-primary">Sign in <span>↗</span></button>
</form>
