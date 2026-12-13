@extends('layouts.community')

@section('content')
    <div class="card empty-state">
        {!! icon('alert', 'icon', 48) !!}
        <h1>{{ __('errors.page_expired_title') }}</h1>
        <p class="muted">{{ __('errors.page_expired_text') }}</p>
        <a class="btn mt-2" href="{{ route('home') }}">{{ __('errors.back_home') }}</a>
    </div>
@endsection
