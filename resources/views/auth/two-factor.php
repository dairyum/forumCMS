@extends('layouts.community')

@section('content')
    <div class="auth-wrap">
        <div class="card auth-card">
            <div class="auth-head">
                <h1>{{ __('auth.two_factor_title') }}</h1>
                <p>{{ __('auth.two_factor_text') }}</p>
            </div>

            <form method="post" action="{{ route('two-factor.verify') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="code">{{ __('auth.two_factor_code') }}</label>
                    <input class="input" type="text" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" autofocus>
                </div>

                <details class="mb-4">
                    <summary class="small muted">{{ __('auth.use_recovery_code') }}</summary>
                    <div class="form-group mt-2">
                        <label class="form-label" for="recovery_code">{{ __('auth.recovery_code') }}</label>
                        <input class="input" type="text" id="recovery_code" name="recovery_code" autocomplete="off" maxlength="20">
                    </div>
                </details>

                <button class="btn btn-block" type="submit">{{ __('common.submit') }}</button>
            </form>

            <div class="auth-footer">
                <a href="{{ route('login') }}">{{ __('common.cancel') }}</a>
            </div>
        </div>
    </div>
@endsection
