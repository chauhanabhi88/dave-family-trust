@if ($paginator->hasPages())
    @php
        $window = \Illuminate\Pagination\UrlWindow::make($paginator);
        $elements = array_filter([$window['first'], is_array($window['slider']) ? '...' : null, $window['slider'], is_array($window['last']) ? '...' : null, $window['last']]);
    @endphp
    <nav role="navigation" aria-label="Pagination" class="flex flex-wrap items-center justify-center gap-2">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" class="inline-flex min-h-[44px] items-center rounded-md border border-border bg-surface-subtle px-4 text-sm font-bold text-text-subtle">Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-[44px] items-center rounded-md border border-border-strong bg-surface px-4 text-sm font-bold text-primary hover:bg-primary-soft">Previous</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span aria-hidden="true" class="px-1 text-text-subtle">&hellip;</span>
            @elseif (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="inline-flex size-11 items-center justify-center rounded-md bg-primary text-sm font-bold text-white">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="Go to page {{ $page }}" class="inline-flex size-11 items-center justify-center rounded-md border border-border-strong bg-surface text-sm font-bold text-primary hover:bg-primary-soft">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-[44px] items-center rounded-md border border-border-strong bg-surface px-4 text-sm font-bold text-primary hover:bg-primary-soft">Next</a>
        @else
            <span aria-disabled="true" class="inline-flex min-h-[44px] items-center rounded-md border border-border bg-surface-subtle px-4 text-sm font-bold text-text-subtle">Next</span>
        @endif
    </nav>
@endif
