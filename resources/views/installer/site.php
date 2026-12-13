@extends('layouts.installer')

@section('content')
    <form method="post" action="{{ route('install.site.post') }}">
        @csrf
        <div class="form-group">
            <label class="form-label" for="site-name">{{ __('installer.site_name') }}</label>
            <input class="input" type="text" id="site-name" name="name" value="{{ $values['name'] ?? 'NexusForum' }}" required maxlength="120" autofocus>
        </div>
        <div class="form-group">
            <label class="form-label" for="site-url">{{ __('installer.site_url') }}</label>
            <input class="input" type="url" id="site-url" name="url" value="{{ $values['url'] ?? '' }}" required maxlength="255">
            <p class="form-hint">Ejemplo: https://comunidad.ejemplo.com o http://localhost/nexusforum</p>
        </div>
        <div class="form-group">
            <label class="form-label" for="site-tagline">{{ __('installer.site_tagline') }}</label>
            <input class="input" type="text" id="site-tagline" name="tagline" value="{{ $values['tagline'] ?? '' }}" maxlength="255">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="site-locale">{{ __('installer.default_language') }}</label>
                <select class="select" id="site-locale" name="locale">
                    <option value="es" @selected(($values['locale'] ?? 'es') === 'es')>Español</option>
                    <option value="en" @selected(($values['locale'] ?? '') === 'en')>English</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="site-timezone">{{ __('installer.timezone') }}</label>
                <select class="select" id="site-timezone" name="timezone">
                    @foreach($timezones as $zone => $label)
                        <option value="{{ $zone }}" @selected(($values['timezone'] ?? 'UTC') === $zone)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <label class="checkbox mb-2"><input type="checkbox" name="registration_enabled" value="1" @checked(!empty($values['registration_enabled']))> <span>{{ __('installer.registration_enabled') }}</span></label>
        <label class="checkbox mb-2"><input type="checkbox" name="email_verification" value="1" @checked(!empty($values['email_verification']))> <span>{{ __('installer.email_verification') }}</span></label>

        <div class="installer-actions" style="padding-left:0;padding-right:0;background:none">
            <a class="btn btn-secondary" href="{{ route('install.database') }}">{{ __('installer.back') }}</a>
            <button class="btn" type="submit">{{ __('installer.continue') }}</button>
        </div>
    </form>
@endsection
