@extends('layouts.community')

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $conversation['title'] ?: __('community.conversations.title') }}</h1>
            <p class="subtitle">
                @foreach($members as $member)
                    {{ $member['display_name'] ?: $member['username'] }}@if(!$loop->last), @endif
                @endforeach
            </p>
        </div>
        <div class="flex gap-2">
            <a class="btn btn-secondary btn-sm" href="{{ route('conversations.index') }}">{{ __('common.back') }}</a>
            <form method="post" action="{{ route('conversations.leave', ['id' => $conversation['id']]) }}" data-confirm="{{ __('admin.are_you_sure') }}">
                @csrf
                <button class="btn btn-ghost btn-sm" type="submit">{{ __('community.conversations.leave') }}</button>
            </form>
        </div>
    </div>

    <div class="conversation-layout">
        <aside class="card conversation-list-card">
            <div class="card-header"><h2 style="font-size:.95rem">{{ __('community.conversations.participants') }}</h2></div>
            <div class="card-body">
                <ul class="widget-list">
                    @foreach($members as $member)
                        <li class="flex items-center gap-2">
                            <img class="avatar avatar-sm" src="{{ avatar_url($member, 48) }}" alt="">
                            <a href="{{ route('profile.show', ['username' => $member['username']]) }}">{{ $member['display_name'] ?: $member['username'] }}</a>
                            @if(($member['role'] ?? '') === 'owner')<span class="badge">{{ __('common.author') }}</span>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </aside>

        <section class="card" style="display:flex;flex-direction:column">
            <div class="chat-messages" aria-live="polite">
                @forelse($messages as $message)
                    <div class="chat-msg {{ (int)($message['user_id'] ?? 0) === (int)$currentUser['id'] ? 'mine' : '' }}">
                        <img class="avatar avatar-sm" src="{{ avatar_url(['username' => $message['username'] ?? 'deleted', 'display_name' => $message['display_name'] ?? null, 'avatar_path' => $message['avatar_path'] ?? null], 48) }}" alt="">
                        <div>
                            <div class="bubble">
                                <div class="small" style="font-weight:700;margin-bottom:2px">{{ $message['display_name'] ?: ($message['username'] ?? __('common.unknown')) }}</div>
                                <div>{!! $message['content'] !!}</div>
                            </div>
                            <div class="meta">{{ time_ago($message['created_at']) }} @if($message['edited_at'])· {{ __('community.conversations.edited') }}@endif</div>
                        </div>
                    </div>
                @empty
                    <p class="muted text-center">{{ __('community.conversations.empty') }}</p>
                @endforelse
            </div>

            @include('components.pagination')

            <form class="chat-form" method="post" action="{{ route('conversations.reply', ['id' => $conversation['id']]) }}">
                @csrf
                <label class="sr-only" for="chat-message">{{ __('community.conversations.message_placeholder') }}</label>
                <textarea class="textarea" id="chat-message" name="message" rows="2" required maxlength="20000" placeholder="{{ __('community.conversations.message_placeholder') }}" style="min-height:48px"></textarea>
                <button class="btn" type="submit">{!! icon('send', 'icon', 16) !!}</button>
            </form>
        </section>
    </div>
@endsection
