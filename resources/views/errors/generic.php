@extends('layouts.community')

@section('content')
    <div class="card empty-state">
        {!! icon('alert', 'icon', 48) !!}
        <h1>{{ $status ?? 500 }}</h1>
        <p class="muted">{{ $message }}</p>
        @if(!empty($exception) && config('app.debug'))
            <details class="mt-3 text-left" style="max-width:760px;margin-inline:auto">
                <summary class="small muted">{{ __('errors.debug_details') }}</summary>
                <pre style="text-align:left;overflow:auto">{{ $exception::class }}: {{ $exception->getMessage() }}{{ "\n" }}{{ $exception->getFile() }}:{{ $exception->getLine() }}</pre>
            </details>
        @endif
        <a class="btn mt-2" href="{{ route('home') }}">{{ __('errors.back_home') }}</a>
    </div>
@endsection
