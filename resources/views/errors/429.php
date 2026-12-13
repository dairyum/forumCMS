@extends('layouts.community')

@section('content')
    <div class="card empty-state">
        {!! icon('activity', 'icon', 48) !!}
        <h1>{{ __('errors.too_many_title') }}</h1>
        <p class="muted">{{ __('errors.too_many_text') }}</p>
        <a class="btn mt-2" href="{{ route('home') }}">{{ __('errors.back_home') }}</a>
    </div>
@endsection
