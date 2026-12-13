@extends('layouts.installer')

@section('content')
    <div class="auth-head" style="text-align:left;margin-bottom:20px">
        <h2>{{ __('installer.welcome_title') }}</h2>
        <p>{{ __('installer.welcome_text') }}</p>
    </div>

    <div class="alert alert-info">{{ __('installer.welcome_note') }}</div>

    <form method="post" action="{{ route('install.language') }}">
        @csrf
        <h3 style="font-size:1rem">{{ __('installer.choose_language') }}</h3>
        <div class="lang-grid mb-4">
            <label class="lang-option">
                <input type="radio" name="locale" value="es" @checked(($locale ?? 'es') === 'es')>
                <span><strong>Español</strong><br><span class="small muted">Instalador y sitio en español</span></span>
            </label>
            <label class="lang-option">
                <input type="radio" name="locale" value="en" @checked(($locale ?? 'es') === 'en')>
                <span><strong>English</strong><br><span class="small muted">Installer and site in English</span></span>
            </label>
        </div>
        <p class="form-hint">{{ __('installer.language_hint') }}</p>
        <div class="installer-actions" style="padding-left:0;padding-right:0;background:none">
            <span></span>
            <button class="btn btn-lg" type="submit">{{ __('installer.start') }}</button>
        </div>
    </form>
@endsection
