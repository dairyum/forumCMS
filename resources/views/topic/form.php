@extends('layouts.community')

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $topic ? __('forum.edit_topic') : __('forum.create_topic_in', ['forum' => $forum['name']]) }}</h1>
            <p class="subtitle">{{ $forum['description'] }}</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="post"
                action="{{ $topic ? route('topic.update', ['id' => $topic['id']]) : route('topic.store', ['slug' => $forum['slug']]) }}"
                data-autosave-key="{{ $topic ? 'edit-topic-' . $topic['id'] : 'new-topic-' . $forum['id'] }}"
                id="topic-form" enctype="multipart/form-data">
                @csrf

                <div class="form-group">
                    <label class="form-label" for="title">{{ __('forum.topic_title') }}</label>
                    <input class="input" type="text" id="title" name="title" maxlength="255" required
                        value="{{ old('title', $topic['title'] ?? request()?->query('title', '')) }}" autofocus>
                </div>

                <div class="form-row">
                    @if(!empty($prefixes))
                        <div class="form-group">
                            <label class="form-label" for="prefix_id">{{ __('forum.prefix') }}</label>
                            <select class="select" id="prefix_id" name="prefix_id">
                                <option value="">{{ __('forum.no_prefix') }}</option>
                                @foreach($prefixes as $prefix)
                                    <option value="{{ $prefix['id'] }}" @selected((int)old('prefix_id', $topic['prefix_id'] ?? 0) === (int)$prefix['id'])>{{ $prefix['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="form-group">
                        <label class="form-label" for="tags">{{ __('forum.tags') }}</label>
                        <input class="input" type="text" id="tags" name="tags" maxlength="300"
                            value="{{ old('tags', isset($tags) ? implode(', ', array_column($tags, 'name')) : '') }}"
                            placeholder="ayuda, tutorial, debate">
                        <p class="form-hint">{{ __('forum.tags_hint') }}</p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">{{ __('forum.topic_content') }}</label>
                    <textarea class="input textarea js-editor-textarea" name="content" rows="12" required data-placeholder="{{ __('forum.topic_content') }}">{{ old('content', $posts[0]['content'] ?? '') }}</textarea>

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
                            <button type="button" data-cmd="insertSpoiler" title="Spoiler"><i class="fa-solid fa-eye-slash fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                            <button type="button" data-cmd="createLink" data-prompt="{{ __('forum.editor.insert_link') }}" title="{{ __('forum.editor.link') }}"><i class="fa-solid fa-link fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                            <button type="button" data-cmd="insertImage" data-prompt="{{ __('forum.editor.insert_image') }}" title="{{ __('forum.editor.image') }}"><i class="fa-solid fa-image fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                            <button type="button" data-cmd="insertHr" title="—"><i class="fa-solid fa-minus fa-fw" style="font-size:14px" aria-hidden="true"></i></button>
                            <button type="button" data-preview="{{ route('content.preview') }}"><i class="fa-solid fa-eye fa-fw" style="font-size:13px" aria-hidden="true"></i> </button>
                        </div>
                        <div class="editor-area" contenteditable="true" data-editor data-placeholder="{{ __('forum.topic_content') }}" aria-label="{{ __('forum.topic_content') }}" hidden></div>
                        <div class="editor-preview" data-preview-panel></div>
                        <div class="editor-footer">
                            <span>{{ __('auth.password_requirements') }}</span>
                        </div>
                    </div>
                    <input type="hidden" name="content_format" value="html">
                </div>

                @if($canPostPoll && !$topic)
                    <fieldset>
                        <legend>{{ __('forum.poll') }}</legend>
                        <label class="checkbox mb-3">
                            <input type="checkbox" name="add_poll" value="1" data-poll-toggle @checked(old('add_poll'))>
                            <span>{{ __('forum.poll') }}</span>
                        </label>
                        <div data-poll-fields hidden>
                            <div class="form-group">
                                <label class="form-label" for="poll_question">{{ __('forum.poll_question') }}</label>
                                <input class="input" type="text" id="poll_question" name="poll_question" maxlength="255" value="{{ old('poll_question') }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="poll_options">{{ __('forum.poll_options') }}</label>
                                <textarea class="textarea" id="poll_options" name="poll_options" rows="4" placeholder="{{ old('poll_options') }}"></textarea>
                            </div>
                            <div class="form-row">
                                <label class="checkbox"><input type="checkbox" name="poll_multiple" value="1"> <span>{{ __('forum.poll_multiple') }}</span></label>
                                <label class="checkbox"><input type="checkbox" name="poll_anonymous" value="1"> <span>{{ __('forum.poll_anonymous') }}</span></label>
                                <label class="checkbox"><input type="checkbox" name="poll_results_before" value="1" checked> <span>{{ __('forum.poll_results_before') }}</span></label>
                                <label class="checkbox"><input type="checkbox" name="poll_allow_change" value="1"> <span>{{ __('forum.poll_allow_change') }}</span></label>
                            </div>
                            <div class="form-group mt-3">
                                <label class="form-label" for="poll_closes_at">{{ __('forum.poll_closes') }}</label>
                                <input class="input" type="datetime-local" id="poll_closes_at" name="poll_closes_at" value="{{ old('poll_closes_at') }}">
                            </div>
                        </div>
                    </fieldset>
                @endif

                <div class="form-group">
                    <label class="form-label" for="attachments">{{ __('forum.attach_files') }}</label>
                    <input class="input" type="file" id="attachments" name="attachments[]" multiple>
                    <p class="form-hint">{{ __('forum.drop_files') }} · {{ round((int)config('security.upload.max_size', 10485760) / 1048576, 1) }} MB</p>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit">{{ $topic ? __('forum.save_changes') : __('forum.post_topic') }}</button>
                    <a class="btn btn-secondary" href="{{ $topic ? route('topic.show', ['id' => $topic['id'], 'slug' => $topic['slug']]) : route('forum.show', ['slug' => $forum['slug']]) }}">{{ __('common.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection
