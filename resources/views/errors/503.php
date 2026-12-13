@extends('layouts.community')

@section('content')
    <div class="card empty-state">
        {!! icon('wrench', 'icon', 48) !!}
        <h1>{{ __('errors.maintenance_title') }}</h1>
        <p class="muted">{{ $message ?: __('errors.maintenance_text') }}</p>
    </div>
@endsection
