@extends('layouts.installer')

@section('content')
    <p class="muted">{{ __('installer.requirements_text') }}</p>

    <ul class="check-list mb-4">
        @foreach($checks as $check)
            <li>
                @if($check['ok'])
                    <span class="check-ok">{!! icon('check', 'icon', 18) !!}</span>
                @elseif($check['optional'])
                    <span class="check-optional">{!! icon('info', 'icon', 18) !!}</span>
                @else
                    <span class="check-fail">{!! icon('x', 'icon', 18) !!}</span>
                @endif
                <span style="flex:1">{{ $check['name'] }}</span>
                <span class="small {{ $check['ok'] ? 'muted' : ($check['optional'] ? 'text-warning' : 'text-danger') }}">
                    {{ $check['ok'] ? __('installer.passed') : ($check['optional'] ? __('installer.optional') : __('installer.failed')) }}
                    · {{ $check['detail'] }}
                </span>
            </li>
        @endforeach
    </ul>

    @if($passed)
        <div class="alert alert-success">{{ __('installer.requirements_ok') }}</div>
    @else
        <div class="alert alert-error">{{ __('installer.requirements_failed') }}</div>
    @endif

    <form method="post" action="{{ route('install.requirements.post') }}">
        @csrf
        <div class="installer-actions" style="padding-left:0;padding-right:0;background:none">
            <a class="btn btn-secondary" href="{{ route('install.index') }}">{{ __('installer.back') }}</a>
            <div class="flex gap-2">
                <a class="btn btn-ghost" href="{{ route('install.requirements') }}">{{ __('installer.recheck') }}</a>
                <button class="btn" type="submit" @disabled(!$passed)>{{ __('installer.continue') }}</button>
            </div>
        </div>
    </form>
@endsection
