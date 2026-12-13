@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <h1>{{ $page ? $page['title'] : __('admin.create_page') }}</h1>
        <a class="btn btn-secondary btn-sm" href="{{ route('admin.pages') }}">{{ __('common.back') }}</a>
    </div>

    <form method="post" action="{{ $page ? route('admin.pages.update', ['id' => $page['id']]) : route('admin.pages.store') }}">
        @csrf
        <div class="admin-grid">
            <div>
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="form-group">
                            <label class="form-label" for="title">{{ __('admin.page_title') }}</label>
                            <input class="input" type="text" id="title" name="title" value="{{ old('title', $page['title'] ?? '') }}" required maxlength="255">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="slug">{{ __('admin.slug') }}</label>
                                <input class="input" type="text" id="slug" name="slug" value="{{ old('slug', $page['slug'] ?? '') }}" maxlength="180">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="locale">{{ __('admin.language') }}</label>
                                <select class="select" id="locale" name="locale">
                                    <option value="">{{ __('common.all') }}</option>
                                    <option value="es" @selected(($page['locale'] ?? '') === 'es')>Español</option>
                                    <option value="en" @selected(($page['locale'] ?? '') === 'en')>English</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="content">{{ __('admin.content') }} (HTML)</label>
                            <textarea class="textarea" id="content" name="content" rows="16" required maxlength="200000">{{ old('content', $page['content'] ?? '') }}</textarea>
                            <p class="form-hint">{{ __('admin.page_content_hint') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="form-group">
                            <label class="form-label" for="status">{{ __('common.status') }}</label>
                            <select class="select" id="status" name="status">
                                <option value="published" @selected(($page['status'] ?? 'published') === 'published')>{{ __('admin.publish') }}</option>
                                <option value="draft" @selected(($page['status'] ?? '') === 'draft')>{{ __('admin.draft') }}</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="excerpt">{{ __('admin.description') }}</label>
                            <textarea class="textarea" id="excerpt" name="excerpt" rows="2" maxlength="500">{{ old('excerpt', $page['excerpt'] ?? '') }}</textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="meta_title">{{ __('admin.seo') }}</label>
                            <input class="input" type="text" id="meta_title" name="meta_title" value="{{ old('meta_title', $page['meta_title'] ?? '') }}" maxlength="255" placeholder="Meta title">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="meta_description">{{ __('admin.seo_description') }}</label>
                            <textarea class="textarea" id="meta_description" name="meta_description" rows="2" maxlength="320">{{ old('meta_description', $page['meta_description'] ?? '') }}</textarea>
                        </div>
                        <button class="btn btn-block" type="submit">{{ __('common.save_changes') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
