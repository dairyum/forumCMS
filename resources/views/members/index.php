@extends('layouts.community')

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('nav.members') }}</h1>
            <p class="subtitle">{{ __('community.members.directory') }}</p>
        </div>
        <form method="get" action="{{ route('members.index') }}" class="flex gap-2 flex-wrap">
            <input class="input" type="search" name="q" value="{{ $query }}" placeholder="{{ __('community.members.search_members') }}" aria-label="{{ __('nav.search') }}" style="min-width:240px">
            <select class="select" name="sort" data-auto-submit aria-label="{{ __('community.search.sort') }}" style="width:auto">
                <option value="recent" @selected($sort === 'recent')>{{ __('community.members.sort_recent') }}</option>
                <option value="posts" @selected($sort === 'posts')>{{ __('community.members.sort_posts') }}</option>
                <option value="reputation" @selected($sort === 'reputation')>{{ __('community.members.sort_reputation') }}</option>
            </select>
            <button class="btn" type="submit">{{ __('common.search') }}</button>
        </form>
    </div>

    @if($members === [])
        <div class="empty-state card">
            {!! icon('users', 'icon', 42) !!}
            <h3>{{ __('community.members.no_members') }}</h3>
        </div>
    @else
        <div class="member-grid">
            @foreach($members as $member)
                <a class="member-card" href="{{ route('profile.show', ['username' => $member['username']]) }}">
                    <img class="avatar avatar-md" src="{{ avatar_url($member, 96) }}" alt="" loading="lazy">
                    <span>
                        <strong>{{ $member['display_name'] ?: $member['username'] }}</strong>
                        <span class="small muted" style="display:block">@{{ $member['username'] }}</span>
                        <span class="small muted">{{ __('profile.posts') }}: {{ format_number((int)$member['posts']) }} · {{ __('forum.reputation') }}: {{ format_number((int)$member['reputation']) }}</span>
                    </span>
                </a>
            @endforeach
        </div>
        @include('components.pagination')
    @endif
@endsection
