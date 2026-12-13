@extends('layouts.admin')

@section('content')
    <div class="admin-header">
        <h1>{{ __('admin.plugins') }}</h1>
    </div>

    <div class="alert alert-warning">{{ __('admin.plugin_warning') }}</div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('admin.plugin') }}</th><th>{{ __('common.status') }}</th><th>{{ __('admin.version') }}</th><th></th></tr></thead>
            <tbody>
                @forelse($plugins as $plugin)
                    <tr>
                        <td>
                            <strong>{{ $plugin['name'] }}</strong>
                            <div class="small muted">{{ $plugin['plugin_id'] }} · {{ $plugin['author'] }}</div>
                        </td>
                        <td><span class="badge {{ $plugin['status'] === 'active' ? 'badge-success' : '' }}">{{ $plugin['status'] }}</span></td>
                        <td>{{ $plugin['version'] }}</td>
                        <td class="flex gap-1">
                            @if($plugin['status'] === 'active')
                                <form method="post" action="{{ route('admin.plugins.deactivate', ['plugin' => $plugin['plugin_id']]) }}">
                                    @csrf
                                    <button class="btn btn-secondary btn-sm" type="submit">{{ __('admin.deactivate_plugin') }}</button>
                                </form>
                            @else
                                <form method="post" action="{{ route('admin.plugins.activate', ['plugin' => $plugin['plugin_id']]) }}">
                                    @csrf
                                    <button class="btn btn-sm" type="submit">{{ __('admin.activate_plugin') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted text-center">{{ __('admin.no_plugins') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(!empty($manifests))
        <h2 class="mt-4 mb-2" style="font-size:1.1rem">{{ __('admin.discovered_plugins') }}</h2>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ __('common.name') }}</th><th>ID</th><th>{{ __('admin.version') }}</th><th>{{ __('admin.plugin_requirements') }}</th></tr></thead>
                <tbody>
                    @foreach($manifests as $id => $manifest)
                        <tr>
                            <td>{{ $manifest['name'] ?? $id }}</td>
                            <td><code>{{ $id }}</code></td>
                            <td>{{ $manifest['version'] ?? '—' }}</td>
                            <td class="small muted">PHP {{ $manifest['requires']['php'] ?? '—' }} · CMS {{ $manifest['requires']['cms'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
