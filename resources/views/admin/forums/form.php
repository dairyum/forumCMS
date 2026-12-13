@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <h1>{{ $forum ? __('admin.edit') . ': ' . $forum['name'] : __('admin.create_forum') }}</h1>
        <a class="btn btn-secondary btn-sm" href="{{ route('admin.forums') }}">{{ __('common.back') }}</a>
    </div>

    <form method="post" action="{{ $forum ? route('admin.forums.update', ['id' => $forum['id']]) : route('admin.forums.store') }}">
        @csrf
        <div class="admin-grid">
            <div>
                <div class="card mb-4">
                    <div class="card-header"><h2>{{ __('admin.general') }}</h2></div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="name">{{ __('common.name') }}</label>
                                <input class="input" type="text" id="name" name="name" value="{{ old('name', $forum['name'] ?? '') }}" required maxlength="150">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="slug">{{ __('admin.slug') }}</label>
                                <input class="input" type="text" id="slug" name="slug" value="{{ old('slug', $forum['slug'] ?? '') }}" maxlength="180">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="description">{{ __('admin.description') }}</label>
                            <textarea class="textarea" id="description" name="description" rows="3" maxlength="1000">{{ old('description', $forum['description'] ?? '') }}</textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="category_id">{{ __('admin.category') }}</label>
                                <select class="select" id="category_id" name="category_id" required>
                                    @foreach($categories as $category)
                                        <option value="{{ $category['id'] }}" @selected((int)old('category_id', $forum['category_id'] ?? 0) === (int)$category['id'])>{{ $category['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="parent_id">{{ __('admin.parent') }}</label>
                                <select class="select" id="parent_id" name="parent_id">
                                    <option value="">{{ __('common.none') }}</option>
                                    @foreach($forums as $parent)
                                        <option value="{{ $parent['id'] }}" @selected((int)old('parent_id', $forum['parent_id'] ?? 0) === (int)$parent['id'])>{{ $parent['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="type">{{ __('common.type') ?? 'Type' }}</label>
                                <select class="select" id="type" name="type">
                                    @foreach(['discussion','qa','support','suggestions','announcements','link','resources','private'] as $type)
                                        <option value="{{ $type }}" @selected(($forum['type'] ?? 'discussion') === $type)>{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="link_url">{{ __('admin.forum') }} URL (link)</label>
                                <input class="input" type="url" id="link_url" name="link_url" value="{{ old('link_url', $forum['link_url'] ?? '') }}" maxlength="500">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="icon">{{ __('common.icon') ?? 'Icon' }}</label>
                                <input class="input" type="text" id="icon" name="icon" value="{{ old('icon', $forum['icon'] ?? '') }}" maxlength="100" placeholder="fa-solid fa-comments">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="color">{{ __('admin.role_color') }}</label>
                                <input class="input" type="text" id="color" name="color" value="{{ old('color', $forum['color'] ?? '') }}" maxlength="20" placeholder="#6366f1">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="position">{{ __('admin.position') }}</label>
                                <input class="input" type="number" id="position" name="position" value="{{ old('position', $forum['position'] ?? 0) }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="rules">{{ __('admin.content') }}</label>
                            <textarea class="textarea" id="rules" name="rules" rows="4" maxlength="20000">{{ old('rules', $forum['rules'] ?? '') }}</textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="password">{{ __('common.password') }} ({{ __('common.optional') }})</label>
                            <input class="input" type="password" id="password" name="password" maxlength="255" autocomplete="new-password">
                            @if($forum && $forum['password_hash'])
                                <label class="checkbox mt-2"><input type="checkbox" name="remove_password" value="1"> <span>{{ __('admin.remove_password') }}</span></label>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <div class="card mb-4">
                    <div class="card-header"><h2>{{ __('admin.options') }}</h2></div>
                    <div class="card-body">
                        <label class="checkbox mb-2"><input type="checkbox" name="is_visible" value="1" @checked((int)old('is_visible', $forum['is_visible'] ?? 1) === 1)> <span>{{ __('admin.visible') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="is_private" value="1" @checked((int)old('is_private', $forum['is_private'] ?? 0) === 1)> <span>{{ __('admin.private') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="is_read_only" value="1" @checked((int)old('is_read_only', $forum['is_read_only'] ?? 0) === 1)> <span>{{ __('admin.read_only') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="is_archived" value="1" @checked((int)old('is_archived', $forum['is_archived'] ?? 0) === 1)> <span>{{ __('admin.archived') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="require_approval" value="1" @checked((int)old('require_approval', $forum['require_approval'] ?? 0) === 1)> <span>{{ __('admin.require_approval') }}</span></label>
                    </div>
                </div>

                <button class="btn btn-block" type="submit">{{ __('admin.forums') ? __('common.save_changes') : __('common.create') }}</button>
            </div>
        </div>
    </form>
@endsection
