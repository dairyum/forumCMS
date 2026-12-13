@if(isset($stats))
<div class="widget">
    <h2 class="widget-title">{!! icon('chart', 'icon', 16) !!} {{ __('common.statistics') }}</h2>
    <div class="widget-body">
        <div class="stat-grid">
            <div class="stat-box"><strong>{{ format_number($stats['topics']) }}</strong><span>{{ __('common.topics') }}</span></div>
            <div class="stat-box"><strong>{{ format_number($stats['posts']) }}</strong><span>{{ __('common.posts') }}</span></div>
            <div class="stat-box"><strong>{{ format_number($stats['members']) }}</strong><span>{{ __('nav.members') }}</span></div>
            <div class="stat-box"><strong>{{ format_number($stats['forums']) }}</strong><span>{{ __('forum.forums') }}</span></div>
        </div>
        @if(!empty($stats['latest_member']))
            <p class="small muted mt-3 mb-0">{{ __('common.welcome') }}:
                <a href="{{ route('profile.show', ['username' => $stats['latest_member']['username']]) }}">{{ $stats['latest_member']['display_name'] ?: $stats['latest_member']['username'] }}</a>
            </p>
        @endif
    </div>
</div>
@endif
