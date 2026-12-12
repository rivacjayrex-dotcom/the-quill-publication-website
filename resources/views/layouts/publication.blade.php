<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('meta_description', 'The Quill is the student publication of Holy Trinity College of General Santos City.')">
    <title>@yield('title', 'The Quill') · The Quill</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/site.css') }}?v={{ filemtime(base_path('assets/site.css')) }}">
</head>
<body>
    <header class="masthead wrap">
        <a class="wordmark" href="{{ route('home') }}" aria-label="The Quill home">
            <img class="wordmark-logo" src="{{ asset('assets/logo.png') }}" alt="">
            <span><strong><b>The Quill Publication</b></strong><small>The Official Student Publication of <br>Holy Trinity College of General Santos City</small></span>
        </a>
        <div class="masthead-note">Your Blood is Our Ink</div>
    </header>
    <nav class="site-nav" aria-label="Main navigation">
        <div class="wrap nav-inner">
            <div class="nav-links">
                <a href="{{ route('home') }}">Home</a>
                @foreach ($navSections as $navSection)
                    <a href="{{ route('sections.show', $navSection) }}">{{ $navSection->name }}</a>
                @endforeach
                <a href="{{ route('editorial-board.index') }}">Editorial Board</a>
            </div>
            <form action="{{ route('search') }}" method="get" class="nav-search">
                <label class="sr-only" for="nav-search">Search stories</label>
                <input id="nav-search" name="q" value="{{ request('q') }}" placeholder="Search stories">
                <button aria-label="Search">⌕</button>
            </form>
            <a class="staff-link" href="{{ auth()->check() ? route('staff.dashboard') : route('login') }}"
                aria-label="{{ auth()->check() ? 'Newsroom' : 'Staff login' }}"
                title="{{ auth()->check() ? 'Newsroom' : 'Staff login' }}"
                @guest data-login-modal-trigger @endguest>
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">
                    <circle cx="12" cy="8" r="4"></circle>
                    <path d="M4.5 21a7.5 7.5 0 0 1 15 0z"></path>
                </svg>
            </a>
        </div>
    </nav>
    @guest
        @unless (request()->routeIs('login'))
            <dialog class="login-dialog" id="staff-login-dialog" aria-labelledby="staff-login-title"
                @if ($errors->has('email') || $errors->has('password')) data-open-on-load @endif>
                <div class="login-dialog-card">
                    <button class="login-dialog-close" type="button" aria-label="Close sign-in dialog" data-login-modal-close>&times;</button>
                    <h2 id="staff-login-title">Staff sign in</h2>
                    <p class="login-dialog-intro">Sign in to continue to the newsroom.</p>
                    @include('staff.partials.login-form', ['idPrefix' => 'modal-'])
                </div>
            </dialog>
        @endunless
    @endguest
    <main>
        @if (session('status'))
            <div class="wrap flash">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>
    <footer class="site-footer">
        <div class="wrap footer-inner">
            <div>
                <a class="footer-brand" href="{{ route('home') }}">The Quill</a>
                <p>thequillpublication@htcgsc.edu.ph<br>
                The Quill Publication</p>
            </div>
            <div class="footer-right">
                <span>Stories from our campus, told by our students.</span>
                <span>© {{ now()->year }} The Quill | Holy Trinity College of General Santos City</span>
            </div>
        </div>
    </footer>
    @guest
        @unless (request()->routeIs('login'))
            <script>
                (() => {
                    const dialog = document.getElementById('staff-login-dialog');
                    const trigger = document.querySelector('[data-login-modal-trigger]');

                    if (!dialog || typeof dialog.showModal !== 'function') {
                        return;
                    }

                    trigger?.addEventListener('click', (event) => {
                        event.preventDefault();
                        dialog.showModal();
                        dialog.querySelector('input[name="email"]')?.focus();
                    });

                    dialog.querySelector('[data-login-modal-close]')?.addEventListener('click', () => dialog.close());
                    dialog.addEventListener('click', (event) => {
                        if (event.target === dialog) {
                            dialog.close();
                        }
                    });

                    if (dialog.hasAttribute('data-open-on-load')) {
                        dialog.showModal();
                        dialog.querySelector('.field-error')?.previousElementSibling?.focus();
                    }
                })();
            </script>
        @endunless
    @endguest
    @stack('scripts')
</body>
</html>
