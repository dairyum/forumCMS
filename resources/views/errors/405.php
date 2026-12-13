@extends('layouts.community')

@section('content')
    <div class="card empty-state">
        {!! icon('alert', 'icon', 48) !!}
        <h1>{{ __('errors.method_not_allowed') }}</h1>
        <p class="muted">{{ $message }}</p>
        <a class="btn mt-2" href="{{ route('home') }}">{{ __('errors.back_home') }}</a>
    </div>
@endsection
