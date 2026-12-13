@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <h1>{{ __('admin.languages') }}</h1>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('common.language') }}</th><th>{{ __('common.name') }}</th><th>{{ __('admin.translations') }}</th><th>{{ __('common.status') }}</th><th></th></tr></thead>
            <tbody>
                @foreach($languages as $language)
                    <tr>
                        <td>
                            <strong>{{ strtoupper($language['code']) }}</strong>
                            @if((int)$language['is_default'] === 1)<span class="badge badge-success">{{ __('common.active') }}</span>@endif
                        </td>
                        <td>{{ $language['native_name'] }} <span class="small muted">({{ $language['name'] }})</span></td>
                        <td>{{ isset($counts[$language['code']]) ? format_number($counts[$language['code']]) : '—' }} DB</td>
                        <td><span class="badge {{ (int)$language['is_active'] === 1 ? 'badge-success' : '' }}">{{ (int)$language['is_active'] === 1 ? __('common.active') : __('common.inactive') }}</span></td>
                        <td class="flex gap-1">
                            @if((int)$language['is_default'] === 0)
                                <form method="post" action="{{ route('admin.languages.default', ['code' => $language['code']]) }}">
                                    @csrf
                                    <button class="btn btn-secondary btn-sm" type="submit">{{ __('admin.make_default') }}</button>
                                </form>
                                <form method="post" action="{{ route('admin.languages.toggle', ['code' => $language['code']]) }}">
                                    @csrf
                                    <button class="btn btn-ghost btn-sm" type="submit">{{ (int)$language['is_active'] === 1 ? __('common.disable') : __('common.enable') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="alert alert-info mt-4">{{ __('admin.language_files_hint') }}</div>
@endsection
