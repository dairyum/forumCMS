@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <h1>{{ __('admin.general_settings') }}</h1>
    </div>

    <form method="post" action="{{ route('admin.settings.update') }}">
        @csrf
        <div class="admin-grid">
            <div>
                <div class="card mb-4">
                    <div class="card-header"><h2>{{ __('admin.general') }}</h2></div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="site_name">{{ __('admin.site_name') }}</label>
                                <input class="input" type="text" id="site_name" name="site_name" value="{{ $settings['site.name'] ?? '' }}" required maxlength="120">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="site_tagline">{{ __('admin.tagline') }}</label>
                                <input class="input" type="text" id="site_tagline" name="site_tagline" value="{{ $settings['site.tagline'] ?? '' }}" maxlength="255">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="site_description">{{ __('admin.description') }}</label>
                            <textarea class="textarea" id="site_description" name="site_description" rows="3" maxlength="500">{{ $settings['site.description'] ?? '' }}</textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="site_locale">{{ __('admin.default_language') }}</label>
                                <select class="select" id="site_locale" name="site_locale">
                                    <option value="es" @selected(($settings['site.locale'] ?? 'es') === 'es')>Español</option>
                                    <option value="en" @selected(($settings['site.locale'] ?? 'en') === 'en')>English</option>
                                </select>
                                <label class="checkbox mt-2"><input type="checkbox" name="make_default_language" value="1"> <span>{{ __('admin.make_default_language') }}</span></label>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="site_timezone">{{ __('admin.timezone') }}</label>
                                <input class="input" type="text" id="site_timezone" name="site_timezone" value="{{ $settings['site.timezone'] ?? 'UTC' }}" maxlength="64">
                            </div>
                        </div>

                        <div class="divider"></div>

                        <label class="checkbox mb-2"><input type="checkbox" name="registration_enabled" value="1" @checked(!empty($settings['site.registration_enabled']))> <span>{{ __('admin.allow_registration') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="email_verification" value="1" @checked(!empty($settings['site.email_verification']))> <span>{{ __('admin.email_verification') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="approval_required" value="1" @checked(!empty($settings['site.approval_required']))> <span>{{ __('admin.approval_required') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="maintenance" value="1" @checked(!empty($settings['site.maintenance']))> <span>{{ __('admin.maintenance_mode') }}</span></label>

                        <div class="form-group mt-3">
                            <label class="form-label" for="maintenance_message">{{ __('admin.maintenance_message') }}</label>
                            <textarea class="textarea" id="maintenance_message" name="maintenance_message" rows="2" maxlength="1000">{{ $settings['site.maintenance_message'] ?? '' }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><h2>{{ __('admin.seo') }}</h2></div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="seo_title_suffix">{{ __('admin.seo_title_suffix') }}</label>
                                <input class="input" type="text" id="seo_title_suffix" name="seo_title_suffix" value="{{ $settings['seo.title_suffix'] ?? '' }}" maxlength="100">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="seo_robots">{{ __('admin.seo_robots') }}</label>
                                <input class="input" type="text" id="seo_robots" name="seo_robots" value="{{ $settings['seo.robots'] ?? 'index,follow' }}" maxlength="100">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="seo_meta_description">{{ __('admin.seo_description') }}</label>
                            <textarea class="textarea" id="seo_meta_description" name="seo_meta_description" rows="3" maxlength="320">{{ $settings['seo.meta_description'] ?? '' }}</textarea>
                        </div>
                    </div>
                </div>

                <button class="btn" type="submit">{{ __('admin.save_settings') }}</button>
            </div>

            <div>
                <div class="card mb-4">
                    <div class="card-header"><h2>{{ __('admin.content') }}</h2></div>
                    <div class="card-body">
                        <label class="checkbox mb-2"><input type="checkbox" name="features_reactions" value="1" @checked(!empty($settings['features.reactions']))> <span>{{ __('admin.feature_reactions') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="features_polls" value="1" @checked(!empty($settings['features.polls']))> <span>{{ __('admin.feature_polls') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="features_messages" value="1" @checked(!empty($settings['features.private_messages']))> <span>{{ __('admin.feature_messages') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="features_search" value="1" @checked(!empty($settings['features.search']))> <span>{{ __('admin.feature_search') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="features_gamification" value="1" @checked(!empty($settings['features.gamification']))> <span>{{ __('admin.feature_gamification') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="features_resources" value="1" @checked(!empty($settings['features.resources']))> <span>{{ __('admin.feature_resources') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="features_api" value="1" @checked(!empty($settings['features.api']))> <span>{{ __('admin.feature_api') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="approval_first_post" value="1" @checked(!empty($settings['spam.require_approval_first_post']))> <span>{{ __('admin.approval_first_post') }}</span></label>
                        <label class="checkbox mb-2"><input type="checkbox" name="default_email" value="1" @checked(!empty($settings['notifications.default_email']))> <span>{{ __('admin.default_email') }}</span></label>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><h2>{{ __('admin.uploads') }}</h2></div>
                    <div class="card-body">
                        <div class="form-group">
                            <label class="form-label" for="max_upload_size">{{ __('admin.max_upload_size') }}</label>
                            <input class="input" type="number" id="max_upload_size" name="max_upload_size" min="1" max="500" value="{{ $settings['uploads.max_size_mb'] ?? 10 }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="avatar_max_size">{{ __('admin.avatar_max_size') }}</label>
                            <input class="input" type="number" id="avatar_max_size" name="avatar_max_size" min="64" max="20000" value="{{ $settings['avatar.max_size_kb'] ?? 2048 }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <div class="card mt-4" id="mail">
        <div class="card-header">
            <h2>{{ __('admin.mail') }}</h2>
            <form method="post" action="{{ route('admin.settings.mail_test') }}">
                @csrf
                <button class="btn btn-secondary btn-sm" type="submit">{{ __('admin.send_test_email') }}</button>
            </form>
        </div>
        <div class="card-body">
            <form method="post" action="{{ route('admin.settings.update') }}">
                @csrf
                <input type="hidden" name="section" value="mail">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="mail_driver">{{ __('admin.mail_driver') }}</label>
                        <select class="select" id="mail_driver" name="mail_driver">
                            <option value="smtp" @selected(($env['MAIL_DRIVER'] ?? 'smtp') === 'smtp')>SMTP</option>
                            <option value="mail" @selected(($env['MAIL_DRIVER'] ?? '') === 'mail')>PHP mail</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="mail_host">{{ __('admin.mail_host') }}</label>
                        <input class="input" type="text" id="mail_host" name="mail_host" value="{{ $env['MAIL_HOST'] ?? '' }}" maxlength="255">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="mail_port">{{ __('admin.mail_port') }}</label>
                        <input class="input" type="number" id="mail_port" name="mail_port" value="{{ $env['MAIL_PORT'] ?? 587 }}" min="1" max="65535">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="mail_encryption">{{ __('admin.mail_encryption') }}</label>
                        <select class="select" id="mail_encryption" name="mail_encryption">
                            <option value="tls" @selected(($env['MAIL_ENCRYPTION'] ?? 'tls') === 'tls')>TLS</option>
                            <option value="ssl" @selected(($env['MAIL_ENCRYPTION'] ?? '') === 'ssl')>SSL</option>
                            <option value="none" @selected(($env['MAIL_ENCRYPTION'] ?? '') === 'none')>None</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="mail_username">{{ __('admin.mail_username') }}</label>
                        <input class="input" type="text" id="mail_username" name="mail_username" value="{{ $env['MAIL_USERNAME'] ?? '' }}" maxlength="255" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="mail_password">{{ __('admin.mail_password') }}</label>
                        <input class="input" type="password" id="mail_password" name="mail_password" maxlength="255" autocomplete="new-password" placeholder="••••••••">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="mail_from_address">{{ __('admin.mail_from_address') }}</label>
                        <input class="input" type="email" id="mail_from_address" name="mail_from_address" value="{{ $env['MAIL_FROM_ADDRESS'] ?? '' }}" maxlength="190">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="mail_from_name">{{ __('admin.mail_from_name') }}</label>
                        <input class="input" type="text" id="mail_from_name" name="mail_from_name" value="{{ $env['MAIL_FROM_NAME'] ?? '' }}" maxlength="120">
                    </div>
                </div>
                <p class="form-hint">{{ __('admin.mail_env_hint') }}</p>
                <button class="btn" type="submit">{{ __('admin.save_settings') }}</button>
            </form>
        </div>
    </div>
@endsection
