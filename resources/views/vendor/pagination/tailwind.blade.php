@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex items-center justify-between gap-2">
        @php $btn = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border px-3 text-sm font-semibold'; @endphp

        @if ($paginator->onFirstPage())
            <span class="{{ $btn }} border-stone-200 text-stone-400" aria-disabled="true">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $btn }} border-stone-300 bg-white text-stone-800 hover:bg-stone-50">Sebelumnya</a>
        @endif

        <ul class="hidden items-center gap-1 sm:flex">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="px-2 text-stone-500">{{ $element }}</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="{{ $btn }} border-brand-600 bg-brand-600 text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="Halaman {{ $page }}" class="{{ $btn }} border-stone-300 bg-white text-stone-800 hover:bg-stone-50">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ul>
        <p class="text-sm text-stone-600 sm:hidden">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</p>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $btn }} border-stone-300 bg-white text-stone-800 hover:bg-stone-50">Berikutnya</a>
        @else
            <span class="{{ $btn }} border-stone-200 text-stone-400" aria-disabled="true">Berikutnya</span>
        @endif
    </nav>
@endif
