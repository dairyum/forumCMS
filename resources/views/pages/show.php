@extends('layouts.community')

@section('content')
    <article class="card">
        <div class="card-body">
            <header class="page-header" style="margin-bottom:16px">
                <div>
                    <h1>{{ $page['title'] }}</h1>
                    @if($page['published_at'])<p class="subtitle">{{ format_date($page['published_at'], 'medium') }}</p>@endif
                </div>
            </header>
            <div class="post-content legal-content">
                {!! $page['content'] !!}
            </div>
        </div>
    </article>
@endsection
