@extends('layouts.community')

@section('content')
    <div class="card empty-state">
        {!! icon('shield', 'icon', 48) !!}
        <h1>{{ __('errors.forbidden_title') }}</h1>
        <p class="muted">{{ __('errors.forbidden_text') }}</p>
        <a class="btn mt-2" href="{{ route('home') }}">{{ __('errors.back_home') }}</a>
    </div>
@endsection
