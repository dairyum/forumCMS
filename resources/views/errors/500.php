@extends('layouts.community')

@section('content')
    <div class="card empty-state">
        {!! icon('alert', 'icon', 48) !!}
        <h1>{{ __('errors.server_error_title') }}</h1>
        <p class="muted">{{ __('errors.server_error_text') }}</p>
        <a class="btn mt-2" href="{{ route('home') }}">{{ __('errors.back_home') }}</a>
    </div>
@endsection
