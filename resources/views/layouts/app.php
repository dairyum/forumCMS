<!doctype html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" data-theme="light" data-theme-id="{{ $themeName ?? 'modern-light' }}" data-default-mode="{{ ($themeName ?? 'modern-light') === 'modern-dark' ? 'dark' : 'light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) && $title !== '' ? $title . ' · ' . $siteName : $siteName }}</title>
    <meta name="description" content="{{ isset($metaDescription) && $metaDescription ? $metaDescription : ($siteDescription ?: $siteTagline) }}">
    <meta name="robots" content="{{ setting('seo.robots', 'index,follow') }}">
    <link rel="canonical" href="{{ canonical_url() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ isset($title) ? $title : $siteName }}">
    <meta property="og:description" content="{{ isset($metaDescription) && $metaDescription ? $metaDescription : ($siteDescription ?: $siteTagline) }}">
    <meta property="og:url" content="{{ canonical_url() }}">
    <meta name="twitter:card" content="summary">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4f46e5">
    <link rel="icon" href="{{ $siteLogo ? media_url(basename($siteLogo)) : asset('assets/images/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('themes/' . ($themeName ?? 'modern-light') . '/theme.css') }}">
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
    <script type="application/ld+json" nonce="@nonce">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $siteName, 'url' => config('app.url'), 'potentialAction' => ['@type' => 'SearchAction', 'target' => rtrim((string) config('app.url'), '/') . '/search?q={search_term_string}', 'query-input' => 'required name=search_term_string']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @yield('head')
</head>
<body data-login-url="{{ route('login') }}">
    <a class="skip-link" href="#main-content">{{ __('common.skip_to_content') }}</a>

    <header class="site-header">
        <div class="container header-inner">
            <button class="icon-btn mobile-toggle" type="button" data-mobile-toggle aria-controls="mobile-nav" aria-expanded="false" aria-label="{{ __('nav.menu') }}">
                {!! icon('menu') !!}
            </button>

            <a class="brand" href="{{ route('home') }}">
                @if($siteLogo)
                    <img class="brand-logo" src="{{ media_url(basename($siteLogo)) }}" alt="{{ $siteName }}">
                @else
                    <span>{{ $siteName }}</span>
                @endif
            </a>

            <nav class="primary-nav" aria-label="{{ __('nav.menu') }}">
                <a class="nav-link {{ ($activePage ?? '') === 'home' ? 'active' : '' }}" href="{{ route('home') }}">{!! icon('home', 'icon', 18) !!} {{ __('nav.forums') }}</a>
                <a class="nav-link {{ ($activePage ?? '') === 'members' ? 'active' : '' }}" href="{{ route('members.index') }}">{!! icon('users', 'icon', 18) !!} {{ __('nav.members') }}</a>
                <a class="nav-link {{ ($activePage ?? '') === 'search' ? 'active' : '' }}" href="{{ route('search.index') }}">{!! icon('search', 'icon', 18) !!} {{ __('nav.search') }}</a>
            </nav>

            <form class="header-search" action="{{ route('search.index') }}" method="get" role="search">
                <label class="sr-only" for="header-search-input">{{ __('nav.search') }}</label>
                {!! icon('search', 'icon', 18) !!}
                <input id="header-search-input" type="search" name="q" value="{{ request()?->query('q', '') }}" placeholder="{{ __('community.search.placeholder') }}" maxlength="120">
            </form>

            <div class="header-actions">
                <button class="icon-btn" type="button" data-theme-toggle aria-label="{{ __('common.toggle_theme') }}" title="{{ __('common.toggle_theme') }}">
                    {!! icon('sun') !!}
                </button>

                @if($currentUser)
                    <a class="icon-btn hide-sm" href="{{ route('notifications.index') }}" aria-label="{{ __('nav.notifications') }}">
                        {!! icon('bell') !!}
                        @if(notification_unread_count() > 0)
                            <span class="badge-count">{{ notification_unread_count() > 99 ? '99+' : notification_unread_count() }}</span>
                        @endif
                    </a>
                    @if(setting('features.private_messages', true))
                        <a class="icon-btn hide-sm" href="{{ route('conversations.index') }}" aria-label="{{ __('nav.messages') }}">
                            {!! icon('mail') !!}
                            @if(message_unread_count() > 0)
                                <span class="badge-count">{{ message_unread_count() > 99 ? '99+' : message_unread_count() }}</span>
                            @endif
                        </a>
                    @endif

                    <div class="user-menu">
                        <button class="user-menu-trigger" type="button" data-user-menu aria-haspopup="true" aria-expanded="false" aria-label="{{ __('nav.account') }}">
                            <img class="avatar avatar-sm" src="{{ avatar_url($currentUser, 48) }}" alt="">
                        </button>
                        <div class="user-dropdown">
                            <div class="dropdown-header">
                                <strong>{{ $currentUser['display_name'] ?: $currentUser['username'] }}</strong>
                                <div class="muted small">@{{ $currentUser['username'] }}</div>
                            </div>
                            <a class="dropdown-item" href="{{ route('profile.show', ['username' => $currentUser['username']]) }}">{!! icon('user', 'icon', 18) !!} {{ __('nav.my_profile') }}</a>
                            <a class="dropdown-item" href="{{ route('settings.index') }}">{!! icon('settings', 'icon', 18) !!} {{ __('nav.settings') }}</a>
                            @if(can('moderation.access'))
                                <a class="dropdown-item" href="{{ route('moderation.index') }}">{!! icon('shield', 'icon', 18) !!} {{ __('nav.moderation') }}</a>
                            @endif
                            @if(can('admin.access'))
                                <a class="dropdown-item" href="{{ route('admin.dashboard') }}">{!! icon('shield', 'icon', 18) !!} {{ __('nav.admin') }}</a>
                            @endif
                            <div class="dropdown-divider"></div>
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item danger" type="submit">{!! icon('logout', 'icon', 18) !!} {{ __('nav.logout') }}</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a class="btn btn-ghost btn-sm" href="{{ route('login') }}">{{ __('nav.login') }}</a>
                    @if(setting('site.registration_enabled', true))
                        <a class="btn btn-sm" href="{{ route('register') }}">{{ __('nav.register') }}</a>
                    @endif
                @endif
            </div>
        </div>

        <div class="mobile-nav" id="mobile-nav">
            <div class="container">
                <form class="header-search" action="{{ route('search.index') }}" method="get" role="search">
                    <label class="sr-only" for="mobile-search-input">{{ __('nav.search') }}</label>
                    {!! icon('search', 'icon', 18) !!}
                    <input id="mobile-search-input" type="search" name="q" placeholder="{{ __('community.search.placeholder') }}" maxlength="120">
                </form>
                <a class="nav-link" href="{{ route('home') }}">{!! icon('home', 'icon', 18) !!} {{ __('nav.forums') }}</a>
                <a class="nav-link" href="{{ route('members.index') }}">{!! icon('users', 'icon', 18) !!} {{ __('nav.members') }}</a>
                <a class="nav-link" href="{{ route('search.index') }}">{!! icon('search', 'icon', 18) !!} {{ __('nav.search') }}</a>
                @if($currentUser)
                    <a class="nav-link" href="{{ route('notifications.index') }}">{!! icon('bell', 'icon', 18) !!} {{ __('nav.notifications') }} @if(notification_unread_count() > 0)<span class="badge badge-danger">{{ notification_unread_count() }}</span>@endif</a>
                    <a class="nav-link" href="{{ route('conversations.index') }}">{!! icon('mail', 'icon', 18) !!} {{ __('nav.messages') }}</a>
                    <a class="nav-link" href="{{ route('profile.show', ['username' => $currentUser['username']]) }}">{!! icon('user', 'icon', 18) !!} {{ __('nav.my_profile') }}</a>
                    <a class="nav-link" href="{{ route('settings.index') }}">{!! icon('settings', 'icon', 18) !!} {{ __('nav.settings') }}</a>
                    @if(can('moderation.access'))
                        <a class="nav-link" href="{{ route('moderation.index') }}">{!! icon('shield', 'icon', 18) !!} {{ __('nav.moderation') }}</a>
                    @endif
                    @if(can('admin.access'))
                        <a class="nav-link" href="{{ route('admin.dashboard') }}">{!! icon('shield', 'icon', 18) !!} {{ __('nav.admin') }}</a>
                    @endif
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="nav-link" type="submit" style="width:100%;text-align:left">{!! icon('logout', 'icon', 18) !!} {{ __('nav.logout') }}</button>
                    </form>
                @else
                    <a class="nav-link" href="{{ route('login') }}">{!! icon('login', 'icon', 18) !!} {{ __('nav.login') }}</a>
                    <a class="nav-link" href="{{ route('register') }}">{!! icon('user', 'icon', 18) !!} {{ __('nav.register') }}</a>
                @endif
            </div>
        </div>
    </header>

    <main id="main-content">
        <div class="container page">
            @if(!empty($breadcrumbs))
                <nav class="breadcrumbs" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">{{ __('nav.home') }}</a>
                    @foreach($breadcrumbs as $crumb)
                        <span class="sep" aria-hidden="true">/</span>
                        @if(!empty($crumb['url']))
                            <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                        @else
                            <span aria-current="page">{{ $crumb['label'] }}</span>
                        @endif
                    @endforeach
                </nav>
            @endif

            @if(!empty($validationErrors))
                <div class="alert alert-error" role="alert">
                    <strong>{{ __('errors.unprocessable') }}</strong>
                    <ul class="mb-0 mt-1">
                        @foreach($validationErrors as $messages)
                            @foreach($messages as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($currentUser && !empty(setting('site.email_verification', true)) && empty($currentUser['email_verified_at']))
                <div class="alert alert-warning flex items-center justify-between flex-wrap gap-2" role="status">
                    <span>{{ __('auth.verify_prompt') }}</span>
                    <form method="post" action="{{ route('verify.resend') }}">
                        @csrf
                        <button class="btn btn-sm btn-secondary" type="submit">{{ __('auth.resend_verification') }}</button>
                    </form>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div>
                <strong>{{ $siteName }}</strong>
                <div class="small mt-1">{{ $siteTagline ?: __('common.footer_powered') }}</div>
                <div class="small mt-1">© {{ date('Y') }} {{ $siteName }} · {{ __('common.footer_powered') }}</div>
            </div>
            <nav class="footer-links" aria-label="{{ __('nav.legal') }}">
                <a href="{{ url('/pages/terms-of-service') }}">{{ __('common.terms') }}</a>
                <a href="{{ url('/pages/privacy-policy') }}">{{ __('common.privacy') }}</a>
                <a href="{{ url('/pages/cookie-policy') }}">{{ __('common.legal') }}</a>
                <a href="{{ url('/pages/rules') }}">{{ __('common.rules') }}</a>
                {!! hook_filter('theme.footer', '') !!}
                @if($locale === 'es')
                    <form method="post" action="{{ route('locale.switch', ['locale' => 'en']) }}">@csrf<button class="btn btn-ghost btn-sm" type="submit">English</button></form>
                @else
                    <form method="post" action="{{ route('locale.switch', ['locale' => 'es']) }}">@csrf<button class="btn btn-ghost btn-sm" type="submit">Español</button></form>
                @endif
            </nav>
        </div>
    </footer>

    <div class="toast-stack" aria-live="polite" aria-atomic="true">
        @if($flashSuccess)
            <div class="toast success" role="status"><span>{{ $flashSuccess }}</span><button type="button" aria-label="{{ __('common.close') }}">{!! icon('x', 'icon', 14) !!}</button></div>
        @endif
        @if($flashError)
            <div class="toast error" role="alert"><span>{{ $flashError }}</span><button type="button" aria-label="{{ __('common.close') }}">{!! icon('x', 'icon', 14) !!}</button></div>
        @endif
        @if($flashStatus)
            <div class="toast status" role="status"><span>{{ $flashStatus }}</span><button type="button" aria-label="{{ __('common.close') }}">{!! icon('x', 'icon', 14) !!}</button></div>
        @endif
    </div>

    <script src="{{ asset('assets/js/app.js') }}" defer></script>
    @yield('scripts')
</body>
</html>
