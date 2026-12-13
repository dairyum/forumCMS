@extends('layouts.community')

@section('content')
    <div class="auth-wrap">
        <div class="card auth-card">
            <div class="auth-head">
                <h1>{{ __('auth.login_title') }}</h1>
                <p>{{ __('auth.login_subtitle') }}</p>
            </div>

            <form method="post" action="{{ route('login.post') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="login">{{ __('auth.email_or_username') }}</label>
                    <input class="input" type="text" id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username" maxlength="190">
                </div>

                <div class="form-group">
                    <div class="flex justify-between items-center">
                        <label class="form-label" for="password">{{ __('auth.password') }}</label>
                        <a class="small" href="{{ route('password.request') }}">{{ __('auth.forgot_password') }}</a>
                    </div>
                    <div class="password-wrap">
                        <input class="input" type="password" id="password" name="password" required autocomplete="current-password">
                        <button class="password-toggle" type="button" data-password-toggle aria-label="{{ __('common.preview') }}">{!! icon('eye', 'icon', 16) !!}</button>
                    </div>
                </div>

                <label class="checkbox mb-4">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>{{ __('auth.remember_me') }}</span>
                </label>

                <button class="btn btn-block btn-lg" type="submit">{{ __('auth.login') }}</button>
            </form>

            <div class="auth-footer">
                {{ __('auth.no_account') }} <a href="{{ route('register') }}">{{ __('auth.register') }}</a>
            </div>
        </div>
    </div>
@endsection
