@extends('layouts.installer')

@section('content')
    <div class="text-center" style="padding:10px 0 20px">
        <div style="width:64px;height:64px;border-radius:50%;background:var(--success-soft);color:var(--success);display:grid;place-items:center;margin:0 auto 16px">
            {!! icon('check', 'icon', 34) !!}
        </div>
        <h2>{{ __('installer.finish_title') }}</h2>
        <p class="muted">{{ __('installer.finish_text') }}</p>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <p><strong>{{ $siteName }}</strong></p>
            <p class="small muted mb-0">{{ $siteUrl }}</p>
        </div>
    </div>

    <div class="alert alert-warning small">{{ __('installer.security_note') }}</div>

    <div class="installer-actions" style="padding-left:0;padding-right:0;background:none;justify-content:center">
        <a class="btn btn-secondary" href="{{ $adminUrl }}">{{ __('installer.open_admin') }}</a>
        <a class="btn" href="{{ $siteUrl }}">{{ __('installer.open_site') }}</a>
    </div>

    <p class="small muted text-center">{{ __('installer.security_note') }}</p>
@endsection
