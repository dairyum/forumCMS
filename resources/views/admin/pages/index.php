@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <h1>{{ __('admin.pages') }}</h1>
        <a class="btn" href="{{ route('admin.pages.create') }}">{!! icon('plus', 'icon', 15) !!} {{ __('admin.create_page') }}</a>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('admin.page_title') }}</th><th>{{ __('admin.slug') }}</th><th>{{ __('admin.language') }}</th><th>{{ __('common.status') }}</th><th>{{ __('common.date') }}</th><th></th></tr></thead>
            <tbody>
                @forelse($pages as $page)
                    <tr>
                        <td><strong>{{ $page['title'] }}</strong>@if($page['is_system'])<span class="badge">system</span>@endif</td>
                        <td><code>/pages/{{ $page['slug'] }}</code></td>
                        <td>{{ $page['locale'] ?? '—' }}</td>
                        <td><span class="badge {{ $page['status'] === 'published' ? 'badge-success' : '' }}">{{ $page['status'] }}</span></td>
                        <td class="small muted">{{ format_date($page['updated_at'] ?: $page['created_at'], 'short') }}</td>
                        <td class="flex gap-1">
                            <a class="btn btn-secondary btn-sm" href="{{ route('admin.pages.edit', ['id' => $page['id']]) }}">{{ __('admin.edit') }}</a>
                            <a class="btn btn-ghost btn-sm" href="{{ route('pages.show', ['slug' => $page['slug']]) }}" target="_blank">{!! icon('external', 'icon', 14) !!}</a>
                            @if(!$page['is_system'])
                                <form method="post" action="{{ route('admin.pages.delete', ['id' => $page['id']]) }}" data-confirm="{{ __('admin.destructive_action') }}">
                                    @csrf
                                    <button class="btn btn-ghost btn-sm text-danger" type="submit">{!! icon('trash', 'icon', 14) !!}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted text-center">{{ __('common.no_results') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
