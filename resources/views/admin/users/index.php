@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <h1>{{ __('admin.users') }}</h1>
        <span class="badge">{{ format_number($paginator->total) }}</span>
    </div>

    <form method="get" action="{{ route('admin.users') }}" class="card mb-4">
        <div class="card-body flex gap-2 flex-wrap items-end">
            <div>
                <label class="form-label" for="user-q">{{ __('admin.search_users') }}</label>
                <input class="input" type="search" id="user-q" name="q" value="{{ $query }}" placeholder="{{ __('admin.search_users') }}">
            </div>
            <div>
                <label class="form-label" for="user-status">{{ __('admin.status') }}</label>
                <select class="select" id="user-status" name="status">
                    <option value="">{{ __('common.all') }}</option>
                    @foreach(['active','inactive','suspended','pending','deleted'] as $status)
                        <option value="{{ $status }}" @selected($statusFilter === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="user-role">{{ __('admin.role') }}</label>
                <select class="select" id="user-role" name="role">
                    <option value="0">{{ __('common.all') }}</option>
                    @foreach($roles as $role)
                        <option value="{{ $role['id'] }}" @selected($roleFilter === (int)$role['id'])>{{ $role['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn" type="submit">{{ __('admin.filter') }}</button>
            <a class="btn btn-secondary" href="{{ route('admin.users') }}">{{ __('admin.reset_filters') }}</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('admin.user') }}</th>
                    <th>{{ __('admin.role') }}</th>
                    <th>{{ __('admin.status') }}</th>
                    <th>{{ __('admin.posts') }}</th>
                    <th>{{ __('admin.joined') }}</th>
                    <th>{{ __('admin.last_login') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2">
                                <img class="avatar avatar-sm" src="{{ avatar_url($user, 48) }}" alt="">
                                <div>
                                    <a href="{{ route('admin.users.edit', ['id' => $user['id']]) }}"><strong>{{ $user['display_name'] ?: $user['username'] }}</strong></a>
                                    @if((int)$user['is_super_admin'] === 1)<span class="badge badge-danger">Super</span>@endif
                                    <div class="small muted">{{ $user['email'] }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge" style="color: {{ $user['role_color'] ?: 'var(--text-soft)' }}">{{ $user['role_name'] ?? '—' }}</span></td>
                        <td>
                            <span class="badge {{ $user['status'] === 'active' ? 'badge-success' : ($user['status'] === 'suspended' ? 'badge-danger' : '') }}">{{ $user['status'] }}</span>
                            @if($user['email_verified_at'])<span class="badge badge-info" title="{{ __('admin.email_verified') }}">{!! icon('check', 'icon', 11) !!}</span>@endif
                        </td>
                        <td>{{ format_number((int)$user['posts']) }}</td>
                        <td class="small muted">{{ format_date($user['created_at'], 'short') }}</td>
                        <td class="small muted">{{ $user['last_login_at'] ? time_ago($user['last_login_at']) : __('common.never') }}</td>
                        <td><a class="btn btn-secondary btn-sm" href="{{ route('admin.users.edit', ['id' => $user['id']]) }}">{{ __('admin.edit') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted text-center">{{ __('admin.no_users') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('components.pagination')
@endsection
