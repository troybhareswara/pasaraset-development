@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('site.pagination.label') }}" class="flex items-center justify-between gap-2">
        @php $btn = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-sm border px-3 text-sm font-semibold'; @endphp

        @if ($paginator->onFirstPage())
            <span class="{{ $btn }} border-charcoal-950/10 text-charcoal-950/40" aria-disabled="true">{{ __('site.pagination.previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $btn }} border-charcoal-950/15 bg-white text-charcoal-950 hover:border-charcoal-950">{{ __('site.pagination.previous') }}</a>
        @endif

        <ul class="hidden items-center gap-1 sm:flex">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="px-2 text-muted">{{ $element }}</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="{{ $btn }} border-charcoal-950 bg-charcoal-950 text-gold-200">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="{{ __('site.pagination.page', ['page' => $page]) }}" class="{{ $btn }} border-charcoal-950/15 bg-white text-charcoal-950 hover:border-charcoal-950">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ul>
        <p class="text-sm text-muted sm:hidden">{{ __('site.pagination.page_of', ['page' => $paginator->currentPage(), 'total' => $paginator->lastPage()]) }}</p>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $btn }} border-charcoal-950/15 bg-white text-charcoal-950 hover:border-charcoal-950">{{ __('site.pagination.next') }}</a>
        @else
            <span class="{{ $btn }} border-charcoal-950/10 text-charcoal-950/40" aria-disabled="true">{{ __('site.pagination.next') }}</span>
        @endif
    </nav>
@endif
