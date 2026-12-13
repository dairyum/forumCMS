@extends('layouts.community')

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('nav.notifications') }}</h1>
            <p class="subtitle">{{ __('community.notifications.unread', ['count' => notification_unread_count()]) }}</p>
        </div>
        @if(notification_unread_count() > 0)
            <form method="post" action="{{ route('notifications.read_all') }}">
                @csrf
                <button class="btn btn-secondary btn-sm" type="submit">{!! icon('check', 'icon', 15) !!} {{ __('community.notifications.mark_all_read') }}</button>
            </form>
        @endif
    </div>

    @if($notifications === [])
        <div class="card empty-state">
            {!! icon('bell', 'icon', 42) !!}
            <h3>{{ __('community.notifications.empty') }}</h3>
        </div>
    @else
        <div class="list">
            @foreach($notifications as $notification)
                <div class="list-item {{ (int)$notification['is_read'] === 0 ? 'unread' : '' }}">
                    @if($notification['actor_username'])
                        <a href="{{ route('profile.show', ['username' => $notification['actor_username']]) }}">
                            <img class="avatar avatar-sm" src="{{ avatar_url(['username' => $notification['actor_username'], 'display_name' => $notification['actor_name'], 'avatar_path' => $notification['actor_avatar']], 48) }}" alt="">
                        </a>
                    @else
                        <span class="avatar avatar-sm" style="display:grid;place-items:center;background:var(--primary-soft);color:var(--primary)">{!! icon('bell', 'icon', 16) !!}</span>
                    @endif
                    <div class="content">
                        <div class="title">
                            @if($notification['url'])
                                <a href="{{ $notification['url'] }}">{{ $notification['title'] }}</a>
                            @else
                                {{ $notification['title'] }}
                            @endif
                        </div>
                        @if($notification['body'])
                            <div class="small muted">{{ Str::limit($notification['body'], 180) }}</div>
                        @endif
                        <div class="meta">{{ time_ago($notification['created_at']) }}</div>
                    </div>
                    <div class="flex gap-1 items-center">
                        @if((int)$notification['is_read'] === 0)
                            <form method="post" action="{{ route('notifications.read', ['id' => $notification['id']]) }}">
                                @csrf
                                <button class="btn btn-ghost btn-sm" type="submit" title="{{ __('community.notifications.mark_read') }}">{!! icon('check', 'icon', 15) !!}</button>
                            </form>
                        @endif
                        <form method="post" action="{{ route('notifications.delete', ['id' => $notification['id']]) }}" data-confirm="{{ __('admin.are_you_sure') }}">
                            @csrf
                            <button class="btn btn-ghost btn-sm" type="submit" title="{{ __('community.notifications.delete') }}">{!! icon('trash', 'icon', 15) !!}</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
        @include('components.pagination')
    @endif
@endsection
