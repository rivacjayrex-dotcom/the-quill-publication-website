<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('meta_description', 'The Quill is the student publication of Holy Trinity College of General Santos City.')">
    <title>@yield('title', 'The Quill') · The Quill</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/site.css') }}">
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
                <div class="wrap utility-inner">
                    <form action="{{ route('search') }}" method="get" class="nav-search">
                        <label class="sr-only" for="nav-search">Search stories</label>
                        <input id="nav-search" name="q" value="{{ request('q') }}" placeholder="Search stories">
                        <button aria-label="Search">⌕</button>
                    </form>
                    <a class="staff-link" href="{{ auth()->check() ? route('staff.dashboard') : route('login') }}">
                        {{ auth()->check() ? 'Newsroom' : 'Staff login' }}
                    </a>
                </div>
            </div>
        </div>
    </nav>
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
    @stack('scripts')
</body>
</html>
