@extends('layouts.community')

@section('content')
    <div class="search-hero">
        <h1>{{ __('community.search.title') }}</h1>
        <p class="muted">{{ __('community.search.placeholder') }}</p>
        <form class="search-box" method="get" action="{{ route('search.index') }}" role="search">
            <label class="sr-only" for="search-q">{{ __('nav.search') }}</label>
            <input class="input" type="search" id="search-q" name="q" value="{{ $query }}" placeholder="{{ __('community.search.placeholder') }}" autofocus maxlength="120">
            <button class="btn btn-lg" type="submit">{!! icon('search', 'icon', 18) !!} {{ __('common.search') }}</button>
        </form>
    </div>

    @if($query !== '')
        <div class="search-filters">
            <div>
                <label class="form-label" for="filter-author">{{ __('community.search.author') }}</label>
                <input class="input" type="text" id="filter-author" name="author" form="search-filters-form" value="{{ request()?->query('author', '') }}" maxlength="30">
            </div>
            <div>
                <label class="form-label" for="filter-tag">{{ __('community.search.tags') }}</label>
                <input class="input" type="text" id="filter-tag" name="tag" form="search-filters-form" value="{{ request()?->query('tag', '') }}" maxlength="60">
            </div>
            <div>
                <label class="form-label" for="filter-sort">{{ __('community.search.sort') }}</label>
                <select class="select" id="filter-sort" name="sort" form="search-filters-form">
                    <option value="relevance" @selected(request()?->query('sort', 'relevance') === 'relevance')>{{ __('community.search.relevance') }}</option>
                    <option value="latest" @selected(request()?->query('sort') === 'latest')>{{ __('community.search.latest') }}</option>
                    <option value="replies" @selected(request()?->query('sort') === 'replies')>{{ __('community.search.most_replies') }}</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <label class="checkbox"><input type="checkbox" name="solved" value="1" form="search-filters-form" @checked(request()?->boolean('solved'))> <span>{{ __('community.search.solved') }}</span></label>
                <button class="btn btn-secondary" type="submit" form="search-filters-form">{{ __('community.search.filters') }}</button>
            </div>
        </div>
        <form id="search-filters-form" method="get" action="{{ route('search.index') }}">
            <input type="hidden" name="q" value="{{ $query }}">
        </form>
    @endif

    @if($query === '')
        @if(!empty($popularTags))
            <div class="card">
                <div class="card-header"><h2>{{ __('community.search.popular') }}</h2></div>
                <div class="card-body flex gap-2 flex-wrap">
                    @foreach($popularTags as $tag)
                        <a class="tag" href="{{ route('search.index', ['q' => $tag['name']]) }}">{{ $tag['name'] }}</a>
                    @endforeach
                </div>
            </div>
        @endif
    @else
        <h2 class="mb-3">{{ __('community.search.results_for', ['query' => $query]) }}</h2>

        @if($topics === [] && $users === [])
            <div class="card empty-state">
                {!! icon('search', 'icon', 42) !!}
                <h3>{{ __('community.search.no_results') }}</h3>
            </div>
        @else
            @if($users !== [])
                <div class="card mb-4">
                    <div class="card-header"><h2>{{ __('community.search.users') }}</h2></div>
                    <div class="card-body flex gap-3 flex-wrap">
                        @foreach($users as $user)
                            <a class="member-card" href="{{ route('profile.show', ['username' => $user['username']]) }}">
                                <img class="avatar avatar-sm" src="{{ avatar_url($user, 48) }}" alt="">
                                <span><strong>{{ $user['display_name'] ?: $user['username'] }}</strong><span class="small muted" style="display:block">@{{ $user['username'] }}</span></span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header">
                    <h2>{{ __('community.search.results') }}</h2>
                    <span class="badge">{{ __('community.search.results_count', ['count' => count($topics)]) }}</span>
                </div>
                <div class="card-body">
                    @forelse($topics as $topic)
                        <div class="result-item">
                            <a href="{{ route('topic.show', ['id' => $topic['id'], 'slug' => $topic['slug']]) }}"><strong>{{ $topic['title'] }}</strong></a>
                            <div class="small muted mt-1">
                                {{ $topic['forum_name'] }} · {{ __('common.by') }} {{ $topic['display_name'] ?: ($topic['username'] ?? __('common.guest')) }}
                                · {{ time_ago($topic['last_post_at']) }} · {{ format_number((int)$topic['posts_count']) }} {{ __('common.replies') }}
                                @if((int)$topic['is_solved'] === 1) · <span class="badge badge-success">{{ __('forum.solved') }}</span>@endif
                            </div>
                        </div>
                    @empty
                        <p class="muted mb-0">{{ __('community.search.no_results') }}</p>
                    @endforelse
                </div>
            </div>
        @endif
    @endif
@endsection
