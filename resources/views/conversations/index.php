@extends('layouts.community')

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('community.conversations.title') }}</h1>
        </div>
        <a class="btn" href="{{ route('conversations.create') }}">{!! icon('plus', 'icon', 17) !!} {{ __('community.conversations.new') }}</a>
    </div>

    @if($conversations === [])
        <div class="card empty-state">
            {!! icon('mail', 'icon', 42) !!}
            <h3>{{ __('community.conversations.empty') }}</h3>
        </div>
    @else
        <div class="card">
            <div class="conversation-list">
                @foreach($conversations as $conversation)
                    <a class="conversation-item {{ (int)$conversation['unread_count'] > 0 ? 'unread' : '' }}" href="{{ route('conversations.show', ['id' => $conversation['id']]) }}">
                        <div class="flex justify-between gap-2">
                            <strong>{{ $conversation['title'] ?: __('community.conversations.title') }}</strong>
                            <span class="small muted">{{ time_ago($conversation['last_message_at'] ?: $conversation['created_at']) }}</span>
                        </div>
                        <div class="small muted truncate">{{ Str::limit(strip_tags((string)($conversation['last_message'] ?? '')), 100) }}</div>
                        <div class="flex gap-2 mt-1">
                            <span class="badge">{!! icon('users', 'icon', 13) !!} {{ $conversation['members_count'] }}</span>
                            @if((int)$conversation['unread_count'] > 0)<span class="badge badge-primary">{{ $conversation['unread_count'] }} {{ __('nav.unread') }}</span>@endif
                            @if((int)$conversation['is_muted'] === 1)<span class="badge">{{ __('community.conversations.muted') }}</span>@endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
@endsection
