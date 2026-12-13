@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <h1>{{ __('admin.reports') }}</h1>
        <div class="flex gap-1">
            @foreach(['open','in_review','resolved','rejected','all'] as $filter)
                <a class="badge {{ $status === $filter ? 'badge-primary' : '' }}" href="{{ route('admin.reports', ['status' => $filter]) }}">{{ $filter }}</a>
            @endforeach
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('admin.report') }}</th><th>{{ __('admin.reported_by') }}</th><th>{{ __('common.status') }}</th><th>{{ __('admin.date') }}</th><th></th></tr></thead>
            <tbody>
                @forelse($reports as $report)
                    <tr>
                        <td>
                            <strong>{{ $report['reason'] }}</strong>
                            <div class="small muted">{{ $report['content_type'] }} #{{ $report['content_id'] }}</div>
                            @if($report['details'])<div class="small">{{ Str::limit($report['details'], 140) }}</div>@endif
                        </td>
                        <td>
                            {{ $report['reporter_display'] ?: ($report['reporter_name'] ?? '—') }}
                            <div class="small muted">{{ time_ago($report['created_at']) }}</div>
                        </td>
                        <td><span class="badge {{ $report['status'] === 'open' ? 'badge-warning' : ($report['status'] === 'resolved' ? 'badge-success' : '') }}">{{ $report['status'] }}</span></td>
                        <td class="small muted">{{ format_date($report['created_at'], 'short') }}</td>
                        <td>
                            @if(in_array($report['status'], ['open', 'in_review'], true))
                                <details>
                                    <summary class="btn btn-secondary btn-sm">{{ __('admin.resolve') }}</summary>
                                    <form class="mt-2" method="post" action="{{ route('admin.reports.resolve', ['id' => $report['id']]) }}">
                                        @csrf
                                        <select class="select" name="status" aria-label="{{ __('common.status') }}">
                                            <option value="resolved">{{ __('admin.resolve') }}</option>
                                            <option value="rejected">{{ __('admin.reject') }}</option>
                                        </select>
                                        <textarea class="textarea mt-2" name="resolution_note" rows="2" maxlength="2000" placeholder="{{ __('admin.resolution_note') }}"></textarea>
                                        <button class="btn btn-sm mt-2" type="submit">{{ __('common.save') }}</button>
                                    </form>
                                </details>
                            @else
                                <span class="small muted">{{ $report['resolution_note'] ? Str::limit($report['resolution_note'], 60) : '—' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted text-center">{{ __('admin.no_reports') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('components.pagination')
@endsection
