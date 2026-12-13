@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <h1>{{ __('admin.forums') }}</h1>
        <a class="btn" href="{{ route('admin.forums.create') }}">{!! icon('plus', 'icon', 15) !!} {{ __('admin.create_forum') }}</a>
    </div>

    <div class="admin-grid">
        <div>
            <div class="card mb-4">
                <div class="card-header"><h2>{{ __('admin.forums') }}</h2></div>
                <div class="table-wrap" style="border:0;border-radius:0">
                    <table class="table">
                        <thead><tr><th>{{ __('admin.forum') }}</th><th>{{ __('admin.category') }}</th><th>{{ __('admin.topics') }}</th><th>{{ __('admin.posts') }}</th><th>{{ __('admin.position') }}</th><th></th></tr></thead>
                        <tbody>
                            @foreach($forums as $forum)
                                <tr>
                                    <td>
                                        <strong>{!! fa_icon($forum['icon'] ?? null, 14, 'fa-solid fa-comments') !!} {{ $forum['name'] }}</strong>
                                        <div class="small muted">/f/{{ $forum['slug'] }} @if(!(int)$forum['is_visible']) · <span class="badge">{{ __('common.inactive') }}</span>@endif</div>
                                    </td>
                                    <td class="small">{{ $forum['category_name'] }}</td>
                                    <td>{{ format_number((int)$forum['topics_count']) }}</td>
                                    <td>{{ format_number((int)$forum['posts_count']) }}</td>
                                    <td>{{ (int)$forum['position'] }}</td>
                                    <td class="flex gap-1">
                                        <a class="btn btn-secondary btn-sm" href="{{ route('admin.forums.edit', ['id' => $forum['id']]) }}">{{ __('admin.edit') }}</a>
                                        <form method="post" action="{{ route('admin.forums.delete', ['id' => $forum['id']]) }}" data-confirm="{{ __('admin.destructive_action') }}">
                                            @csrf
                                            <button class="btn btn-ghost btn-sm text-danger" type="submit">{!! icon('trash', 'icon', 14) !!}</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card-header"><h2>{{ __('admin.categories') }}</h2></div>
                <div class="card-body">
                    @foreach($categories as $category)
                        <details style="border-bottom:1px solid var(--border);padding:8px 0">
                            <summary>
                                <strong>{{ $category['name'] }}</strong>
                                <span class="small muted">({{ $category['slug'] }})</span>
                            </summary>
                            <form class="mt-2" method="post" action="{{ route('admin.categories.update', ['id' => $category['id']]) }}">
                                @csrf
                                <div class="form-group">
                                    <label class="form-label" for="cat-name-{{ $category['id'] }}">{{ __('common.name') }}</label>
                                    <input class="input" type="text" id="cat-name-{{ $category['id'] }}" name="name" value="{{ $category['name'] }}" required maxlength="120">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="cat-slug-{{ $category['id'] }}">{{ __('admin.slug') }}</label>
                                    <input class="input" type="text" id="cat-slug-{{ $category['id'] }}" name="slug" value="{{ $category['slug'] }}" maxlength="150">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="cat-position-{{ $category['id'] }}">{{ __('admin.position') }}</label>
                                    <input class="input" type="number" id="cat-position-{{ $category['id'] }}" name="position" value="{{ $category['position'] }}">
                                </div>
                                <label class="checkbox mb-2"><input type="checkbox" name="is_visible" value="1" @checked((int)$category['is_visible'] === 1)> <span>{{ __('admin.visible') }}</span></label>
                                <div class="flex gap-2">
                                    <button class="btn btn-sm" type="submit">{{ __('common.save') }}</button>
                                </div>
                            </form>
                            <form class="mt-2" method="post" action="{{ route('admin.categories.delete', ['id' => $category['id']]) }}" data-confirm="{{ __('admin.destructive_action') }}">
                                @csrf
                                <button class="btn btn-ghost btn-sm text-danger" type="submit">{{ __('common.delete') }}</button>
                            </form>
                        </details>
                    @endforeach

                    <details class="mt-3">
                        <summary class="btn btn-secondary btn-sm">{{ __('admin.create_category') }}</summary>
                        <form class="mt-3" method="post" action="{{ route('admin.categories.store') }}">
                            @csrf
                            <div class="form-group">
                                <label class="form-label" for="new-cat-name">{{ __('common.name') }}</label>
                                <input class="input" type="text" id="new-cat-name" name="name" required maxlength="120">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="new-cat-slug">{{ __('admin.slug') }}</label>
                                <input class="input" type="text" id="new-cat-slug" name="slug" maxlength="150">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="new-cat-position">{{ __('admin.position') }}</label>
                                <input class="input" type="number" id="new-cat-position" name="position" value="0">
                            </div>
                            <button class="btn btn-sm" type="submit">{{ __('common.create') }}</button>
                        </form>
                    </details>
                </div>
            </div>
        </div>
    </div>
@endsection
