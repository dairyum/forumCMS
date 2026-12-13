@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <div>
            <h1>{{ $user['display_name'] ?: $user['username'] }}</h1>
            <p class="muted small mb-0">{{ $user['email'] }} · {{ __('admin.joined') }} {{ format_date($user['created_at'], 'medium') }}</p>
        </div>
        <a class="btn btn-secondary btn-sm" href="{{ route('profile.show', ['username' => $user['username']]) }}" target="_blank">{{ __('common.view') }} {{ __('nav.profile') }}</a>
    </div>

    <div class="admin-grid">
        <div>
            <div class="card mb-4">
                <div class="card-header"><h2>{{ __('admin.edit') }}</h2></div>
                <div class="card-body">
                    <form method="post" action="{{ route('admin.users.update', ['id' => $user['id']]) }}">
                        @csrf
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="username">{{ __('admin.username') }}</label>
                                <input class="input" type="text" id="username" name="username" value="{{ old('username', $user['username']) }}" required maxlength="30">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="email">{{ __('admin.email') }}</label>
                                <input class="input" type="email" id="email" name="email" value="{{ old('email', $user['email']) }}" required maxlength="190">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="display_name">{{ __('profile.display_name') }}</label>
                                <input class="input" type="text" id="display_name" name="display_name" value="{{ old('display_name', $user['display_name']) }}" maxlength="80">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="role_id">{{ __('admin.role') }}</label>
                                <select class="select" id="role_id" name="role_id" required>
                                    @foreach($roles as $role)
                                        <option value="{{ $role['id'] }}" @selected((int)$user['role_id'] === (int)$role['id'])>{{ $role['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="status">{{ __('admin.status') }}</label>
                                <select class="select" id="status" name="status" required>
                                    @foreach(['active','inactive','pending','suspended'] as $status)
                                        <option value="{{ $status }}" @selected($user['status'] === $status)>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <button class="btn" type="submit">{{ __('common.save_changes') }}</button>
                    </form>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h2>{{ __('admin.warnings') }} / {{ __('admin.bans') }}</h2></div>
                <div class="card-body">
                    <h3 class="small" style="text-transform:uppercase;color:var(--muted)">{{ __('admin.warnings') }}</h3>
                    @forelse($warnings as $warning)
                        <div class="small" style="padding:6px 0;border-bottom:1px solid var(--border)">
                            <strong>{{ $warning['points'] }} pts</strong> · {{ $warning['reason'] }}
                            <span class="muted">— {{ $warning['issuer'] ?? '—' }} · {{ format_date($warning['created_at'], 'short') }} @if($warning['expires_at']) · {{ __('admin.expires') }} {{ format_date($warning['expires_at'], 'short') }} @endif</span>
                        </div>
                    @empty
                        <p class="small muted">{{ __('admin.no_logs') }}</p>
                    @endforelse

                    <h3 class="small mt-4" style="text-transform:uppercase;color:var(--muted)">{{ __('admin.bans') }}</h3>
                    @forelse($bans as $ban)
                        <div class="small" style="padding:6px 0;border-bottom:1px solid var(--border)">
                            <strong>{{ $ban['type'] }}</strong> · {{ $ban['reason'] }}
                            <span class="muted">— {{ $ban['issuer'] ?? '—' }} · {{ format_date($ban['created_at'], 'short') }} @if($ban['expires_at']) · {{ __('admin.suspended_until') }} {{ format_date($ban['expires_at'], 'short') }} @endif</span>
                        </div>
                    @empty
                        <p class="small muted">{{ __('admin.no_logs') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div>
            <div class="card mb-4">
                <div class="card-header"><h2>{{ __('admin.actions') }}</h2></div>
                <div class="card-body" style="display:flex;flex-direction:column;gap:14px">
                    <form method="post" action="{{ route('admin.users.status', ['id' => $user['id']]) }}">
                        @csrf
                        <input type="hidden" name="action" value="activate">
                        <div class="form-group">
                            <label class="form-label" for="activate_admin_password">{{ __('admin.confirm_password') }}</label>
                            <input class="input" type="password" id="activate_admin_password" name="admin_password" required autocomplete="current-password">
                        </div>
                        <button class="btn btn-success btn-block" type="submit">{{ __('admin.activate') }}</button>
                    </form>

                    @if($user['email_verified_at'] === null)
                        <form method="post" action="{{ route('admin.users.verify', ['id' => $user['id']]) }}">
                            @csrf
                            <button class="btn btn-secondary btn-block" type="submit">{{ __('admin.email_verified') }}</button>
                        </form>
                    @endif

                    <form method="post" action="{{ route('admin.users.status', ['id' => $user['id']]) }}" data-confirm="{{ __('admin.are_you_sure') }}">
                        @csrf
                        <input type="hidden" name="action" value="suspend">
                        <div class="form-group">
                            <label class="form-label" for="suspend_days">{{ __('admin.suspend') }} ({{ __('common.days') }})</label>
                            <input class="input" type="number" id="suspend_days" name="days" value="7" min="1" max="3650">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="suspend_reason">{{ __('admin.reason') }}</label>
                            <input class="input" type="text" id="suspend_reason" name="reason" maxlength="255" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="suspend_admin_password">{{ __('admin.confirm_password') }}</label>
                            <input class="input" type="password" id="suspend_admin_password" name="admin_password" required autocomplete="current-password">
                        </div>
                        <button class="btn btn-danger btn-block" type="submit">{{ __('admin.suspend') }}</button>
                    </form>

                    <form method="post" action="{{ route('admin.users.delete', ['id' => $user['id']]) }}" data-confirm="{{ __('admin.confirm_delete_user') }}">
                        @csrf
                        <div class="form-group">
                            <label class="form-label" for="delete_admin_password">{{ __('admin.confirm_password') }}</label>
                            <input class="input" type="password" id="delete_admin_password" name="admin_password" required autocomplete="current-password">
                        </div>
                        <button class="btn btn-danger btn-block" type="submit">{{ __('admin.delete') }}</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2>{{ __('admin.details') }}</h2></div>
                <div class="card-body small">
                    <p class="flex justify-between"><span>{{ __('profile.posts') }}</span><strong>{{ format_number((int)$user['posts']) }}</strong></p>
                    <p class="flex justify-between"><span>{{ __('profile.topics') }}</span><strong>{{ format_number((int)$user['topics']) }}</strong></p>
                    <p class="flex justify-between"><span>{{ __('forum.reputation') }}</span><strong>{{ format_number((int)$user['reputation']) }}</strong></p>
                    <p class="flex justify-between"><span>{{ __('admin.last_seen') }}</span><strong>{{ $user['last_seen_at'] ? time_ago($user['last_seen_at']) : __('common.never') }}</strong></p>
                    <p class="flex justify-between mb-0"><span>{{ __('admin.last_seen') }} IP</span><strong>{{ $user['last_ip'] ?: '—' }}</strong></p>
                </div>
            </div>
        </div>
    </div>
@endsection
