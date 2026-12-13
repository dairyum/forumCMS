@extends('layouts.community')

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('profile.account_settings') }}</h1>
            <p class="subtitle">{{ $profile['email'] }}</p>
        </div>
        <div class="flex gap-2 flex-wrap">
            <a class="btn btn-secondary btn-sm" href="{{ route('profile.show', ['username' => $profile['username']]) }}">{{ __('nav.my_profile') }}</a>
            <a class="btn btn-secondary btn-sm" href="{{ route('settings.export') }}">{!! icon('download', 'icon', 15) !!} {{ __('profile.export_data') }}</a>
        </div>
    </div>

    <div class="flex gap-2 flex-wrap mb-4">
        <a class="badge" href="#profile">{{ __('profile.edit_profile') }}</a>
        <a class="badge" href="#preferences">{{ __('profile.preferences') }}</a>
        <a class="badge" href="#account">{{ __('profile.account') }}</a>
        <a class="badge" href="#security">{{ __('profile.security') }}</a>
        <a class="badge" href="#two-factor">{{ __('profile.two_factor_section') }}</a>
        <a class="badge" href="#sessions">{{ __('profile.sessions_section') }}</a>
        <a class="badge" href="#danger">{{ __('profile.danger_zone') }}</a>
    </div>

    <div class="layout-grid no-sidebar">
        <div class="main-col">
            <section class="card mb-4" id="profile">
                <div class="card-header"><h2>{{ __('profile.edit_profile') }}</h2></div>
                <div class="card-body">
                    <form method="post" action="{{ route('settings.profile') }}">
                        @csrf
                        <div class="flex items-center gap-4 flex-wrap mb-4">
                            <img class="avatar avatar-lg" src="{{ avatar_url($profile, 192) }}" alt="{{ $profile['username'] }}">
                            <div>
                                <label class="btn btn-secondary btn-sm" for="avatar-input">{{ __('profile.upload_avatar') }}</label>
                                <p class="form-hint">{{ __('common.optional') }}: JPG, PNG, GIF, WebP ({{ setting('avatar.max_size_kb', 2048) }} KB)</p>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="display_name">{{ __('profile.display_name') }}</label>
                                <input class="input" type="text" id="display_name" name="display_name" maxlength="80" value="{{ old('display_name', $profile['display_name']) }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="location">{{ __('profile.location') }}</label>
                                <input class="input" type="text" id="location" name="location" maxlength="100" value="{{ old('location', $profileDetails['location'] ?? '') }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="website">{{ __('profile.website') }}</label>
                            <input class="input" type="url" id="website" name="website" maxlength="255" placeholder="https://" value="{{ old('website', $profileDetails['website'] ?? '') }}">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="bio">{{ __('profile.bio') }}</label>
                            <textarea class="textarea" id="bio" name="bio" rows="4" maxlength="2000">{{ old('bio', $profileDetails['bio'] ?? '') }}</textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="signature">{{ __('profile.signature') }}</label>
                            <textarea class="textarea" id="signature" name="signature" rows="3" maxlength="1000">{{ old('signature', $profileDetails['signature'] ?? '') }}</textarea>
                            <p class="form-hint">{{ __('profile.signature_hint') }}</p>
                        </div>

                        <button class="btn" type="submit">{{ __('profile.save_profile') }}</button>
                    </form>

                    <form method="post" action="{{ route('settings.avatar') }}" enctype="multipart/form-data" class="mt-4">
                        @csrf
                        <label class="sr-only" for="avatar-input">{{ __('profile.upload_avatar') }}</label>
                        <input class="input" type="file" id="avatar-input" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp" required>
                        <button class="btn btn-secondary btn-sm mt-2" type="submit">{{ __('profile.upload_avatar') }}</button>
                    </form>
                </div>
            </section>

            <section class="card mb-4" id="preferences">
                <div class="card-header"><h2>{{ __('profile.preferences') }}</h2></div>
                <div class="card-body">
                    <form method="post" action="{{ route('settings.preferences') }}">
                        @csrf
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="theme">{{ __('profile.theme') }}</label>
                                <select class="select" id="theme" name="theme">
                                    <option value="">{{ __('common.auto_mode') }}</option>
                                    <option value="modern-light" @selected(($preferences['theme'] ?? '') === 'modern-light')>Modern Light</option>
                                    <option value="modern-dark" @selected(($preferences['theme'] ?? '') === 'modern-dark')>Modern Dark</option>
                                    <option value="classic-community" @selected(($preferences['theme'] ?? '') === 'classic-community')>Classic Community</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="locale">{{ __('profile.language') }}</label>
                                <select class="select" id="locale" name="locale">
                                    <option value="">{{ __('common.auto_mode') }}</option>
                                    @foreach(active_languages() as $language)
                                        <option value="{{ $language['code'] }}" @selected(($preferences['locale'] ?? '') === $language['code'])>{{ $language['native_name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="timezone">{{ __('profile.timezone') }}</label>
                                <input class="input" type="text" id="timezone" name="timezone" maxlength="64" value="{{ old('timezone', $preferences['timezone'] ?? $profile['timezone'] ?? 'UTC') }}" placeholder="UTC">
                            </div>
                        </div>

                        <div class="divider"></div>

                        <label class="checkbox mb-2">
                            <input type="checkbox" name="show_online" value="1" @checked((int)($preferences['show_online'] ?? 1) === 1)>
                            <span>{{ __('profile.show_online') }}</span>
                        </label>
                        <label class="checkbox mb-2">
                            <input type="checkbox" name="email_notifications" value="1" @checked(!empty($notificationPrefs['email']))>
                            <span>{{ __('profile.email_notifications') }}</span>
                        </label>
                        <label class="checkbox mb-2">
                            <input type="checkbox" name="mention_notifications" value="1" @checked(!empty($notificationPrefs['mentions']))>
                            <span>{{ __('community.notifications.mention', ['actor' => '', 'topic' => '']) }}</span>
                        </label>
                        <label class="checkbox mb-4">
                            <input type="checkbox" name="public_activity" value="1" @checked(!empty($privacyPrefs['activity']))>
                            <span>{{ __('profile.recent_activity') }}</span>
                        </label>

                        <button class="btn" type="submit">{{ __('common.save_changes') }}</button>
                    </form>
                </div>
            </section>

            <section class="card mb-4" id="account">
                <div class="card-header"><h2>{{ __('profile.account') }}</h2></div>
                <div class="card-body">
                    <form method="post" action="{{ route('settings.email') }}" class="mb-4">
                        @csrf
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="new_email">{{ __('profile.change_email') }}</label>
                                <input class="input" type="email" id="new_email" name="email" required maxlength="190" value="{{ old('email') }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="email_password">{{ __('auth.current_password') }}</label>
                                <input class="input" type="password" id="email_password" name="password" required autocomplete="current-password">
                            </div>
                        </div>
                        <button class="btn btn-secondary" type="submit">{{ __('profile.change_email') }}</button>
                    </form>

                    <hr>

                    <form method="post" action="{{ route('settings.username') }}">
                        @csrf
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="new_username">{{ __('profile.change_username') }}</label>
                                <input class="input" type="text" id="new_username" name="username" required maxlength="30" pattern="[a-zA-Z0-9_.\-]{3,30}" value="{{ $profile['username'] }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="username_password">{{ __('auth.current_password') }}</label>
                                <input class="input" type="password" id="username_password" name="password" required autocomplete="current-password">
                            </div>
                        </div>
                        <button class="btn btn-secondary" type="submit">{{ __('profile.change_username') }}</button>
                    </form>
                </div>
            </section>

            <section class="card mb-4" id="security">
                <div class="card-header"><h2>{{ __('profile.security') }}</h2></div>
                <div class="card-body">
                    <form method="post" action="{{ route('settings.password') }}">
                        @csrf
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="current_password">{{ __('auth.current_password') }}</label>
                                <input class="input" type="password" id="current_password" name="current_password" required autocomplete="current-password">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="new_password">{{ __('auth.new_password') }}</label>
                                <input class="input" type="password" id="new_password" name="password" required autocomplete="new-password" minlength="10">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="new_password_confirmation">{{ __('auth.confirm_password') }}</label>
                                <input class="input" type="password" id="new_password_confirmation" name="password_confirmation" required autocomplete="new-password" minlength="10">
                            </div>
                        </div>
                        <button class="btn" type="submit">{{ __('auth.change_password') }}</button>
                    </form>
                </div>
            </section>

            <section class="card mb-4" id="two-factor">
                <div class="card-header"><h2>{{ __('profile.two_factor_section') }}</h2></div>
                <div class="card-body">
                    @if($recoveryCodes)
                        <div class="alert alert-warning">
                            <strong>{{ __('auth.recovery_codes') }}</strong>
                            <p class="mb-2">{{ __('auth.recovery_codes_warning') }}</p>
                            <div class="flex gap-2 flex-wrap" style="font-family:var(--font-mono)">
                                @foreach($recoveryCodes as $code)
                                    <span class="badge">{{ $code }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if((int)$profile['two_factor_enabled'] === 1)
                        <p class="text-success">{!! icon('shield', 'icon', 16) !!} {{ __('auth.two_factor_enabled') }}</p>
                        <form method="post" action="{{ route('settings.twofactor.disable') }}" data-confirm="{{ __('admin.are_you_sure') }}">
                            @csrf
                            <div class="form-group" style="max-width:320px">
                                <label class="form-label" for="disable_password">{{ __('auth.current_password') }}</label>
                                <input class="input" type="password" id="disable_password" name="password" required autocomplete="current-password">
                            </div>
                            <button class="btn btn-danger" type="submit">{{ __('common.disable') }}</button>
                        </form>
                    @elseif($twoFactorSetup)
                        <p class="muted">{{ __('auth.two_factor_text') }}</p>
                        <div class="card mb-4" style="max-width:520px">
                            <div class="card-body">
                                <p class="mb-1"><strong>{{ __('auth.two_factor') }}:</strong></p>
                                <code style="word-break:break-all">{{ $twoFactorSetup['secret'] }}</code>
                                <p class="form-hint">otpauth: {{ $twoFactorSetup['uri'] }}</p>
                            </div>
                        </div>
                        <form method="post" action="{{ route('settings.twofactor.confirm') }}">
                            @csrf
                            <div class="form-group" style="max-width:280px">
                                <label class="form-label" for="two_factor_code">{{ __('auth.two_factor_code') }}</label>
                                <input class="input" type="text" id="two_factor_code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code">
                            </div>
                            <button class="btn" type="submit">{{ __('common.confirm') }}</button>
                        </form>
                    @else
                        <p class="muted">{{ __('auth.two_factor_text') }}</p>
                        <form method="post" action="{{ route('settings.twofactor.enable') }}">
                            @csrf
                            <button class="btn" type="submit">{!! icon('shield', 'icon', 16) !!} {{ __('auth.enable_two_factor') }}</button>
                        </form>
                    @endif
                </div>
            </section>

            <section class="card mb-4" id="sessions">
                <div class="card-header"><h2>{{ __('profile.sessions_section') }}</h2></div>
                <div class="card-body">
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>{{ __('profile.device') }}</th><th>{{ __('profile.last_used') }}</th><th>{{ __('admin.ip_address') }}</th><th></th></tr></thead>
                            <tbody>
                                @foreach($sessions as $sessionRow)
                                    <tr>
                                        <td>
                                            {{ Str::limit($sessionRow['user_agent'] ?: __('common.unknown'), 70) }}
                                            @if($sessionRow['id'] === $currentSessionHash)<span class="badge badge-success">{{ __('profile.current_session') }}</span>@endif
                                        </td>
                                        <td class="small muted">{{ time_ago($sessionRow['last_activity']) }}</td>
                                        <td class="small muted">{{ $sessionRow['ip_address'] }}</td>
                                        <td>
                                            @if($sessionRow['id'] !== $currentSessionHash)
                                                <form method="post" action="{{ route('settings.sessions.revoke') }}">
                                                    @csrf
                                                    <input type="hidden" name="session" value="{{ $sessionRow['id'] }}">
                                                    <button class="btn btn-ghost btn-sm" type="submit">{{ __('profile.revoke') }}</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <form method="post" action="{{ route('settings.sessions.revoke_all') }}" class="mt-3">
                        @csrf
                        <button class="btn btn-secondary btn-sm" type="submit">{{ __('profile.revoke_all') }}</button>
                    </form>
                </div>
            </section>

            <section class="card" id="danger" style="border-color: color-mix(in srgb, var(--danger) 40%, var(--border))">
                <div class="card-header"><h2 class="text-danger">{{ __('profile.danger_zone') }}</h2></div>
                <div class="card-body">
                    <p class="small muted">{{ __('profile.delete_account_warning') }}</p>
                    <form method="post" action="{{ route('settings.delete') }}" data-confirm="{{ __('admin.destructive_action') }}">
                        @csrf
                        <div class="form-group" style="max-width:320px">
                            <label class="form-label" for="delete_password">{{ __('auth.current_password') }}</label>
                            <input class="input" type="password" id="delete_password" name="password" required autocomplete="current-password">
                        </div>
                        <button class="btn btn-danger" type="submit">{!! icon('trash', 'icon', 15) !!} {{ __('profile.delete_account') }}</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
