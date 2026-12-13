<!doctype html>
<html lang="{{ locale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title . ' · NexusForum' : 'NexusForum' }}</title>
    <meta name="robots" content="noindex,nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('assets/images/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('themes/modern-light/theme.css') }}">
    <script nonce="@nonce">
        (function () {
            try {
                var mode = localStorage.getItem('nexus-mode') || 'auto';
                var systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.dataset.theme = (mode === 'dark' || (mode === 'auto' && systemDark)) ? 'dark' : 'light';
            } catch (e) {}
        })();
    </script>
</head>
<body class="installer-body">
    <header class="installer-top">
        <a class="brand" href="{{ url('/install') }}" style="justify-content:center">
            <span class="brand-mark" aria-hidden="true">N</span>
            <span>NexusForum</span>
        </a>
        <div class="small muted mt-1">{{ __('installer.title') }}</div>
    </header>

    <main class="container installer-shell">
        @if($flash = session()->getFlash('error'))
            <div class="alert alert-error" role="alert">{{ $flash }}</div>
        @endif
        @if($flash = session()->getFlash('success'))
            <div class="alert alert-success">{{ $flash }}</div>
        @endif
        @if($flash = session()->getFlash('status'))
            <div class="alert alert-info">{{ $flash }}</div>
        @endif
        @if($errors = session()->pull('__errors'))
            <div class="alert alert-error">
                @foreach($errors as $messages)
                    @foreach($messages as $message)<div>{{ $message }}</div>@endforeach
                @endforeach
            </div>
        @endif

        <div class="installer-card">
            <div class="installer-head">
                <h1>{{ $title }}</h1>
            </div>

            @if(($currentStep ?? '') !== 'locked')
                <div class="installer-steps">
                    <span class="installer-step {{ ($currentStep ?? '') === 'requirements' ? 'current' : (($step ?? 0) > 1 ? 'done' : '') }}">1. {{ __('installer.step_requirements') }}</span>
                    <span class="installer-step {{ ($currentStep ?? '') === 'database' ? 'current' : (($step ?? 0) > 2 ? 'done' : '') }}">2. {{ __('installer.step_database') }}</span>
                    <span class="installer-step {{ ($currentStep ?? '') === 'site' ? 'current' : (($step ?? 0) > 3 ? 'done' : '') }}">3. {{ __('installer.step_site') }}</span>
                    <span class="installer-step {{ ($currentStep ?? '') === 'admin' ? 'current' : (($step ?? 0) > 4 ? 'done' : '') }}">4. {{ __('installer.step_admin') }}</span>
                    <span class="installer-step {{ ($currentStep ?? '') === 'mail' ? 'current' : (($step ?? 0) > 5 ? 'done' : '') }}">5. {{ __('installer.step_mail') }}</span>
                    <span class="installer-step {{ ($currentStep ?? '') === 'demo' ? 'current' : (($step ?? 0) > 6 ? 'done' : '') }}">6. {{ __('installer.step_demo') }}</span>
                    <span class="installer-step {{ ($currentStep ?? '') === 'finish' ? 'current' : '' }}">7. {{ __('installer.step_finish') }}</span>
                </div>
            @endif

            <div class="installer-body-inner">
                @yield('content')
            </div>
        </div>

        <p class="small muted text-center mt-3">{{ __('installer.maintenance_hint') }}</p>
    </main>
</body>
</html>
