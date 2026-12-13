@extends('layouts.installer')

@section('content')
    <div class="text-center" style="padding:10px 0 20px">
        <div style="width:64px;height:64px;border-radius:50%;background:var(--warning-soft);color:var(--warning);display:grid;place-items:center;margin:0 auto 16px">
            {!! icon('lock', 'icon', 32) !!}
        </div>
        <h2>{{ __('installer.locked_title') }}</h2>
        <p class="muted">{{ __('installer.locked_text') }}</p>
    </div>

    <div class="installer-actions" style="padding-left:0;padding-right:0;background:none;justify-content:center">
        <a class="btn" href="{{ url('/') }}">{{ __('installer.open_site') }}</a>
        <a class="btn btn-secondary" href="{{ url('/admin') }}">{{ __('installer.open_admin') }}</a>
    </div>
@endsection
