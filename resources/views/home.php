@extends('layouts.community')

@section('content')
    <div class="community-feed-grid">
        <section class="community-feed" aria-label="{{ __('community.feed.title') }}">
            <div class="community-composer">
                @if($currentUser)
                    <img class="avatar composer-avatar" src="{{ avatar_url($currentUser, 96) }}" alt="">
                @endif
                <button class="composer-trigger" type="button" data-modal-open="community-compose">
                    {{ __('community.say_something') }}
                </button>
            </div>

            <div class="community-feed-tabs">
                <a class="community-feed-tab {{ $feedSort === 'popular' ? 'active' : '' }}" href="{{ route('home', ['feed' => 'popular']) }}">
                    {!! icon('chart', 'icon', 15) !!} {{ __('community.feed.popular') }}
                </a>
                <a class="community-feed-tab {{ $feedSort === 'newest' ? 'active' : '' }}" href="{{ route('home', ['feed' => 'newest']) }}">
                    {!! icon('plus', 'icon', 15) !!} {{ __('community.feed.newest') }}
                </a>
                <a class="community-feed-tab {{ $feedSort === 'recent' ? 'active' : '' }}" href="{{ route('home', ['feed' => 'recent']) }}">
                    {!! icon('activity', 'icon', 15) !!} {{ __('community.feed.recent_activity') }}
                </a>
            </div>

            @forelse($feed as $topic)
                <article class="community-post-card">
                    @if((int)$topic['is_pinned'] === 1)
                        <div class="community-pinned">
                            {!! icon('pin', 'icon', 13) !!} {{ __('community.feed.pinned_post') }}
                        </div>
                    @endif

                    <div class="community-post-body">
                        <div class="community-post-head">
                            <a href="{{ $topic['username'] ? route('profile.show', ['username' => $topic['username']]) : '#' }}">
                                <img class="avatar community-post-avatar" src="{{ avatar_url(['username' => $topic['username'] ?? 'guest', 'display_name' => $topic['display_name'] ?? null, 'avatar_path' => $topic['avatar_path'] ?? null], 96) }}" alt="" loading="lazy">
                            </a>

                            <div class="community-post-author">
                                <div class="author-line">
                                    <a href="{{ $topic['username'] ? route('profile.show', ['username' => $topic['username']]) : '#' }}">{{ $topic['display_name'] ?: ($topic['username'] ?? __('common.guest')) }}</a>
                                    @if(in_array($topic['role_slug'] ?? '', ['superadministrator', 'administrator', 'moderator_global', 'verified'], true))
                                        <span class="verified-badge" title="{{ __('common.verified') }}">{!! icon('check', 'icon', 10) !!}</span>
                                    @endif
                                </div>
                                <div class="post-meta-line">
                                    {{ time_ago($topic['created_at']) }}
                                    <span>·</span>
                                    <a href="{{ route('forum.show', ['slug' => $topic['forum_slug']]) }}">{{ $topic['forum_name'] }}</a>
                                    @if((int)$topic['is_solved'] === 1)
                                        <span class="solved-pill">{{ __('forum.solved') }}</span>
                                    @endif
                                </div>
                            </div>

                            <details class="community-post-menu">
                                <summary aria-label="{{ __('common.options') }}">{!! icon('ellipsis', 'icon', 16) !!}</summary>
                                <div class="community-post-menu-panel">
                                    <button type="button"
                                        data-copy="{{ rtrim((string) config('app.url'), '/') . '/t/' . $topic['id'] . '/' . $topic['slug'] }}"
                                        data-copy-message="{{ __('forum.link_copied') }}">
                                        {!! icon('link', 'icon', 15) !!} {{ __('forum.copy_link') }}
                                    </button>
                                    @auth
                                        <form method="post" action="{{ route('topic.bookmark', ['id' => $topic['id']]) }}">
                                            @csrf
                                            <button type="submit">{!! icon('bookmark', 'icon', 15) !!} {{ __('forum.bookmark') }}</button>
                                        </form>
                                        <form method="post" action="{{ route('topic.mark_read', ['id' => $topic['id']]) }}">
                                            @csrf
                                            <button type="submit">{!! icon('check', 'icon', 15) !!} {{ __('forum.mark_read') }}</button>
                                        </form>
                                    @endauth
                                </div>
                            </details>
                        </div>

                        <a class="community-post-title" href="{{ route('topic.show', ['id' => $topic['id'], 'slug' => $topic['slug']]) }}">
                            {{ $topic['title'] }}
                        </a>

                        <p class="community-post-excerpt">
                            {{ Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['</p>', '</li>', '</h2>', '</h3>', '</blockquote>', '<br>', '<br />'], ' ', (string)($topic['first_post_html'] ?? ''))))), 240) }}
                        </p>

                        <div class="community-post-footer">
                            <div class="community-post-stats">
                                <a class="community-stat-pill" href="{{ route('topic.show', ['id' => $topic['id'], 'slug' => $topic['slug']]) }}#post-{{ $topic['last_post_id'] ?? '' }}" title="{{ __('common.reactions') }}">
                                    {!! icon('heart', 'icon', 15) !!}
                                    <span>{{ format_number((int)$topic['reactions_count']) }}</span>
                                </a>
                                <a class="community-stat-pill" href="{{ route('topic.show', ['id' => $topic['id'], 'slug' => $topic['slug']]) }}" title="{{ __('community.feed.comments') }}">
                                    {!! icon('message', 'icon', 15) !!}
                                    <span>{{ format_number((int)$topic['replies_count']) }}</span>
                                </a>

                                @if(!empty($topic['participants']))
                                    <div class="community-participants" aria-label="{{ __('forum.participants') }}">
                                        @foreach($topic['participants'] as $participant)
                                            <a href="{{ route('profile.show', ['username' => $participant['username']]) }}" title="{{ $participant['display_name'] ?: $participant['username'] }}">
                                                <img class="avatar" src="{{ avatar_url($participant, 48) }}" alt="" loading="lazy">
                                            </a>
                                        @endforeach
                                        @if((int)$topic['posts_count'] > 4)
                                            <span class="participants-more">+{{ (int)$topic['posts_count'] - 4 }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <div class="community-last-comment">
                                @if((int)$topic['replies_count'] > 0)
                                    {{ __('community.feed.last_comment', ['time' => time_ago($topic['last_post_at'])]) }}
                                @else
                                    {{ __('community.feed.no_comments') }}
                                @endif
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="community-empty">
                    {!! icon('message', 'icon', 42) !!}
                    <h2>{{ __('community.feed.empty_title') }}</h2>
                    <p>{{ __('community.feed.empty_text') }}</p>
                    <button class="community-primary-btn" type="button" data-modal-open="community-compose">{{ __('community.start_discussion') }}</button>
                </div>
            @endforelse
        </section>

        <aside class="community-rail" aria-label="{{ __('community.feed.sidebar') }}">
            <div class="spark-card">
                <div class="spark-brand">
                    {!! icon('sparkles', 'icon', 18) !!}<span>Spark</span>
                </div>
                <h2>{{ $promptQuestion }}</h2>
                <div class="spark-avatar-stack">
                    @foreach(array_slice($onlineUsers, 0, 6) as $member)
                        <img class="avatar" src="{{ avatar_url($member, 48) }}" alt="{{ $member['display_name'] ?: $member['username'] }}" loading="lazy">
                    @endforeach
                    @if(count($onlineUsers) > 6)
                        <span class="spark-more">+{{ count($onlineUsers) - 6 }}</span>
                    @endif
                </div>
                <div class="spark-meta">
                    <span>{!! icon('message', 'icon', 14) !!} {{ __('community.spark.answers', ['count' => format_number((int)$stats['posts'])]) }}</span>
                    <span>{!! icon('users', 'icon', 14) !!} {{ __('community.spark.online', ['count' => count($onlineUsers)]) }}</span>
                </div>
                <a class="spark-cta" href="{{ $promptUrl }}">
                    {{ __('community.spark.cta') }}
                </a>
            </div>

            <div class="community-rail-card">
                <div class="rail-card-head">
                    <h2>{{ __('nav.members') }}</h2>
                    <a href="{{ route('members.index') }}">{{ __('community.view_all') }}</a>
                </div>
                <div class="rail-members">
                    @foreach(array_slice($onlineUsers, 0, 5) as $member)
                        <a class="rail-member" href="{{ route('profile.show', ['username' => $member['username']]) }}">
                            <img class="avatar" src="{{ avatar_url($member, 64) }}" alt="" loading="lazy">
                            <span>
                                <strong>{{ $member['display_name'] ?: $member['username'] }}</strong>
                                <small>{{ role_label($member['role_slug'] ?? null, $member['role_name'] ?? null) }}</small>
                            </span>
                            <span class="rail-member-dot" aria-hidden="true"></span>
                        </a>
                    @endforeach
                </div>
                @if($onlineUsers === [])
                    <p class="rail-empty">{{ __('community.feed.no_members') }}</p>
                @endif
            </div>

            <div class="community-rail-card community-stats-card">
                <div class="rail-card-head"><h2>{{ __('common.statistics') }}</h2></div>
                <div class="rail-stats">
                    <div><strong>{{ format_number((int)$stats['members']) }}</strong><span>{{ __('nav.members') }}</span></div>
                    <div><strong>{{ format_number((int)$stats['topics']) }}</strong><span>{{ __('common.topics') }}</span></div>
                    <div><strong>{{ format_number((int)$stats['posts']) }}</strong><span>{{ __('common.posts') }}</span></div>
                </div>
            </div>
        </aside>
    </div>

    <div class="community-modal" id="community-compose" hidden role="dialog" aria-modal="true" aria-labelledby="community-compose-title">
        <div class="community-modal-backdrop" data-modal-close></div>
        <div class="community-modal-panel">
            <div class="community-modal-head">
                <div>
                    <h2 id="community-compose-title">{{ __('community.start_discussion') }}</h2>
                    <p>{{ __('community.choose_channel') }}</p>
                </div>
                <button class="community-modal-close" type="button" data-modal-close aria-label="{{ __('common.close') }}">{!! icon('x', 'icon', 14) !!}</button>
            </div>

            @if($writableForums !== [])
                <div class="community-channel-picker">
                    @foreach($writableForums as $writable)
                        <a class="community-channel-choice" href="{{ route('topic.create', ['slug' => $writable['slug']]) }}">
                            <span class="choice-icon">{!! fa_icon($writable['icon'] ?? null, 15, 'fa-solid fa-comments') !!}</span>
                            <span class="choice-text">
                                <strong>{{ $writable['name'] }}</strong>
                                <small>{{ Str::limit((string)$writable['description'], 80) }}</small>
                            </span>
                            {!! icon('chevron-right', 'icon', 16) !!}
                        </a>
                    @endforeach
                </div>
            @elseif(!$currentUser)
                <div class="community-modal-cta">
                    <p>{{ __('community.feed.login_to_post') }}</p>
                    <a class="community-primary-btn" href="{{ route('login') }}">{{ __('nav.login') }}</a>
                    @if(setting('site.registration_enabled', true))
                        <a class="community-secondary-btn" href="{{ route('register') }}">{{ __('nav.register') }}</a>
                    @endif
                </div>
            @else
                <div class="community-modal-cta">
                    <p>{{ __('auth.verify_prompt') }}</p>
                    <form method="post" action="{{ route('verify.resend') }}">
                        @csrf
                        <button class="community-primary-btn" type="submit">{{ __('auth.resend_verification') }}</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection
