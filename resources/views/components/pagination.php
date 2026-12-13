@if($paginator instanceof \App\Core\Paginator && $paginator->hasPages())
    <nav class="pagination" aria-label="{{ __('pagination.pagination') }}">
        @if($paginator->previousPage() !== null)
            <a href="{{ url($paginator->url($paginator->previousPage())) }}" rel="prev" aria-label="{{ __('pagination.previous') }}">{!! icon('chevron-left', 'icon', 16) !!}</a>
        @else
            <span class="disabled" aria-hidden="true">{!! icon('chevron-left', 'icon', 16) !!}</span>
        @endif

        @foreach($paginator->window() as $page)
            @if($page === null)
                <span class="disabled" aria-hidden="true">…</span>
            @elseif($page === $paginator->currentPage)
                <span class="current" aria-current="page">{{ $page }}</span>
            @else
                <a href="{{ url($paginator->url($page)) }}">{{ $page }}</a>
            @endif
        @endforeach

        @if($paginator->nextPage() !== null)
            <a href="{{ url($paginator->url($paginator->nextPage())) }}" rel="next" aria-label="{{ __('pagination.next') }}">{!! icon('chevron-right', 'icon', 16) !!}</a>
        @else
            <span class="disabled" aria-hidden="true">{!! icon('chevron-right', 'icon', 16) !!}</span>
        @endif

        <span class="info">{{ __('pagination.showing', ['from' => $paginator->from(), 'to' => $paginator->to(), 'total' => $paginator->total]) }}</span>
    </nav>
@endif
