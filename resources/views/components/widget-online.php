@if(!empty($onlineUsers))
<div class="widget">
    <h2 class="widget-title">{!! icon('users', 'icon', 16) !!} {{ __('common.online') }}</h2>
    <div class="widget-body">
        <div class="online-avatars">
            @foreach($onlineUsers as $online)
                <a href="{{ route('profile.show', ['username' => $online['username']]) }}" title="{{ $online['display_name'] ?: $online['username'] }}">
                    <img class="avatar avatar-sm" src="{{ avatar_url($online, 48) }}" alt="{{ $online['display_name'] ?: $online['username'] }}" loading="lazy">
                </a>
            @endforeach
        </div>
        <p class="small muted mt-2 mb-0">{{ __('common.members_count', ['count' => count($onlineUsers)]) }} {{ __('common.online') }}</p>
    </div>
</div>
@endif
