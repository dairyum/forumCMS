<!doctype html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" data-theme="dark" data-theme-id="{{ $themeName ?? 'modern-dark' }}" data-default-mode="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title . ' · ' . $siteName : $siteName }}</title>
    <meta name="description" content="{{ $siteDescription ?: $siteTagline }}">
    <meta name="robots" content="{{ setting('seo.robots', 'index,follow') }}">
    <link rel="canonical" href="{{ canonical_url() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ isset($title) ? $title : $siteName }}">
    <meta property="og:description" content="{{ $siteDescription ?: $siteTagline }}">
    <meta property="og:url" content="{{ canonical_url() }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b0b0f">
    <link rel="icon" href="{{ asset('assets/images/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('themes/' . ($themeName ?? 'modern-dark') . '/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/community.css') }}">
    <script nonce="@nonce">
        (function () {
            try {
                var mode = localStorage.getItem('nexus-mode') || 'auto';
                var systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                var html = document.documentElement;
                var dark = mode === 'dark' || (mode === 'auto' && (systemDark || html.dataset.defaultMode === 'dark'));
                html.dataset.theme = dark ? 'dark' : 'light';
            } catch (e) {}
        })();
    </script>
    <script type="application/ld+json" nonce="@nonce">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $siteName, 'url' => config('app.url'), 'potentialAction' => ['@type' => 'SearchAction', 'target' => rtrim((string) config('app.url'), '/') . '/search?q={search_term_string}', 'query-input' => 'required name=search_term_string']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @yield('head')
</head>
<body class="community-body" data-login-url="{{ route('login') }}">
    <a class="skip-link" href="#community-content">{{ __('common.skip_to_content') }}</a>

    <div class="community-shell">
        <aside class="community-sidebar" id="community-sidebar" aria-label="{{ __('nav.menu') }}">
            <div class="community-brand">
                <a href="{{ route('home') }}" class="community-brand-link">
                    <span class="community-brand-text">
                        <strong>{{ $siteName }}</strong>
                        <small>{{ $siteTagline ?: __('community.community') }}</small>
                    </span>
                </a>
            </div>

            <nav class="community-sidebar-nav">
                <a class="community-nav-link {{ ($activePage ?? '') === 'home' ? 'active' : '' }}" href="{{ route('home') }}">
                    {!! icon('home', 'icon', 17) !!}
                    <span>{{ __('community.community') }}</span>
                </a>

                <div class="community-nav-group">
                    <div class="community-nav-heading">{{ __('community.channels') }}</div>

                    @foreach($categories ?? community_channels() as $group)
                        @foreach($group['forums'] as $channel)
                            <a class="community-channel-link {{ (request()?->path() === '/f/' . $channel['slug'] || ($activeChannel ?? null) === $channel['slug']) ? 'active' : '' }}" href="{{ route('forum.show', ['slug' => $channel['slug']]) }}">
                                {!! icon('hashtag', 'channel-hash', 12) !!}
                                <span class="channel-name">{{ $channel['name'] }}</span>
                                @if(($channel['unread_count'] ?? 0) > 0)
                                    <span class="channel-dot" aria-label="{{ __('nav.unread') }}"></span>
                                @endif
                            </a>
                        @endforeach
                    @endforeach
                </div>

                <div class="community-nav-group">
                    <div class="community-nav-heading">{{ __('community.content') }}</div>
                    <a class="community-channel-link {{ ($activePage ?? '') === 'members' ? 'active' : '' }}" href="{{ route('members.index') }}">{!! icon('users', 'icon', 16) !!} <span>{{ __('nav.members') }}</span></a>
                    <a class="community-channel-link {{ ($activePage ?? '') === 'search' ? 'active' : '' }}" href="{{ route('search.index') }}">{!! icon('search', 'icon', 16) !!} <span>{{ __('nav.search') }}</span></a>
                    <a class="community-channel-link {{ ($feedSort ?? '') === 'popular' ? 'active' : '' }}" href="{{ route('home', ['feed' => 'popular']) }}">{!! icon('chart', 'icon', 16) !!} <span>{{ __('community.feed.popular') }}</span></a>
                    <a class="community-channel-link {{ ($feedSort ?? '') === 'recent' ? 'active' : '' }}" href="{{ route('home', ['feed' => 'recent']) }}">{!! icon('activity', 'icon', 16) !!} <span>{{ __('community.feed.recent_activity') }}</span></a>
                </div>
            </nav>

            <div class="community-sidebar-members">
                <div class="community-sidebar-members-head">
                    <span>{{ __('nav.members') }}</span>
                    <a href="{{ route('members.index') }}">{{ __('community.view_all') }}</a>
                </div>
                <div class="community-mini-members">
                    @foreach(array_slice($onlineUsers ?? community_members(), 0, 5) as $member)
                        <a href="{{ route('profile.show', ['username' => $member['username']]) }}" title="{{ $member['display_name'] ?: $member['username'] }}">
                            <img class="avatar" src="{{ avatar_url($member, 48) }}" alt="{{ $member['display_name'] ?: $member['username'] }}" loading="lazy">
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="community-sidebar-footer">
                <span>© {{ date('Y') }} {{ $siteName }}</span>
                {!! hook_filter('theme.footer', '') !!}
            </div>
        </aside>

        <div class="community-main">
            <header class="community-topbar">
                <div class="community-topbar-left">
                    <button class="icon-btn community-sidebar-toggle" type="button" data-community-toggle aria-controls="community-sidebar" aria-expanded="false" aria-label="{{ __('nav.menu') }}">
                        {!! icon('menu') !!}
                    </button>
                    <h1>{{ $communityTitle ?? __('community.community') }}</h1>
                </div>

                <div class="community-topbar-actions">
                    <a class="community-top-action" href="{{ route('search.index') }}" aria-label="{{ __('nav.search') }}">{!! icon('search') !!}</a>

                    @auth
                        <a class="community-top-action" href="{{ route('notifications.index') }}" aria-label="{{ __('nav.notifications') }}">
                            {!! icon('bell') !!}
                            @if(notification_unread_count() > 0)<span class="community-count">{{ notification_unread_count() > 99 ? '99+' : notification_unread_count() }}</span>@endif
                        </a>
                        @if(setting('features.private_messages', true))
                            <a class="community-top-action" href="{{ route('conversations.index') }}" aria-label="{{ __('nav.messages') }}">
                                {!! icon('mail') !!}
                                @if(message_unread_count() > 0)<span class="community-count">{{ message_unread_count() > 99 ? '99+' : message_unread_count() }}</span>@endif
                            </a>
                        @endif

                        <div class="user-menu">
                            <button class="community-avatar-button" type="button" data-user-menu aria-haspopup="true" aria-expanded="false" aria-label="{{ __('nav.account') }}">
                                <img class="avatar" src="{{ avatar_url($currentUser, 64) }}" alt="">
                            </button>
                            <div class="user-dropdown">
                                <div class="dropdown-header">
                                    <strong>{{ $currentUser['display_name'] ?: $currentUser['username'] }}</strong>
                                    <div class="muted small">@{{ $currentUser['username'] }}</div>
                                </div>
                                <a class="dropdown-item" href="{{ route('profile.show', ['username' => $currentUser['username']]) }}">{!! icon('user', 'icon', 16) !!} {{ __('nav.my_profile') }}</a>
                                <a class="dropdown-item" href="{{ route('settings.index') }}">{!! icon('settings', 'icon', 16) !!} {{ __('nav.settings') }}</a>
                                @if(can('moderation.access'))
                                    <a class="dropdown-item" href="{{ route('moderation.index') }}">{!! icon('shield', 'icon', 16) !!} {{ __('nav.moderation') }}</a>
                                @endif
                                @if(can('admin.access'))
                                    <a class="dropdown-item" href="{{ route('admin.dashboard') }}">{!! icon('shield', 'icon', 16) !!} {{ __('nav.admin') }}</a>
                                @endif
                                <div class="dropdown-divider"></div>
                                <form method="post" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="dropdown-item danger" type="submit">{!! icon('logout', 'icon', 16) !!} {{ __('nav.logout') }}</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <a class="community-login-link" href="{{ route('login') }}">{{ __('nav.login') }}</a>
                        @if(setting('site.registration_enabled', true))
                            <a class="community-join-link" href="{{ route('register') }}">{{ __('nav.register') }}</a>
                        @endif
                    @endauth
                </div>
            </header>

            <main class="community-content" id="community-content">
                @if($flashSuccess)<div class="community-alert success">{{ $flashSuccess }}</div>@endif
                @if($flashError)<div class="community-alert error">{{ $flashError }}</div>@endif
                @if($flashStatus)<div class="community-alert info">{{ $flashStatus }}</div>@endif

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
