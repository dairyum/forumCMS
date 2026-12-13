@extends('layouts.community')

@section('content')
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">{{ __('nav.home') }}</a>
        <span class="sep" aria-hidden="true">/</span>
        <a href="{{ route('forum.show', ['slug' => $topic['forum_slug']]) }}">{{ $topic['forum_name'] }}</a>
        <span class="sep" aria-hidden="true">/</span>
        <span aria-current="page">{{ Str::limit($topic['title'], 60) }}</span>
    </nav>

    <div class="layout-grid">
        <div class="main-col">
            <header class="topic-heading">
                <h1>
                    @if((int)$topic['is_pinned'] === 1)<span class="badge badge-warning">{!! icon('pin', 'icon', 13) !!} {{ __('forum.pinned') }}</span>@endif
                    @if(!empty($topic['prefix_name']))<span class="badge" style="background: {{ $topic['prefix_color'] ?: 'var(--surface-3)' }}22;color: {{ $topic['prefix_color'] ?: 'var(--text-soft)' }}">{{ $topic['prefix_name'] }}</span>@endif
                    {{ $topic['title'] }}
                </h1>
                <div class="topic-submeta">
                    <span>{{ __('forum.started_by') }}
                        <a href="{{ route('profile.show', ['username' => $topic['username'] ?? '']) }}">{{ $topic['display_name'] ?: ($topic['username'] ?? __('common.guest')) }}</a>
                    </span>
                    <span>· {{ format_date($topic['created_at'], 'medium') }}</span>
                    <span>· {!! icon('message', 'icon', 14) !!} {{ __('common.replies') }}: {{ format_number(max(0, (int)$topic['posts_count'] - 1)) }}</span>
                    <span>· {!! icon('eye', 'icon', 14) !!} {{ format_number((int)$topic['views_count']) }}</span>
                    @if((int)$topic['is_solved'] === 1)<span class="badge badge-success">{!! icon('check', 'icon', 12) !!} {{ __('forum.solved') }}</span>@endif
                    @if(($topic['status'] ?? 'open') !== 'open')<span class="badge">{!! icon('lock', 'icon', 12) !!} {{ __('forum.locked') }}</span>@endif
                </div>

                <div class="flex items-center gap-2 flex-wrap mt-3">
                    @auth
                        <form method="post" action="{{ route('topic.subscribe', ['id' => $topic['id']]) }}">
                            @csrf
                            <button class="btn btn-secondary btn-sm" type="submit">{!! icon('bell', 'icon', 15) !!} {{ $isSubscribed ? __('forum.unsubscribe') : __('forum.subscribe') }}</button>
                        </form>
                        <form method="post" action="{{ route('topic.bookmark', ['id' => $topic['id']]) }}">
                            @csrf
                            <button class="btn btn-secondary btn-sm" type="submit">{!! icon('bookmark', 'icon', 15) !!} {{ $isBookmarked ? __('forum.unbookmark') : __('forum.bookmark') }}</button>
                        </form>
                        <form method="post" action="{{ route('topic.mark_read', ['id' => $topic['id']]) }}">
                            @csrf
                            <button class="btn btn-ghost btn-sm" type="submit">{!! icon('check', 'icon', 15) !!} {{ __('forum.mark_read') }}</button>
                        </form>
                    @endauth
                    @if($canEdit)
                        <a class="btn btn-secondary btn-sm" href="{{ route('topic.edit', ['id' => $topic['id']]) }}">{!! icon('edit', 'icon', 15) !!} {{ __('forum.edit_topic') }}</a>
                    @endif
                    @if((int)$topic['is_private'] === 0)
                        <button class="btn btn-ghost btn-sm" type="button" data-share="{{ url('/t/' . $topic['id'] . '/' . $topic['slug']) }}" data-share-title="{{ $topic['title'] }}">{!! icon('share', 'icon', 15) !!} {{ __('forum.share') }}</button>
                    @endif
                </div>
            </header>

            @if($poll)
                <section class="card mb-4" aria-labelledby="poll-question">
                    <div class="card-header">
                        <h2 id="poll-question">{!! icon('chart', 'icon', 17) !!} {{ $poll['question'] }}</h2>
                        <span class="badge">{{ format_number((int)$poll['total_votes']) }} {{ __('forum.votes') }}</span>
                    </div>
                    <div class="card-body">
                        @if($poll['closes_at'])
                            <p class="small muted">
                                @if(strtotime($poll['closes_at'] . ' UTC') < time())
                                    {{ __('forum.poll_closed') }}
                                @else
                                    {{ __('forum.poll_closes') }}: {{ format_date($poll['closes_at'], 'short') }}
                                @endif
                            </p>
                        @endif


                        @if($canVote)
                            <form method="post" action="{{ route('topic.vote', ['id' => $topic['id']]) }}">
                                @csrf
                                <div class="flex flex-column gap-2" style="flex-direction:column">
                                    @foreach($poll['options'] as $option)
                                        <label class="checkbox">
                                            <input type="{{ (int)$poll['is_multiple'] === 1 ? 'checkbox' : 'radio' }}" name="options[]" value="{{ $option['id'] }}" @checked(in_array((int)$option['id'], $poll['my_votes'], true))>
                                            <span>{{ $option['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <button class="btn btn-sm mt-3" type="submit">{{ __('forum.vote') }}</button>
                            </form>
                        @endif

                        @if($showResults)
                            <div class="mt-3" role="group" aria-label="{{ __('forum.view_results') }}">
                                @foreach($poll['options'] as $option)
                                    <div class="mb-2">
                                        <div class="flex justify-between small">
                                            <span>{{ $option['label'] }}</span>
                                            <span class="muted">{{ format_number((int)$option['votes_count']) }} · {{ $poll['total_votes'] > 0 ? round((int)$option['votes_count'] * 100 / (int)$poll['total_votes']) : 0 }}%</span>
                                        </div>
                                        <div style="height:8px;border-radius:999px;background:var(--surface-3);overflow:hidden;margin-top:4px">
                                            <div style="height:100%;width: {{ $poll['total_votes'] > 0 ? round((int)$option['votes_count'] * 100 / (int)$poll['total_votes']) : 0 }}%;background:var(--primary)"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            <div class="card mb-4">
                @foreach($posts as $post)

                    <article class="post {{ $post['is_solution'] ? 'solution' : '' }}" id="post-{{ $post['id'] }}" data-author="{{ $post['display_name'] ?: ($post['username'] ?? __('common.guest')) }}">
                        <aside class="post-side">
                            <a href="{{ $post['username'] ? route('profile.show', ['username' => $post['username']]) : '#' }}">
                                <img class="avatar" src="{{ avatar_url(['username' => $post['username'] ?? 'guest', 'display_name' => $post['display_name'] ?? null, 'avatar_path' => $post['avatar_path'] ?? null], 128) }}" alt="" loading="lazy">
                            </a>
                            <div>
                                <a class="post-author" href="{{ $post['username'] ? route('profile.show', ['username' => $post['username']]) : '#' }}">{{ $post['display_name'] ?: ($post['username'] ?? __('common.guest')) }}</a>
                                @if(!empty($post['role_name']))
                                    <div><span class="role-badge" style="color: {{ $post['role_color'] ?: 'var(--muted)' }}">{{ role_label($post['role_slug'] ?? null, $post['role_name'] ?? null) }}</span></div>
                                @endif
                            </div>
                            <div class="post-author-meta">
                                {{ __('common.joined') }}: {{ format_date($post['user_joined'] ?? null, 'short') }}<br>
                                {{ __('common.posts') }}: {{ format_number((int)($post['user_posts'] ?? 0)) }}<br>
                                {{ __('forum.reputation') }}: {{ format_number((int)($post['reputation'] ?? 0)) }}
                            </div>
                        </aside>

                        <div class="post-body">
                            <div class="post-header">
                                <span class="post-date">
                                    {!! icon('calendar', 'icon', 14) !!}
                                    <a href="#post-{{ $post['id'] }}">{{ format_date($post['created_at'], 'medium') }}</a>
                                    <span class="muted">#{{ $post['position'] }}</span>
                                    @if($post['is_solution'])<span class="badge badge-success">{!! icon('check', 'icon', 12) !!} {{ __('forum.solution') }}</span>@endif
                                </span>
                                @if($post['edited_at'])
                                    <span class="small muted">{{ __('forum.edited_times', ['count' => (int)$post['edit_count']]) }}</span>
                                @endif
                            </div>

                            <div class="post-content">{!! $post['content'] !!}</div>

                            @if(!empty($post['attachments']))
                                <div class="mt-3">
                                    <strong class="small">{{ __('forum.attachments') }}</strong>
                                    <ul class="small">
                                        @foreach($post['attachments'] as $attachment)
                                            <li>
                                                <a href="{{ route('attachments.download', ['id' => $attachment['id']]) }}">{!! icon('download', 'icon', 14) !!} {{ $attachment['filename'] }}</a>
                                                <span class="muted">({{ round((int)$attachment['size'] / 1024) }} KB · {{ $attachment['download_count'] }} {{ __('common.download') }})</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="post-actions">
                                <div class="reaction-bar">
                                    @foreach($post['reactions'] ?? [] as $reaction)
                                        <span class="badge" title="{{ $reaction['name'] }}">{!! fa_icon($reaction['icon'] ?? null, 13, 'fa-solid fa-thumbs-up') !!} {{ $reaction['total'] }}</span>
                                    @endforeach
                                    <span class="small muted">{{ __('common.reactions') }}: <span data-reaction-total="{{ $post['id'] }}">{{ (int)($post['reactions_count'] ?? 0) }}</span></span>

                                    @if($currentUser)
                                        <details class="reaction-picker">
                                            <summary class="reaction-btn">{!! icon('heart', 'icon', 14) !!} {{ __('forum.react') }}</summary>
                                            <div class="reaction-menu">
                                                @foreach($reactionTypes as $type)
                                                    <button type="button" title="{{ $type['name'] }}"
                                                        data-reaction-action="{{ route('post.react', ['id' => $post['id']]) }}"
                                                        data-reaction-slug="{{ $type['slug'] }}"
                                                        data-reaction-post="{{ $post['id'] }}"
                                                        class="{{ $post['my_reaction'] === $type['slug'] ? 'active' : '' }}">{!! fa_icon($type['icon'] ?? null, 18, 'fa-solid fa-thumbs-up') !!}</button>
                                                @endforeach
                                            </div>
                                        </details>
                                    @endif
                                </div>

                                <span class="flex gap-1 flex-wrap" style="margin-left:auto">
                                    @if($canReply)
                                        <button class="btn btn-ghost btn-sm" type="button" data-quote="{{ $post['id'] }}">{!! icon('quote', 'icon', 14) !!} {{ __('forum.quote') }}</button>
                                    @endif
                                    <button class="btn btn-ghost btn-sm" type="button" data-copy="{{ url('/t/' . $topic['id'] . '/' . $topic['slug']) }}#post-{{ $post['id'] }}" data-copy-message="{{ __('forum.link_copied') }}">{!! icon('link', 'icon', 14) !!}</button>
                                    @if($post['can_edit'])
                                        <a class="btn btn-ghost btn-sm" href="{{ route('topic.edit', ['id' => $topic['id']]) }}#post-{{ $post['id'] }}">{!! icon('edit', 'icon', 14) !!}</a>
                                    @endif
                                </span>
                            </div>

                            @if($post['can_edit'] || $post['can_delete'] || $currentUser)
                                <div class="mt-2 flex gap-2 flex-wrap">
                                    @if($post['can_edit'])
                                        <details class="w-full">
                                            <summary class="small muted">{{ __('forum.edit_post') }}</summary>
                                            <form class="mt-2" method="post" action="{{ route('post.update', ['id' => $post['id']]) }}">
                                                @csrf
                                                <textarea class="textarea" name="content" rows="6" aria-label="{{ __('forum.edit_post') }}">{{ $post['content'] }}</textarea>
                                                <input type="hidden" name="content_format" value="html">
                                                <div class="flex gap-2 mt-2">
                                                    <input class="input" type="text" name="edit_reason" maxlength="255" placeholder="{{ __('forum.reason_for_edit') }}">
                                                    <button class="btn btn-sm" type="submit">{{ __('common.save_changes') }}</button>
                                                </div>
                                            </form>
                                        </details>
                                    @endif
                                    @if($post['can_delete'])
                                        <details>
                                            <summary class="small text-danger">{{ __('forum.delete_post') }}</summary>
                                            <form class="mt-2" method="post" action="{{ route('post.delete', ['id' => $post['id']]) }}" data-confirm="{{ __('admin.destructive_action') }}">
                                                @csrf
                                                <input class="input" type="text" name="reason" maxlength="255" placeholder="{{ __('forum.reason_for_delete') }}">
                                                <button class="btn btn-danger btn-sm mt-2" type="submit">{{ __('common.delete') }}</button>
                                            </form>
                                        </details>
                                    @endif
                                    @if($currentUser && (!$topic['is_solved'] || !$post['is_solution']) && $canModerate)
                                        <form method="post" action="{{ route('topic.solve', ['id' => $topic['id']]) }}">
                                            @csrf
                                            <input type="hidden" name="post_id" value="{{ $post['id'] }}">
                                            <button class="btn btn-ghost btn-sm" type="submit">{!! icon('check', 'icon', 14) !!} {{ __('forum.accept_answer') }}</button>
                                        </form>
                                    @endif
                                    @auth
                                        <details>
                                            <summary class="small text-danger">{{ __('community.report.title') }}</summary>
                                            <form class="mt-2" method="post" action="{{ route('post.report', ['id' => $post['id']]) }}">
                                                @csrf
                                                <select class="select" name="reason" aria-label="{{ __('community.report.reason') }}">
                                                    <option value="spam">{{ __('community.report.reason_spam') }}</option>
                                                    <option value="abuse">{{ __('community.report.reason_abuse') }}</option>
                                                    <option value="illegal">{{ __('community.report.reason_illegal') }}</option>
                                                    <option value="offtopic">{{ __('community.report.reason_offtopic') }}</option>
                                                    <option value="other">{{ __('community.report.reason_other') }}</option>
                                                </select>
                                                <textarea class="textarea mt-2" name="details" rows="2" maxlength="2000" placeholder="{{ __('community.report.details') }}"></textarea>
                                                <button class="btn btn-secondary btn-sm mt-2" type="submit">{{ __('community.report.submit') }}</button>
                                            </form>
                                        </details>
                                    @endauth
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            @include('components.pagination')

            @if($canReply)
                <section class="card mt-4" id="reply">
                    <div class="card-header">
                        <h2>{!! icon('reply', 'icon', 18) !!} {{ __('forum.reply') }}</h2>
                    </div>
                    <div class="card-body">
                        <form method="post" action="{{ route('post.store', ['id' => $topic['id']]) }}" data-autosave-key="reply-{{ $topic['id'] }}" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="parent_id" value="">
                            <textarea class="input textarea js-editor-textarea" name="content" rows="6" required data-placeholder="{{ __('forum.reply_placeholder') }}">{{ old('content', '') }}</textarea>

                            <div class="form-group">
                                <label class="form-label" for="reply-attachments">{{ __('forum.attach_files') }}</label>
                                <input class="input" type="file" id="reply-attachments" name="attachments[]" multiple>
                            </div>
                            <div class="editor-shell">
                                <div class="editor-toolbar" role="toolbar" aria-label="{{ __('forum.editor.write') }}">
                                    <button type="button" data-cmd="bold" title="{{ __('forum.editor.bold') }}"><i class="fa-solid fa-bold fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                                    <button type="button" data-cmd="italic" title="{{ __('forum.editor.italic') }}"><i class="fa-solid fa-italic fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                                    <button type="button" data-cmd="underline" title="{{ __('forum.editor.underline') }}"><i class="fa-solid fa-underline fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                                    <button type="button" data-cmd="strikeThrough" title="{{ __('forum.editor.strike') }}"><i class="fa-solid fa-strikethrough fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                                    <button type="button" data-cmd="formatBlock" data-value="h2" title="{{ __('forum.editor.heading') }}"><i class="fa-solid fa-heading fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                                    <button type="button" data-cmd="insertUnorderedList" title="{{ __('forum.editor.bullet_list') }}"><i class="fa-solid fa-list-ul fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                                    <button type="button" data-cmd="insertOrderedList" title="{{ __('forum.editor.ordered_list') }}"><i class="fa-solid fa-list-ol fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                                    <button type="button" data-cmd="formatBlock" data-value="blockquote" title="{{ __('forum.editor.quote') }}"><i class="fa-solid fa-quote-left fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                                    <button type="button" data-cmd="insertCode" title="{{ __('forum.editor.code') }}"><i class="fa-solid fa-code fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                                    <button type="button" data-cmd="createLink" data-prompt="{{ __('forum.editor.insert_link') }}" title="{{ __('forum.editor.link') }}"><i class="fa-solid fa-link fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                                    <button type="button" data-cmd="insertImage" data-prompt="{{ __('forum.editor.insert_image') }}" title="{{ __('forum.editor.image') }}"><i class="fa-solid fa-image fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                                    <button type="button" data-cmd="insertHr" title="—"><i class="fa-solid fa-minus fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                                    <button type="button" data-preview="{{ route('content.preview') }}" class="ml-auto"><i class="fa-solid fa-eye fa-fw" style="font-size:13px" aria-hidden="true"></i> </button>
                                </div>
                                <div class="editor-area" contenteditable="true" data-editor data-placeholder="{{ __('forum.reply_placeholder') }}" aria-label="{{ __('forum.reply_placeholder') }}" hidden></div>
                                <div class="editor-preview" data-preview-panel></div>
                                <div class="editor-footer">
                                    <span>{{ __('auth.password_requirements') }}</span>
                                    <button class="btn btn-sm" type="submit">{{ __('forum.post_reply') }}</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </section>
            @elseif(!$currentUser)
                <div class="card mt-4">
                    <div class="card-body text-center">
                        <h3>{{ __('auth.login_required') }}</h3>
                        <div class="flex gap-2" style="justify-content:center">
                            <a class="btn" href="{{ route('login') }}">{{ __('nav.login') }}</a>
                            @if(setting('site.registration_enabled', true))
                                <a class="btn btn-secondary" href="{{ route('register') }}">{{ __('nav.register') }}</a>
                            @endif
                        </div>
                    </div>
                </div>
            @elseif(($topic['status'] ?? 'open') !== 'open')
                <div class="alert alert-warning mt-4">{!! icon('lock', 'icon', 16) !!} {{ __('forum.locked_message') }}</div>
            @endif
        </div>

        <aside class="sidebar">
            <div class="widget">
                <h2 class="widget-title">{!! icon('info', 'icon', 16) !!} {{ __('common.details') }}</h2>
                <div class="widget-body small">
                    <p><strong>{{ __('forum.forum') }}:</strong> <a href="{{ route('forum.show', ['slug' => $topic['forum_slug']]) }}">{{ $topic['forum_name'] }}</a></p>
                    <p><strong>{{ __('forum.started_by') }}:</strong> {{ $topic['display_name'] ?: ($topic['username'] ?? __('common.guest')) }}</p>
                    <p><strong>{{ __('common.date') }}:</strong> {{ format_date($topic['created_at'], 'medium') }}</p>
                    <p class="mb-0"><strong>{{ __('common.views') }}:</strong> {{ format_number((int)$topic['views_count']) }}</p>
                </div>
            </div>

            @if(!empty($tags))
                <div class="widget">
                    <h2 class="widget-title">{!! icon('tag', 'icon', 16) !!} {{ __('forum.tags') }}</h2>
                    <div class="widget-body flex gap-1 flex-wrap">
                        @foreach($tags as $tag)
                            <a class="tag" href="{{ route('search.index', ['tag' => $tag['slug']]) }}">{{ $tag['name'] }}</a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if(!empty($related))
                <div class="widget">
                    <h2 class="widget-title">{!! icon('activity', 'icon', 16) !!} {{ __('forum.related_topics') }}</h2>
                    <div class="widget-body">
                        <ul class="widget-list">
                            @foreach($related as $relatedTopic)
                                <li><a href="{{ route('topic.show', ['id' => $relatedTopic['id'], 'slug' => $relatedTopic['slug']]) }}">{{ $relatedTopic['title'] }}</a><span class="meta">{{ $relatedTopic['posts_count'] }} {{ __('common.replies') }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @if((int)$topic['is_private'] === 0)
                <div class="widget">
                    <h2 class="widget-title">{!! icon('share', 'icon', 16) !!} {{ __('forum.share') }}</h2>
                    <div class="widget-body flex gap-2 flex-wrap">

                        <a class="tag" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode((string) config('app.url') . '/t/' . $topic['id'] . '/' . $topic['slug']) }}" target="_blank" rel="noopener noreferrer nofollow">Facebook</a>
                        <a class="tag" href="https://x.com/intent/tweet?url={{ urlencode((string) config('app.url') . '/t/' . $topic['id'] . '/' . $topic['slug']) }}&text={{ urlencode($topic['title']) }}" target="_blank" rel="noopener noreferrer nofollow">X</a>
                        <a class="tag" href="https://wa.me/?text={{ urlencode($topic['title']) }}%20{{ urlencode((string) config('app.url') . '/t/' . $topic['id'] . '/' . $topic['slug']) }}" target="_blank" rel="noopener noreferrer nofollow">WhatsApp</a>
                        <a class="tag" href="https://t.me/share/url?url={{ urlencode((string) config('app.url') . '/t/' . $topic['id'] . '/' . $topic['slug']) }}&text={{ urlencode($topic['title']) }}" target="_blank" rel="noopener noreferrer nofollow">Telegram</a>
                        <a class="tag" href="https://www.reddit.com/submit?url={{ urlencode((string) config('app.url') . '/t/' . $topic['id'] . '/' . $topic['slug']) }}&title={{ urlencode($topic['title']) }}" target="_blank" rel="noopener noreferrer nofollow">Reddit</a>
                        <a class="tag" href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode((string) config('app.url') . '/t/' . $topic['id'] . '/' . $topic['slug']) }}" target="_blank" rel="noopener noreferrer nofollow">LinkedIn</a>
                        <a class="tag" href="mailto:?subject={{ urlencode($topic['title']) }}&body={{ urlencode((string) config('app.url') . '/t/' . $topic['id'] . '/' . $topic['slug']) }}">{{ __('common.email') }}</a>
                        <button class="tag" type="button" data-copy="{{ url('/t/' . $topic['id'] . '/' . $topic['slug']) }}" data-copy-message="{{ __('forum.link_copied') }}">{{ __('forum.copy_link') }}</button>
                    </div>
                </div>
            @endif
        </aside>
    </div>
@endsection
