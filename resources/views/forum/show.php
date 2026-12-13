@extends('layouts.community')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="flex items-center gap-2">
                <span class="forum-icon" aria-hidden="true">{!! fa_icon($forum['icon'] ?? null, 20, 'fa-solid fa-comments') !!}</span>
                {{ $forum['name'] }}
            </h1>
            <p class="subtitle">{{ $forum['description'] }}</p>
        </div>
        @if($canCreate && (int)$forum['is_read_only'] === 0 && (int)$forum['is_archived'] === 0)
            <a class="btn" href="{{ route('topic.create', ['slug' => $forum['slug']]) }}">{!! icon('plus', 'icon', 18) !!} {{ __('forum.new_topic') }}</a>
        @endif
    </div>

    @if(!empty($subforums))
        <div class="card mb-4">
            <div class="card-body">
                <div class="section-title mt-0"><h2>{{ __('forum.subforums') }}</h2></div>
                <div class="subforums">
                    @foreach($subforums as $subforum)
                        <a class="subforum-link" href="{{ route('forum.show', ['slug' => $subforum['slug']]) }}">{{ $subforum['name'] }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @if((int)$forum['is_read_only'] === 1)
        <div class="alert alert-info">{!! icon('lock', 'icon', 16) !!} {{ __('forum.read_only') }}</div>
    @endif
    @if((int)$forum['is_archived'] === 1)
        <div class="alert alert-warning">{!! icon('archive', 'icon', 16) !!} {{ __('forum.archived') }}</div>
    @endif

    <div class="topic-toolbar card mb-3" style="border-radius: var(--radius);">
        <strong class="small">{{ __('forum.topics') }}:</strong>
        <a class="badge {{ request()?->query('sort', 'latest') === 'latest' ? 'badge-primary' : '' }}" href="{{ route('forum.show', ['slug' => $forum['slug'], 'sort' => 'latest']) }}">{{ __('forum.sort_latest') }}</a>
        <a class="badge {{ request()?->query('sort') === 'popular' ? 'badge-primary' : '' }}" href="{{ route('forum.show', ['slug' => $forum['slug'], 'sort' => 'popular']) }}">{{ __('forum.sort_popular') }}</a>
        <a class="badge {{ request()?->query('sort') === 'replies' ? 'badge-primary' : '' }}" href="{{ route('forum.show', ['slug' => $forum['slug'], 'sort' => 'replies']) }}">{{ __('forum.sort_replies') }}</a>
        <a class="badge {{ request()?->query('filter') === 'unanswered' ? 'badge-primary' : '' }}" href="{{ route('forum.show', ['slug' => $forum['slug'], 'filter' => 'unanswered']) }}">{{ __('forum.filter_unanswered') }}</a>

        @if(!empty($prefixes))
            <form method="get" action="{{ route('forum.show', ['slug' => $forum['slug']]) }}" class="flex items-center gap-1" style="margin-left:auto">
                <label class="sr-only" for="prefix-filter">{{ __('forum.prefix') }}</label>
                <select class="select btn-sm" id="prefix-filter" name="prefix" data-auto-submit style="padding:.3rem .5rem;font-size:.8rem">
                    <option value="">{{ __('forum.no_prefix') }}</option>
                    @foreach($prefixes as $prefix)
                        <option value="{{ $prefix['id'] }}" @selected(request()?->integer('prefix') === (int)$prefix['id'])>{{ $prefix['name'] }}</option>
                    @endforeach
                </select>
            </form>
        @endif

        @auth
            @if($forum['last_post_at'])
                <form method="post" action="{{ route('forum.mark_read', ['slug' => $forum['slug']]) }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">{!! icon('check', 'icon', 15) !!} {{ __('nav.mark_read') }}</button>
                </form>
            @endif
        @endauth
    </div>

    <div class="topic-list">
        @forelse($topics as $topic)
            <div class="topic-row {{ !empty($topic['is_unread']) ? 'is-unread' : '' }}">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        @if(!empty($topic['is_unread']))<span class="unread-dot" aria-label="{{ __('nav.unread') }}"></span>@endif
                        @if((int)$topic['is_pinned'] === 1)<span class="badge badge-warning">{!! icon('pin', 'icon', 12) !!} {{ __('forum.pinned') }}</span>@endif
                        @if(($topic['status'] ?? '') !== 'open')<span class="badge">{!! icon('lock', 'icon', 12) !!} {{ __('forum.closed') }}</span>@endif
                        @if((int)$topic['is_solved'] === 1)<span class="badge badge-success">{!! icon('check', 'icon', 12) !!} {{ __('forum.solved') }}</span>@endif
                        @if(!empty($topic['prefix_name']))
                            <span class="badge" style="background: {{ $topic['prefix_color'] ?: 'var(--surface-3)' }}22;color: {{ $topic['prefix_color'] ?: 'var(--text-soft)' }}">{{ $topic['prefix_name'] }}</span>
                        @endif
                        <a class="topic-title" href="{{ route('topic.show', ['id' => $topic['id'], 'slug' => $topic['slug']]) }}">{{ $topic['title'] }}</a>
                    </div>
                    <div class="topic-meta">
                        <span class="topic-avatar">
                            <img class="avatar avatar-sm" src="{{ avatar_url(['username' => $topic['username'] ?? 'guest', 'display_name' => $topic['display_name'] ?? null, 'avatar_path' => $topic['avatar_path'] ?? null], 32) }}" alt="" loading="lazy">
                            {{ $topic['display_name'] ?: ($topic['username'] ?? __('common.guest')) }}
                        </span>
                        <span>· {{ time_ago($topic['created_at']) }}</span>
                    </div>
                </div>
                <div class="topic-stats">
                    <span>{!! icon('message', 'icon', 15) !!} {{ format_number((int)($topic['real_posts'] ?? $topic['posts_count'])) }}</span>
                    <span>{!! icon('eye', 'icon', 15) !!} {{ format_number((int)$topic['views_count']) }}</span>
                </div>
                <div class="topic-last">
                    @if($topic['last_post_at'])
                        <span>{{ time_ago($topic['last_post_at']) }}</span>
                        <a href="{{ route('topic.show', ['id' => $topic['id'], 'slug' => $topic['slug']]) }}#post-{{ $topic['last_post_id'] }}">
                            {{ $topic['last_post_display_name'] ?: ($topic['last_post_username'] ?? __('common.guest')) }}
                        </a>
                    @else
                        <span class="muted small">—</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="empty-state">
                {!! icon('message', 'icon', 42) !!}
                <h3>{{ __('forum.no_topics') }}</h3>
                @if($canCreate)
                    <a class="btn mt-3" href="{{ route('topic.create', ['slug' => $forum['slug']]) }}">{{ __('forum.new_topic') }}</a>
                @endif
            </div>
        @endforelse
    </div>

    @include('components.pagination')

    @guest
        <div class="card mt-4">
            <div class="card-body flex items-center justify-between gap-4 flex-wrap">
                <p class="mb-0">{{ __('auth.login_required') }}</p>
                <div class="flex gap-2">
                    <a class="btn btn-secondary" href="{{ route('login') }}">{{ __('nav.login') }}</a>
                    @if(setting('site.registration_enabled', true))
                        <a class="btn" href="{{ route('register') }}">{{ __('nav.register') }}</a>
                    @endif
                </div>
            </div>
        </div>
    @endguest
@endsection
