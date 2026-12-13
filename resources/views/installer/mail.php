@extends('layouts.installer')

@section('content')
    <p class="muted">{{ __('installer.mail_text') }}</p>

    <form method="post" action="{{ route('install.mail.post') }}">
        @csrf
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="smtp-host">{{ __('installer.smtp_host') }}</label>
                <input class="input" type="text" id="smtp-host" name="host" value="{{ $values['host'] ?? '' }}" maxlength="255" autocomplete="off">
            </div>
            <div class="form-group">
                <label class="form-label" for="smtp-port">{{ __('installer.smtp_port') }}</label>
                <input class="input" type="number" id="smtp-port" name="port" value="{{ $values['port'] ?? 587 }}" min="1" max="65535">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="smtp-username">{{ __('installer.smtp_username') }}</label>
                <input class="input" type="text" id="smtp-username" name="username" value="{{ $values['username'] ?? '' }}" maxlength="255" autocomplete="off">
            </div>
            <div class="form-group">
                <label class="form-label" for="smtp-password">{{ __('installer.smtp_password') }}</label>
                <input class="input" type="password" id="smtp-password" name="password" autocomplete="new-password">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="smtp-encryption">{{ __('installer.smtp_encryption') }}</label>
                <select class="select" id="smtp-encryption" name="encryption">
                    <option value="tls" @selected(($values['encryption'] ?? 'tls') === 'tls')>TLS</option>
                    <option value="ssl" @selected(($values['encryption'] ?? '') === 'ssl')>SSL</option>
                    <option value="none" @selected(($values['encryption'] ?? '') === 'none')>None</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="from-address">{{ __('installer.from_address') }}</label>
                <input class="input" type="email" id="from-address" name="from_address" value="{{ $values['from_address'] ?? '' }}" maxlength="190">
            </div>
        </div>

        <div class="installer-actions" style="padding-left:0;padding-right:0;background:none">
            <a class="btn btn-secondary" href="{{ route('install.admin') }}">{{ __('installer.back') }}</a>
            <div class="flex gap-2">
                <button class="btn btn-ghost" type="submit">{{ __('installer.skip') }}</button>
                <button class="btn" type="submit">{{ __('installer.continue') }}</button>
            </div>
        </div>
    </form>
@endsection
