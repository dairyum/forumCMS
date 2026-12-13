@extends('layouts.installer')

@section('content')
    <p class="muted">{{ __('installer.admin_text') }}</p>

    <form method="post" action="{{ route('install.admin.post') }}">
        @csrf
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="admin-username">{{ __('installer.admin_username') }}</label>
                <input class="input" type="text" id="admin-username" name="username" value="{{ $values['username'] ?? '' }}" required maxlength="30" pattern="[a-zA-Z0-9_.\-]{3,30}" autofocus autocomplete="username">
            </div>
            <div class="form-group">
                <label class="form-label" for="admin-email">{{ __('installer.admin_email') }}</label>
                <input class="input" type="email" id="admin-email" name="email" value="{{ $values['email'] ?? '' }}" required maxlength="190" autocomplete="email">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="admin-password">{{ __('installer.admin_password') }}</label>
                <div class="password-wrap">
                    <input class="input" type="password" id="admin-password" name="password" required minlength="10" autocomplete="new-password">
                    <button class="password-toggle" type="button" data-password-toggle aria-label="{{ __('common.preview') }}">{!! icon('eye', 'icon', 16) !!}</button>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="admin-password-confirm">{{ __('installer.admin_password_confirm') }}</label>
                <input class="input" type="password" id="admin-password-confirm" name="password_confirmation" required minlength="10" autocomplete="new-password">
            </div>
        </div>
        <p class="form-hint mb-4">{{ __('installer.password_policy') }}</p>

        <div class="installer-actions" style="padding-left:0;padding-right:0;background:none">
            <a class="btn btn-secondary" href="{{ route('install.site') }}">{{ __('installer.back') }}</a>
            <button class="btn" type="submit">{{ __('installer.continue') }}</button>
        </div>
    </form>
@endsection
