@extends('layouts.community')

@section('content')
    <div class="profile-cover">
        @if(!empty($profile['cover_path']))
            <img src="{{ media_url('covers/' . basename($profile['cover_path'])) }}" alt="">
        @endif
    </div>

    <div class="card" style="overflow:visible">
        <div class="profile-head">
            <img class="avatar avatar-xl" src="{{ avatar_url($profile, 192) }}" alt="{{ $profile['display_name'] ?: $profile['username'] }}">
            <div class="profile-title">
                <h1>
                    {{ $profile['display_name'] ?: $profile['username'] }}
                    @if($profile['is_online'])<span class="badge badge-success">{{ __('profile.online_status') }}</span>@endif
                </h1>
                <p>@{{ $profile['username'] }}
                    @if(!empty($profile['role_name']))
                        · <span class="role-badge" style="color: {{ $profile['role_color'] ?: 'var(--muted)' }}">{{ role_label($profile['role_slug'] ?? null, $profile['role_name'] ?? null) }}</span>
                    @endif
                </p>
                <p class="small">{{ __('profile.member_since') }} {{ format_date($profile['created_at'], 'medium') }}</p>
            </div>
            <div class="profile-actions">
                @if($isSelf)
                    <a class="btn btn-secondary" href="{{ route('settings.index') }}">{!! icon('settings', 'icon', 16) !!} {{ __('profile.account_settings') }}</a>
                    <a class="btn" href="{{ route('settings.index') }}#profile">{!! icon('edit', 'icon', 16) !!} {{ __('profile.edit_profile') }}</a>
                @else
                    @if($currentUser && can('conversation.use'))
                        <a class="btn btn-secondary" href="{{ route('conversations.create', ['to' => $profile['username']]) }}">{!! icon('mail', 'icon', 16) !!} {{ __('profile.message') }}</a>
                    @endif
                    @auth
                        <form method="post" action="{{ route('profile.follow', ['username' => $profile['username']]) }}">
                            @csrf
                            <button class="btn {{ $isFollowing ? 'btn-secondary' : '' }}" type="submit">{!! icon('users', 'icon', 16) !!} {{ $isFollowing ? __('profile.unfollow') : __('profile.follow') }}</button>
                        </form>
                        <form method="post" action="{{ route('profile.block', ['username' => $profile['username']]) }}" data-confirm="{{ __('admin.are_you_sure') }}">
                            @csrf
                            <button class="btn btn-ghost" type="submit">{!! icon('shield', 'icon', 16) !!} {{ $isBlocked ? __('profile.unblock') : __('profile.block') }}</button>
                        </form>
                    @endauth
                @endif
            </div>
        </div>

        <div class="profile-stats">
            <div class="profile-stat"><strong>{{ format_number((int)($profile['posts_count'] ?? 0)) }}</strong><span>{{ __('profile.posts') }}</span></div>
            <div class="profile-stat"><strong>{{ format_number((int)($profile['topics_count'] ?? 0)) }}</strong><span>{{ __('profile.topics') }}</span></div>
            <div class="profile-stat"><strong>{{ format_number((int)($profile['reactions_received'] ?? 0)) }}</strong><span>{{ __('profile.reactions_received') }}</span></div>
            <div class="profile-stat"><strong>{{ format_number((int)($profile['solutions'] ?? 0)) }}</strong><span>{{ __('profile.solutions') }}</span></div>
            <div class="profile-stat"><strong>{{ format_number((int)($profile['followers_count'] ?? 0)) }}</strong><span>{{ __('profile.followers') }}</span></div>
            <div class="profile-stat"><strong>{{ format_number((int)($profile['following_count'] ?? 0)) }}</strong><span>{{ __('profile.following') }}</span></div>
            <div class="profile-stat"><strong>{{ format_number((int)$profile['reputation']) }}</strong><span>{{ __('forum.reputation') }}</span></div>
        </div>
    </div>

    <div class="profile-grid">
        <div class="main-col">
            <div class="card mb-4">
                <div class="card-header"><h2>{{ __('profile.about') }}</h2></div>
                <div class="card-body">
                    @if(!empty($profile['profile_bio']))
                        <div class="post-content">{!! nl2br(e($profile['profile_bio'])) !!}</div>
                    @else
                        <p class="muted mb-0">{{ __('profile.no_activity') }}</p>
                    @endif

                    <div class="flex gap-4 flex-wrap small mt-3">
                        @if(!empty($profile['location']))
                            <span>{!! icon('globe', 'icon', 15) !!} {{ $profile['location'] }}</span>
                        @endif
                        @if(!empty($profile['website']))
                            <span>{!! icon('link', 'icon', 15) !!} <a href="{{ $profile['website'] }}" target="_blank" rel="noopener noreferrer nofollow">{{ parse_url($profile['website'], PHP_URL_HOST) ?: $profile['website'] }}</a></span>
                        @endif
                        @if(!empty($profile['last_seen_at']))
                            <span>{!! icon('activity', 'icon', 15) !!} {{ __('profile.last_seen') }}: {{ time_ago($profile['last_seen_at']) }}</span>
                        @endif
                    </div>

                    @if(!empty($profile['signature']))
                        <div class="divider"></div>
                        <div class="small muted">{!! nl2br(e($profile['signature'])) !!}</div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2>{{ __('profile.recent_activity') }}</h2></div>
                <div class="card-body">
                    @forelse($latestPosts as $post)
                        <div class="result-item">
                            <a href="{{ route('topic.show', ['id' => $post['topic_id'], 'slug' => $post['slug']]) }}#post-{{ $post['id'] }}"><strong>{{ $post['title'] }}</strong></a>
                            <p class="small muted mt-1 mb-0">{{ Str::limit(strip_tags($post['content']), 160) }} · {{ time_ago($post['created_at']) }}</p>
                        </div>
                    @empty
                        <p class="muted mb-0">{{ __('profile.no_activity') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <aside class="sidebar">
            @if(!empty($badges))
                <div class="widget">
                    <h2 class="widget-title">{!! icon('gift', 'icon', 16) !!} {{ __('profile.badges') }}</h2>
                    <div class="widget-body flex gap-2 flex-wrap">
                        @foreach($badges as $badge)
                            <span class="badge" style="background: {{ $badge['color'] ?: 'var(--surface-3)' }}22;color: {{ $badge['color'] ?: 'var(--text-soft)' }}" title="{{ $badge['description'] }}">{!! fa_icon($badge['icon'] ?? null, 13, 'fa-solid fa-award') !!} {{ $badge['name'] }}</span>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="widget">
                <h2 class="widget-title">{!! icon('chart', 'icon', 16) !!} {{ __('profile.stats') }}</h2>
                <div class="widget-body">
                    <p class="small mb-1"><strong>{{ __('forum.reputation') }}:</strong> {{ format_number((int)$profile['reputation']) }} {{ __('profile.reputation_points') }}</p>
                    <p class="small mb-1"><strong>{{ __('profile.followers') }}:</strong> {{ format_number((int)($profile['followers_count'] ?? 0)) }}</p>
                    <p class="small mb-0"><strong>{{ __('profile.following') }}:</strong> {{ format_number((int)($profile['following_count'] ?? 0)) }}</p>
                </div>
            </div>
        </aside>
    </div>
@endsection
