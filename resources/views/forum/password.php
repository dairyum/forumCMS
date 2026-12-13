@extends('layouts.community')

@section('content')
    <div class="auth-wrap">
        <div class="card auth-card">
            <div class="auth-head">
                <span class="forum-icon" style="margin:0 auto 12px">{!! icon('lock', 'icon', 20) !!}</span>
                <h1>{{ $forum['name'] }}</h1>
                <p>{{ __('forum.password_protected') }}</p>
            </div>

            <form method="post" action="{{ route('forum.unlock', ['slug' => $forum['slug']]) }}">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="forum-password">{{ __('common.password') }}</label>
                    <div class="password-wrap">
                        <input class="input" type="password" id="forum-password" name="password" required autofocus autocomplete="current-password">
                        <button class="password-toggle" type="button" data-password-toggle aria-label="{{ __('auth.login') }}">{!! icon('eye', 'icon', 16) !!}</button>
                    </div>
                </div>
                <button class="btn btn-block" type="submit">{{ __('forum.unlock') }}</button>
            </form>
        </div>
        <div class="auth-footer">
            <a href="{{ route('home') }}">{{ __('common.back') }}</a>
        </div>
    </div>
@endsection
