@extends('layouts.installer')

@section('content')
    <h2 style="font-size:1.1rem">{{ __('installer.demo_title') }}</h2>
    <p class="muted">{{ __('installer.demo_text') }}</p>

    <div class="card mb-4">
        <div class="card-body small">
            <p><strong>{{ __('installer.site_name') }}:</strong> {{ $site['name'] }}</p>
            <p><strong>URL:</strong> {{ $site['url'] }}</p>
            <p><strong>{{ __('installer.default_language') }}:</strong> {{ strtoupper($site['locale']) }}</p>
            <p><strong>{{ __('installer.timezone') }}:</strong> {{ $site['timezone'] }}</p>
            <p class="mb-0"><strong>{{ __('installer.admin_username') }}:</strong> {{ $admin['username'] }} ({{ $admin['email'] }})</p>
        </div>
    </div>

    <form method="post" action="{{ route('install.finish') }}">
        @csrf
        <label class="checkbox mb-4">
            <input type="checkbox" name="demo" value="1" checked>
            <span>{{ __('installer.install_demo') }}</span>
        </label>

        <div class="alert alert-warning small">
            {{ __('installer.security_note') }}
        </div>

        <div class="installer-actions" style="padding-left:0;padding-right:0;background:none">
            <a class="btn btn-secondary" href="{{ route('install.mail') }}">{{ __('installer.back') }}</a>
            <button class="btn btn-lg" type="submit">{!! icon('check', 'icon', 18) !!} {{ __('installer.install_now') }}</button>
        </div>
    </form>
@endsection
