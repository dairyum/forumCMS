<!doctype html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" data-theme="light" data-theme-id="{{ setting('site.theme', 'modern-light') }}" data-default-mode="{{ theme_default_mode() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title . ' · ' . __('admin.title') : __('admin.title') }}</title>
    <meta name="robots" content="noindex,nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('assets/images/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('themes/' . setting('site.theme', 'modern-light') . '/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/community.css') }}">
    <script nonce="@nonce">
        (function () {
            try {
                var mode = localStorage.getItem('nexus-mode') || 'auto';
                var systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                var html = document.documentElement;
                var themeDefault = html.dataset.defaultMode || 'light';
                var dark = mode === 'dark' || (mode === 'auto' && (systemDark || themeDefault === 'dark'));
                html.dataset.theme = dark ? 'dark' : 'light';
            } catch (e) {}
        })();
    </script>
</head>
<body data-login-url="{{ route('login') }}">
    <a class="skip-link" href="#admin-content">{{ __('common.skip_to_content') }}</a>

    <div class="admin-layout">
        <aside class="admin-sidebar" aria-label="{{ __('admin.title') }}">
            <div class="admin-brand">
                <a class="brand" href="{{ route('admin.dashboard') }}">
                    <span>{{ $siteName }}</span>
                </a>
                <div class="small muted mt-1">{{ __('admin.title') }}</div>
            </div>

            <nav>
                <div class="admin-nav-group">
                    <div class="admin-nav-label">{{ __('admin.dashboard') }}</div>
                    <a class="admin-nav-link {{ ($activePage ?? '') === 'admin.dashboard' ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">{!! icon('chart', 'icon', 17) !!} {{ __('admin.dashboard') }}</a>
                </div>

                <div class="admin-nav-group">
                    <div class="admin-nav-label">{{ __('admin.content') }}</div>
                    <a class="admin-nav-link {{ ($activePage ?? '') === 'admin.forums' ? 'active' : '' }}" href="{{ route('admin.forums') }}">{!! icon('layers', 'icon', 17) !!} {{ __('admin.forums') }}</a>
                    <a class="admin-nav-link {{ ($activePage ?? '') === 'admin.pages' ? 'active' : '' }}" href="{{ route('admin.pages') }}">{!! icon('edit', 'icon', 17) !!} {{ __('admin.pages') }}</a>
                    <a class="admin-nav-link {{ ($activePage ?? '') === 'admin.reports' ? 'active' : '' }}" href="{{ route('admin.reports') }}">{!! icon('flag', 'icon', 17) !!} {{ __('admin.reports') }}
                        @if(pending_reports_count() > 0)<span class="badge badge-danger">{{ pending_reports_count() }}</span>@endif
                    </a>
                    @if(can('moderation.access'))
                        <a class="admin-nav-link" href="{{ route('moderation.index') }}">{!! icon('shield', 'icon', 17) !!} {{ __('nav.moderation') }}</a>
                    @endif
                </div>

                <div class="admin-nav-group">
                    <div class="admin-nav-label">{{ __('admin.members') }}</div>
                    <a class="admin-nav-link {{ ($activePage ?? '') === 'admin.users' ? 'active' : '' }}" href="{{ route('admin.users') }}">{!! icon('users', 'icon', 17) !!} {{ __('admin.users') }}</a>
                </div>

                <div class="admin-nav-group">
                    <div class="admin-nav-label">{{ __('admin.themes') }}</div>
                    <a class="admin-nav-link {{ ($activePage ?? '') === 'admin.themes' ? 'active' : '' }}" href="{{ route('admin.themes') }}">{!! icon('palette', 'icon', 17) !!} {{ __('admin.themes') }}</a>
                    <a class="admin-nav-link {{ ($activePage ?? '') === 'admin.languages' ? 'active' : '' }}" href="{{ route('admin.languages') }}">{!! icon('globe', 'icon', 17) !!} {{ __('admin.languages') }}</a>
                    <a class="admin-nav-link {{ ($activePage ?? '') === 'admin.plugins' ? 'active' : '' }}" href="{{ route('admin.plugins') }}">{!! icon('puzzle', 'icon', 17) !!} {{ __('admin.plugins') }}</a>
                </div>

                <div class="admin-nav-group">
                    <div class="admin-nav-label">{{ __('admin.maintenance') }}</div>
                    <a class="admin-nav-link {{ ($activePage ?? '') === 'admin.settings' ? 'active' : '' }}" href="{{ route('admin.settings') }}">{!! icon('settings', 'icon', 17) !!} {{ __('admin.settings') }}</a>
                    <a class="admin-nav-link {{ ($activePage ?? '') === 'admin.audit' ? 'active' : '' }}" href="{{ route('admin.audit') }}">{!! icon('shield', 'icon', 17) !!} {{ __('admin.audit') }}</a>
                    <a class="admin-nav-link {{ ($activePage ?? '') === 'admin.maintenance' ? 'active' : '' }}" href="{{ route('admin.maintenance') }}">{!! icon('wrench', 'icon', 17) !!} {{ __('admin.maintenance') }}</a>
                </div>
            </nav>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <div class="flex items-center gap-3">
                    <button class="icon-btn admin-mobile-toggle" type="button" data-admin-mobile aria-label="{{ __('common.menu') }}">{!! icon('menu') !!}</button>
                    <div>
                        <div class="small muted">{{ __('admin.title') }}</div>
                        <strong>{{ $title ?? __('admin.dashboard') }}</strong>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a class="btn btn-ghost btn-sm" href="{{ route('home') }}" target="_blank" rel="noopener">{!! icon('external', 'icon', 15) !!} {{ __('common.view') }}</a>
                    <button class="icon-btn" type="button" data-theme-toggle aria-label="{{ __('common.toggle_theme') }}">{!! icon('moon') !!}</button>
                    <div class="user-menu">
                        <button class="user-menu-trigger" type="button" data-user-menu aria-haspopup="true" aria-expanded="false" aria-label="{{ __('nav.account') }}">
                            <img class="avatar avatar-sm" src="{{ avatar_url($currentUser, 48) }}" alt="">
                        </button>
                        <div class="user-dropdown">
                            <div class="dropdown-header"><strong>{{ $currentUser['display_name'] ?: $currentUser['username'] }}</strong></div>
                            <a class="dropdown-item" href="{{ route('profile.show', ['username' => $currentUser['username']]) }}">{!! icon('user', 'icon', 16) !!} {{ __('nav.my_profile') }}</a>
                            <a class="dropdown-item" href="{{ route('settings.index') }}">{!! icon('settings', 'icon', 16) !!} {{ __('nav.settings') }}</a>
                            <div class="dropdown-divider"></div>
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item danger" type="submit">{!! icon('logout', 'icon', 16) !!} {{ __('nav.logout') }}</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="admin-content" id="admin-content">
                @if(!empty($validationErrors))
                    <div class="alert alert-error" role="alert">
                        @foreach($validationErrors as $messages)
                            @foreach($messages as $message)<div>{{ $message }}</div>@endforeach
                        @endforeach
                    </div>
                @endif
                @if($flashSuccess)<div class="alert alert-success">{{ $flashSuccess }}</div>@endif
                @if($flashError)<div class="alert alert-error">{{ $flashError }}</div>@endif
                @if($flashStatus)<div class="alert alert-info">{{ $flashStatus }}</div>@endif

                @yield('content')
            </main>
        </div>
    </div>

    <div class="toast-stack" aria-live="polite">
        @if($flashSuccess)<div class="toast success"><span>{{ $flashSuccess }}</span><button type="button" aria-label="{{ __('common.close') }}">{!! icon('x', 'icon', 14) !!}</button></div>@endif
        @if($flashError)<div class="toast error"><span>{{ $flashError }}</span><button type="button" aria-label="{{ __('common.close') }}">{!! icon('x', 'icon', 14) !!}</button></div>@endif
        @if($flashStatus)<div class="toast status"><span>{{ $flashStatus }}</span><button type="button" aria-label="{{ __('common.close') }}">{!! icon('x', 'icon', 14) !!}</button></div>@endif
    </div>

    <script src="{{ asset('assets/js/app.js') }}" defer></script>
    @yield('scripts')
</body>
</html>
