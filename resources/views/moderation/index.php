@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <h1>{{ __('admin.moderation_queue') }}</h1>
        <div class="flex gap-2">
            <a class="btn btn-secondary btn-sm" href="{{ route('moderation.reports') }}">{{ __('admin.reports') }}</a>
            <a class="btn btn-ghost btn-sm" href="{{ route('home') }}">{{ __('common.back') }}</a>
        </div>
    </div>

    <div class="admin-grid">
        <div>
            <div class="card mb-4">
                <div class="card-header"><h2>{{ __('admin.reports') }} ({{ count($reports) }})</h2></div>
                <div class="card-body">
                    @forelse($reports as $report)
                        <div style="border-bottom:1px solid var(--border);padding:10px 0">
                            <div class="flex justify-between gap-2">
                                <strong>{{ $report['reason'] }} · {{ $report['content_type'] }} #{{ $report['content_id'] }}</strong>
                                <span class="badge badge-warning">{{ $report['status'] }}</span>
                            </div>
                            @if($report['details'])<p class="small mb-1">{{ Str::limit($report['details'], 220) }}</p>@endif
                            <div class="small muted">{{ $report['reporter_display'] ?: ($report['reporter_name'] ?? '—') }} · {{ time_ago($report['created_at']) }}</div>
                            <details class="mt-2">
                                <summary class="btn btn-secondary btn-sm">{{ __('admin.resolve') }}</summary>
                                <form class="mt-2" method="post" action="{{ route('moderation.reports.resolve', ['id' => $report['id']]) }}">
                                    @csrf
                                    <select class="select" name="status">
                                        <option value="resolved">{{ __('admin.resolve') }}</option>
                                        <option value="rejected">{{ __('admin.reject') }}</option>
                                    </select>
                                    <textarea class="textarea mt-2" name="resolution_note" rows="2" maxlength="2000" placeholder="{{ __('admin.resolution_note') }}"></textarea>
                                    <button class="btn btn-sm mt-2" type="submit">{{ __('common.save') }}</button>
                                </form>
                            </details>
                        </div>
                    @empty
                        <p class="muted mb-0">{{ __('admin.no_reports') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2>{{ __('admin.pending_approval') }} · {{ __('admin.topics') }} ({{ count($pendingTopics) }})</h2></div>
                <div class="card-body">
                    @forelse($pendingTopics as $topic)
                        <div class="flex justify-between gap-2" style="padding:8px 0;border-bottom:1px solid var(--border)">
                            <div>
                                <a href="{{ route('topic.show', ['id' => $topic['id'], 'slug' => $topic['slug']]) }}"><strong>{{ $topic['title'] }}</strong></a>
                                <div class="small muted">{{ $topic['forum_name'] }} · {{ $topic['display_name'] ?: ($topic['username'] ?? '—') }} · {{ time_ago($topic['created_at']) }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="muted mb-0">{{ __('common.no_results') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card-header"><h2>{{ __('admin.pending_approval') }} · {{ __('common.replies') }} ({{ count($pendingPosts) }})</h2></div>
                <div class="card-body">
                    @forelse($pendingPosts as $post)
                        <div style="border-bottom:1px solid var(--border);padding:8px 0">
                            <a href="{{ route('topic.show', ['id' => $post['topic_id'], 'slug' => $post['slug']]) }}#post-{{ $post['id'] }}"><strong>{{ $post['title'] }}</strong></a>
                            <p class="small muted mb-0">{{ Str::limit(strip_tags($post['content']), 160) }}</p>
                            <div class="small muted">{{ $post['display_name'] ?: ($post['username'] ?? '—') }} · {{ time_ago($post['created_at']) }}</div>
                        </div>
                    @empty
                        <p class="muted mb-0">{{ __('common.no_results') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
