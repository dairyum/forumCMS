@extends('layouts.community')

@section('content')
    <div class="auth-wrap">
        <div class="card auth-card">
            <div class="auth-head">
                <h1>{{ __('auth.choose_new_password') }}</h1>
                <p>{{ $email }}</p>
            </div>

            <form method="post" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="form-group">
                    <label class="form-label" for="password">{{ __('auth.new_password') }}</label>
                    <div class="password-wrap">
                        <input class="input" type="password" id="password" name="password" required autofocus autocomplete="new-password" minlength="10">
                        <button class="password-toggle" type="button" data-password-toggle aria-label="{{ __('common.preview') }}">{!! icon('eye', 'icon', 16) !!}</button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password_confirmation">{{ __('auth.confirm_password') }}</label>
                    <input class="input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" minlength="10">
                </div>
                <p class="form-hint mb-4">{{ __('auth.password_requirements') }}</p>

                <button class="btn btn-block" type="submit">{{ __('auth.reset_password') }}</button>
            </form>
        </div>
    </div>
@endsection
