@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <h1>{{ __('admin.themes') }}</h1>
        <span class="badge">{{ count($themes) }} {{ __('admin.themes') }}</span>
    </div>

    <div class="member-grid">
        @foreach($themes as $theme)
            <div class="card">
                <div class="card-body">
                    <div class="flex justify-between items-center gap-2">
                        <div>
                            <h2 class="mb-0" style="font-size:1.1rem">{{ $theme['manifest']['name'] ?? $theme['id'] }}</h2>
                            <div class="small muted">v{{ $theme['manifest']['version'] ?? '1.0.0' }} · {{ $theme['manifest']['author'] ?? '' }}</div>
                        </div>
                        @if($theme['active'])<span class="badge badge-success">{{ __('common.active') }}</span>@endif
                    </div>
                    <p class="small muted mt-3">{{ $theme['manifest']['description'] ?? '' }}</p>
                    <div class="flex gap-2 mt-3">
                        <a class="btn btn-secondary btn-sm" href="{{ route('home') }}" target="_blank" data-copy="{{ url('/') }}">{{ __('admin.preview') }}</a>
                        @if(!$theme['active'])
                            <form method="post" action="{{ route('admin.themes.activate', ['theme' => $theme['id']]) }}">
                                @csrf
                                <button class="btn btn-sm" type="submit">{{ __('admin.activate_theme') }}</button>
                            </form>
                        @endif
                    </div>
                    <div class="small muted mt-2">{{ $theme['manifest']['default_mode'] ?? 'light' }} mode</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="alert alert-info mt-4">
        {{ __('admin.theme_install_hint') }}
    </div>
@endsection
