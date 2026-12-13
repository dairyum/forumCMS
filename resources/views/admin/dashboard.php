@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <div>
            <h1>{{ __('admin.welcome', ['name' => $currentUser['display_name'] ?: $currentUser['username']]) }}</h1>
            <p class="muted small mb-0">{{ __('admin.overview') }}</p>
        </div>
        <div class="flex gap-2 flex-wrap">
            <a class="btn btn-secondary btn-sm" href="{{ route('admin.forums.create') }}">{!! icon('plus', 'icon', 15) !!} {{ __('admin.create_forum') }}</a>
            <a class="btn btn-secondary btn-sm" href="{{ route('admin.pages.create') }}">{!! icon('edit', 'icon', 15) !!} {{ __('admin.create_page') }}</a>
            <a class="btn btn-sm" href="{{ route('admin.settings') }}">{!! icon('settings', 'icon', 15) !!} {{ __('admin.settings') }}</a>
        </div>
    </div>

    <div class="admin-cards">
        <div class="admin-stat">
            <div class="label">{{ __('admin.total_users') }} {!! icon('users', 'icon', 16) !!}</div>
            <div class="value">{{ format_number($stats['users']) }}</div>
            <div class="small muted">{{ __('admin.active_users') }}: {{ format_number($stats['active_users']) }} · {{ __('admin.online_now') }}: {{ format_number($stats['online']) }}</div>
        </div>
        <div class="admin-stat">
            <div class="label">{{ __('admin.total_topics') }} {!! icon('message', 'icon', 16) !!}</div>
            <div class="value">{{ format_number($stats['topics']) }}</div>
            <div class="small muted">{{ __('admin.total_posts') }}: {{ format_number($stats['posts']) }}</div>
        </div>
        <div class="admin-stat">
            <div class="label">{{ __('admin.pending_reports') }} {!! icon('flag', 'icon', 16) !!}</div>
            <div class="value">{{ format_number($stats['reports']) }}</div>
            <div class="small muted">{{ __('admin.pending_approval') }}: {{ format_number($stats['pending_topics']) }}</div>
        </div>
        <div class="admin-stat">
            <div class="label">{{ __('admin.total_reactions') }} {!! icon('heart', 'icon', 16) !!}</div>
            <div class="value">{{ format_number($stats['reactions']) }}</div>
            <div class="small muted">{{ __('admin.queue_status') }}: {{ format_number($stats['queue']) }}</div>
        </div>
        <div class="admin-stat">
            <div class="label">{{ __('admin.storage_used') }} {!! icon('database', 'icon', 16) !!}</div>
            <div class="value" style="font-size:1.3rem">{{ format_bytes($storageBytes) }}</div>
            <div class="small muted">{{ __('admin.cron_status') }}: {{ $cronDue }} due</div>
        </div>
    </div>

    <div class="admin-grid">
        <div>
            <div class="card mb-4">
                <div class="card-header">
                    <h2>{{ __('admin.last_7_days') }}</h2>
                    <span class="badge">{{ __('admin.activity') }}</span>
                </div>
                <div class="card-body">
                    <div style="display:flex;flex-direction:column;gap:10px">
                        @foreach($activity as $day)
                            <div>
                                <div class="flex justify-between small">
                                    <span>{{ format_date($day['date'], 'short') }}</span>
                                    <span class="muted">{{ $day['users'] }} {{ __('admin.users') }} · {{ $day['posts'] }} {{ __('admin.posts') }}</span>
                                </div>
                                <div style="height:8px;background:var(--surface-3);border-radius:999px;margin-top:3px;overflow:hidden">
                                    <div style="height:100%;width: {{ min(100, round($day['posts'] * 100 / max(1, $maxActivity))) }}%;background:var(--primary)"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h2>{{ __('admin.latest_topics') }}</h2>
                    <a class="small" href="{{ route('home') }}" target="_blank">{{ __('admin.view_all') }}</a>
                </div>
                <div class="table-wrap" style="border:0;border-radius:0">
                    <table class="table">
                        <thead><tr><th>{{ __('admin.topic') }}</th><th>{{ __('admin.author') }}</th><th>{{ __('admin.replies') }}</th><th>{{ __('admin.created') }}</th></tr></thead>
                        <tbody>
                            @foreach($latestTopics as $topic)
                                <tr>
                                    <td><a href="{{ route('topic.show', ['id' => $topic['id'], 'slug' => $topic['slug']]) }}" target="_blank">{{ Str::limit($topic['title'], 60) }}</a><div class="small muted">{{ $topic['forum_name'] }}</div></td>
                                    <td>{{ $topic['display_name'] ?: ($topic['username'] ?? '—') }}</td>
                                    <td>{{ format_number((int)$topic['posts_count']) }}</td>
                                    <td class="small muted">{{ time_ago($topic['created_at']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>{{ __('admin.latest_reports') }}</h2>
                    <a class="small" href="{{ route('admin.reports') }}">{{ __('admin.view_all') }}</a>
                </div>
                <div class="card-body">
                    @forelse($latestReports as $report)
                        <div class="flex justify-between gap-2" style="padding:8px 0;border-bottom:1px solid var(--border)">
                            <div>
                                <strong>{{ $report['reason'] }}</strong> · {{ $report['content_type'] }} #{{ $report['content_id'] }}
                                <div class="small muted">{{ $report['reporter'] }} · {{ time_ago($report['created_at']) }}</div>
                            </div>
                            <span class="badge badge-warning">{{ $report['status'] }}</span>
                        </div>
                    @empty
                        <p class="muted mb-0">{{ __('admin.no_reports') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div>
            <div class="card mb-4">
                <div class="card-header"><h2>{{ __('admin.latest_users') }}</h2></div>
                <div class="card-body">
                    @foreach($latestUsers as $user)
                        <div class="flex items-center gap-2" style="padding:7px 0;border-bottom:1px solid var(--border)">
                            <img class="avatar avatar-sm" src="{{ avatar_url($user, 48) }}" alt="">
                            <div style="min-width:0;flex:1">
                                <a href="{{ route('admin.users.edit', ['id' => $user['id']]) }}" class="truncate" style="display:block">{{ $user['display_name'] ?: $user['username'] }}</a>
                                <span class="small muted">{{ $user['role_name'] }}</span>
                            </div>
                            <span class="badge">{{ $user['status'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h2>{{ __('admin.system_info') }}</h2></div>
                <div class="card-body small">
                    <p class="flex justify-between"><span>{{ __('admin.version') }}</span><strong>{{ $appVersion }}</strong></p>
                    <p class="flex justify-between"><span>PHP</span><strong>{{ PHP_VERSION }}</strong></p>
                    <p class="flex justify-between"><span>MySQL/MariaDB</span><strong>{{ $dbVersion }}</strong></p>
                    <p class="flex justify-between"><span>{{ __('admin.database_status') }}</span><span class="badge badge-success">{{ __('admin.status_ok') }}</span></p>
                    <p class="flex justify-between mb-0"><span>{{ __('admin.maintenance_mode') }}</span><span class="badge {{ $settings->bool('site.maintenance') ? 'badge-warning' : 'badge-success' }}">{{ $settings->bool('site.maintenance') ? __('common.active') : __('common.inactive') }}</span></p>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2>{{ __('admin.quick_actions') }}</h2></div>
                <div class="card-body" style="display:flex;flex-direction:column;gap:6px">
                    <a class="admin-nav-link" href="{{ route('admin.users') }}">{!! icon('users', 'icon', 16) !!} {{ __('admin.users') }}</a>
                    <a class="admin-nav-link" href="{{ route('admin.reports') }}">{!! icon('flag', 'icon', 16) !!} {{ __('admin.reports') }}</a>
                    <a class="admin-nav-link" href="{{ route('admin.themes') }}">{!! icon('palette', 'icon', 16) !!} {{ __('admin.themes') }}</a>
                    <a class="admin-nav-link" href="{{ route('admin.maintenance') }}">{!! icon('wrench', 'icon', 16) !!} {{ __('admin.maintenance') }}</a>
                </div>
            </div>
        </div>
    </div>
@endsection
