@props(['items']) {{-- [label => url|null], item terakhir = halaman ini --}}
<nav aria-label="Breadcrumb" {{ $attributes }}>
    <ol class="flex flex-wrap items-center gap-x-1 text-sm text-stone-600">
        @foreach ($items as $label => $url)
            <li class="flex min-w-0 items-center gap-x-1">
                @if (! $loop->first)
                    <x-heroicon-o-chevron-right class="size-4 shrink-0 text-stone-400" aria-hidden="true" />
                @endif
                @if ($url && ! $loop->last)
                    <a href="{{ $url }}" class="inline-flex min-h-11 items-center hover:text-brand-700 hover:underline">{{ $label }}</a>
                @else
                    <span aria-current="page" class="truncate py-3 font-medium text-stone-900">{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
