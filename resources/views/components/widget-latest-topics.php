@if(!empty($latestTopics))
<div class="widget">
    <h2 class="widget-title">{!! icon('activity', 'icon', 16) !!} {{ __('forum.sort_latest') }}</h2>
    <div class="widget-body">
        <ul class="widget-list">
            @foreach($latestTopics as $topic)
                <li>
                    <a href="{{ route('topic.show', ['id' => $topic['id'], 'slug' => $topic['slug']]) }}">{{ $topic['title'] }}</a>
                    <span class="meta">{{ $topic['forum_name'] }} · {{ time_ago($topic['last_post_at']) }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</div>
@endif
