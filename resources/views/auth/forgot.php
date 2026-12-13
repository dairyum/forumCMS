@extends('layouts.community')

@section('content')
    <div class="auth-wrap">
        <div class="card auth-card">
            <div class="auth-head">
                <h1>{{ __('auth.reset_password') }}</h1>
                <p>{{ __('auth.reset_password_text') }}</p>
            </div>

            <form method="post" action="{{ route('password.email') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="email">{{ __('auth.email') }}</label>
                    <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                </div>
                <button class="btn btn-block" type="submit">{{ __('auth.send_reset_link') }}</button>
            </form>

            <div class="auth-footer">
                <a href="{{ route('login') }}">{{ __('common.back') }}</a>
            </div>
        </div>
    </div>
@endsection
