@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('site.pagination.label') }}" class="flex items-center justify-between gap-2">
        @php $btn = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border px-3 text-sm font-semibold'; @endphp

        @if ($paginator->onFirstPage())
            <span class="{{ $btn }} border-white/5 text-stone-500" aria-disabled="true">{{ __('site.pagination.previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $btn }} border-white/15 bg-charcoal-900 text-stone-200 hover:border-gold-500/60 hover:text-offwhite">{{ __('site.pagination.previous') }}</a>
        @endif

        <ul class="hidden items-center gap-1 sm:flex">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="px-2 text-stone-400">{{ $element }}</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="{{ $btn }} border-gold-500/60 bg-gold-500/15 text-gold-200">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="{{ __('site.pagination.page', ['page' => $page]) }}" class="{{ $btn }} border-white/15 bg-charcoal-900 text-stone-200 hover:border-gold-500/60 hover:text-offwhite">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ul>
        <p class="text-sm text-stone-400 sm:hidden">{{ __('site.pagination.page_of', ['page' => $paginator->currentPage(), 'total' => $paginator->lastPage()]) }}</p>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $btn }} border-white/15 bg-charcoal-900 text-stone-200 hover:border-gold-500/60 hover:text-offwhite">{{ __('site.pagination.next') }}</a>
        @else
            <span class="{{ $btn }} border-white/5 text-stone-500" aria-disabled="true">{{ __('site.pagination.next') }}</span>
        @endif
    </nav>
@endif
