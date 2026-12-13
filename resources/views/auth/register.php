@extends('layouts.community')

@section('content')
    <div class="auth-wrap">
        <div class="card auth-card">
            <div class="auth-head">
                <h1>{{ __('auth.register_title') }}</h1>
                <p>{{ __('auth.register_subtitle') }}</p>
            </div>

            <form method="post" action="{{ route('register.post') }}">
                @csrf

                <div class="form-group">
                    <label class="form-label" for="username">{{ __('auth.username') }}</label>
                    <input class="input" type="text" id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username" maxlength="30" pattern="[a-zA-Z0-9_.\-]{3,30}">
                    <p class="form-hint">3–30 {{ __('auth.username') }}: a-z, 0-9, . _ -</p>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">{{ __('auth.email') }}</label>
                    <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" maxlength="190">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="password">{{ __('auth.password') }}</label>
                        <div class="password-wrap">
                            <input class="input" type="password" id="password" name="password" required autocomplete="new-password" minlength="10">
                            <button class="password-toggle" type="button" data-password-toggle aria-label="{{ __('common.preview') }}">{!! icon('eye', 'icon', 16) !!}</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="password_confirmation">{{ __('auth.confirm_password') }}</label>
                        <input class="input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" minlength="10">
                    </div>
                </div>
                <p class="form-hint mb-4">{{ __('auth.password_requirements') }}</p>

                <label class="checkbox mb-4">
                    <input type="checkbox" name="terms" value="1" required @checked(old('terms'))>
                    <span>{{ __('auth.accept_terms') }}</span>
                </label>

                <button class="btn btn-block btn-lg" type="submit">{{ __('auth.register') }}</button>
            </form>

            <div class="auth-footer">
                {{ __('auth.have_account') }} <a href="{{ route('login') }}">{{ __('auth.login') }}</a>
            </div>
        </div>
    </div>
@endsection
