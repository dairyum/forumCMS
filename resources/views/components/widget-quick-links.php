<div class="widget">
    <h2 class="widget-title">{!! icon('link', 'icon', 16) !!} {{ __('nav.quick_links') }}</h2>
    <div class="widget-body">
        <ul class="widget-list">
            <li><a href="{{ route('members.index') }}">{!! icon('users', 'icon', 16) !!} {{ __('nav.members') }}</a></li>
            <li><a href="{{ route('search.index') }}">{!! icon('search', 'icon', 16) !!} {{ __('nav.search') }}</a></li>
            <li><a href="{{ url('/pages/rules') }}">{!! icon('info', 'icon', 16) !!} {{ __('common.rules') }}</a></li>
            <li><a href="{{ url('/pages/terms-of-service') }}">{!! icon('shield', 'icon', 16) !!} {{ __('common.terms') }}</a></li>
            <li><a href="{{ url('/pages/privacy-policy') }}">{!! icon('shield', 'icon', 16) !!} {{ __('common.privacy') }}</a></li>
        </ul>
    </div>
</div>
