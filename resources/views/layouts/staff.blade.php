<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="The Quill staff newsroom">
    <title>@yield('title', 'Newsroom') · The Quill Newsroom</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/site.css') }}?v={{ filemtime(base_path('assets/site.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/staff.css') }}?v={{ filemtime(base_path('assets/staff.css')) }}">
</head>
<body class="staff-body">
    <div class="staff-workspace">
        <aside class="staff-sidebar">
            <a class="staff-brand" href="{{ route('staff.dashboard') }}">
                <img src="{{ asset('assets/logo.png') }}" alt="">
                <span><strong>The Quill</strong><small>Editorial desk</small></span>
            </a>
            <nav class="staff-navigation" aria-label="Newsroom navigation">
                <span class="staff-navigation-label">Workspace</span>
                <a @class(['staff-nav-link', 'is-active' => request()->routeIs('staff.dashboard')]) href="{{ route('staff.dashboard') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>
                    <span>Home</span>
                </a>
                <a @class(['staff-nav-link', 'is-active' => request()->routeIs('staff.posts.*', 'staff.articles.edit')]) href="{{ route('staff.posts.index') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3.75h14A1.25 1.25 0 0 1 20.25 5v14A1.25 1.25 0 0 1 19 20.25H5A1.25 1.25 0 0 1 3.75 19V5A1.25 1.25 0 0 1 5 3.75Z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
                    <span>Published posts</span>
                </a>
                <a @class(['staff-nav-link', 'is-active' => request()->routeIs('staff.articles.create')]) href="{{ route('staff.articles.create') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Write a story</span>
                </a>
                <a @class(['staff-nav-link', 'is-active' => request()->routeIs('staff.calendar')]) href="{{ route('staff.calendar') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.75" y="5.75" width="16.5" height="14.5" rx="1.5"/><path d="M8 3.75v4M16 3.75v4M4 10h16"/></svg>
                    <span>Calendar</span>
                </a>
                <a @class(['staff-nav-link', 'is-active' => request()->routeIs('staff.activity.*')]) href="{{ route('staff.activity.index') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>
                    <span>Activity</span>
                </a>
                <a @class(['staff-nav-link', 'is-active' => request()->routeIs('staff.editorial-boards.*')]) href="{{ route('staff.editorial-boards.index') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M2.5 19a5.5 5.5 0 0 1 11 0M14 15a4.5 4.5 0 0 1 7.5 3"/></svg>
                    <span>Editorial board</span>
                </a>
                <span class="staff-navigation-label staff-navigation-secondary">Account</span>
                <a @class(['staff-nav-link', 'is-active' => request()->routeIs('staff.settings.*')]) href="{{ route('staff.settings.edit') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.6.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.6-.9l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.9l-1.4-1.2 1.4-2.4 1.7.7a8 8 0 0 1 1.6-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.6.9l1.7-.7 1.4 2.4-1.4 1.2a7 7 0 0 1-.1 1.8Z"/></svg>
                    <span>Settings</span>
                </a>
            </nav>
            <div class="staff-sidebar-bottom">
                <a class="staff-view-site" href="{{ route('home') }}" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9"/><path d="M18 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h5"/></svg>
                    <span>View publication</span>
                </a>
                <div class="staff-account">
                    <span class="staff-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="staff-account-details"><strong>{{ auth()->user()->name }}</strong><small>{{ \Illuminate\Support\Str::headline(auth()->user()->role) }}</small></span>
                    <form action="{{ route('staff.logout') }}" method="post">
                        @csrf
                        <button class="staff-signout" type="submit" aria-label="Sign out" title="Sign out">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>
        <div class="staff-main">
            <header class="staff-topbar">
                <span>THE QUILL <span aria-hidden="true">/</span> NEWSROOM</span>
                <a href="{{ route('home') }}">Publication home <span aria-hidden="true">↗</span></a>
            </header>
            <main class="staff-content">
                @if (session('status'))
                    <div class="staff-notice" role="status">{{ session('status') }}</div>
                @endif
                @yield('content')
            </main>
            <footer class="staff-footer">The Quill Publication <span>·</span> Holy Trinity College of General Santos City</footer>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
