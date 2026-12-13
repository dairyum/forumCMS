@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <h1>{{ __('admin.audit_log') }}</h1>
        <form method="get" action="{{ route('admin.audit') }}" class="flex gap-2">
            <input class="input" type="search" name="action" value="{{ $action }}" placeholder="{{ __('admin.action') }}">
            <button class="btn btn-secondary" type="submit">{{ __('admin.filter') }}</button>
        </form>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>#</th><th>{{ __('admin.action') }}</th><th>{{ __('admin.user') }}</th><th>{{ __('admin.object') ?? 'Object' }}</th><th>{{ __('admin.ip_address') }}</th><th>{{ __('admin.date') }}</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="small muted">{{ $log['id'] }}</td>
                        <td><strong>{{ $log['action'] }}</strong></td>
                        <td>{{ $log['display_name'] ?: ($log['username'] ?? '—') }}</td>
                        <td class="small muted">{{ $log['object_type'] }} @if($log['object_id']) #{{ $log['object_id'] }}@endif</td>
                        <td class="small muted">{{ $log['ip_address'] }}</td>
                        <td class="small muted">{{ format_date($log['created_at'], 'medium') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted text-center">{{ __('admin.no_logs') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('components.pagination')
@endsection
