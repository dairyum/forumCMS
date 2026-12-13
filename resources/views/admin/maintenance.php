@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <h1>{{ __('admin.maintenance') }}</h1>
    </div>

    <div class="admin-cards">
        <div class="admin-stat">
            <div class="label">{{ __('admin.views_cache') }}</div>
            <div class="value">{{ format_number($viewsCount) }}</div>
            <div class="small muted">{{ __('admin.compiled_templates') }}</div>
        </div>
        <div class="admin-stat">
            <div class="label">{{ __('admin.app_cache') }}</div>
            <div class="value">{{ format_number($cacheFiles) }}</div>
            <div class="small muted">{{ __('admin.cache_entries') }}</div>
        </div>
        <div class="admin-stat">
            <div class="label">{{ __('admin.storage_used') }}</div>
            <div class="value" style="font-size:1.4rem">{{ format_bytes($uploadsSize) }}</div>
            <div class="small muted">{{ __('admin.uploads') }}</div>
        </div>
        <div class="admin-stat">
            <div class="label">{{ __('admin.queue_status') }}</div>
            <div class="value">{{ format_number($jobs) }}</div>
            <div class="small muted">{{ $failedJobs }} failed</div>
        </div>
    </div>

    <div class="admin-grid">
        <div class="card">
            <div class="card-header"><h2>{{ __('admin.tools') }}</h2></div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:14px">
                <form method="post" action="{{ route('admin.maintenance.cache') }}">
                    @csrf
                    <button class="btn btn-secondary btn-block" type="submit">{!! icon('trash', 'icon', 15) !!} {{ __('admin.clear_cache') }}</button>
                </form>
                <form method="post" action="{{ route('admin.maintenance.mode') }}" data-confirm="{{ __('admin.are_you_sure') }}">
                    @csrf
                    <button class="btn {{ $settings->bool('site.maintenance') ? 'btn-success' : 'btn-danger' }} btn-block" type="submit">
                        {!! icon('wrench', 'icon', 15) !!}
                        {{ $settings->bool('site.maintenance') ? __('admin.disable_maintenance') : __('admin.enable_maintenance') }}
                    </button>
                </form>
                <p class="small muted mb-0">{{ __('admin.maintenance_hint') }}</p>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2>{{ __('admin.scheduled_tasks') }}</h2></div>
            <div class="table-wrap" style="border:0;border-radius:0">
                <table class="table">
                    <thead><tr><th>{{ __('common.name') }}</th><th>Cron</th><th>{{ __('common.status') }}</th></tr></thead>
                    <tbody>
                        @forelse($tasks as $task)
                            <tr>
                                <td>{{ $task['name'] }}</td>
                                <td><code>{{ $task['cron_expression'] }}</code></td>
                                <td><span class="badge {{ (int)$task['is_active'] === 1 ? 'badge-success' : '' }}">{{ (int)$task['is_active'] === 1 ? __('common.active') : __('common.inactive') }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted text-center">{{ __('admin.no_tasks') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
