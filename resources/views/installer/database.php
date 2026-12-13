@extends('layouts.installer')

@section('content')
    <p class="muted">{{ __('installer.database_text') }}</p>

    <form method="post" action="{{ route('install.database.post') }}">
        @csrf
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="db-host">{{ __('installer.host') }}</label>
                <input class="input" type="text" id="db-host" name="host" value="{{ $values['host'] ?? '127.0.0.1' }}" required maxlength="255" autocomplete="off">
            </div>
            <div class="form-group">
                <label class="form-label" for="db-port">{{ __('installer.port') }}</label>
                <input class="input" type="number" id="db-port" name="port" value="{{ $values['port'] ?? 3306 }}" required min="1" max="65535">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="db-name">{{ __('installer.database') }}</label>
            <input class="input" type="text" id="db-name" name="database" value="{{ $values['database'] ?? 'nexusforum' }}" required maxlength="64" autocomplete="off">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="db-user">{{ __('installer.db_username') }}</label>
                <input class="input" type="text" id="db-user" name="username" value="{{ $values['username'] ?? 'root' }}" required maxlength="64" autocomplete="off">
            </div>
            <div class="form-group">
                <label class="form-label" for="db-password">{{ __('installer.db_password') }}</label>
                <input class="input" type="password" id="db-password" name="password" value="" autocomplete="new-password">
            </div>
        </div>

        <div class="alert alert-info small">{{ __('installer.database_hint') }}</div>

        <div class="installer-actions" style="padding-left:0;padding-right:0;background:none">
            <a class="btn btn-secondary" href="{{ route('install.requirements') }}">{{ __('installer.back') }}</a>
            <button class="btn" type="submit">{{ __('installer.test_connection') }} {!! icon('arrow-right', 'icon', 14) !!} {{ __('installer.continue') }}</button>
        </div>
    </form>
@endsection
