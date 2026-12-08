@props(['items']) {{-- [label => url|null], item terakhir = halaman ini --}}
@php
    // HP: cukup satu tautan kembali ke kategori (butir ke-2 setelah Beranda), agar tidak pecah dua baris.
    $labels = array_keys($items);
    $backUrl = count($items) > 2 ? $items[$labels[1]] : null;
@endphp
<nav aria-label="Breadcrumb" {{ $attributes }}>
    @if ($backUrl)
        <a href="{{ $backUrl }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-stone-300 hover:text-gold-300 sm:hidden">
            <x-heroicon-o-arrow-left class="size-4 shrink-0" aria-hidden="true" />
            {{ $labels[1] }}
        </a>
    @endif
    <ol @class(['flex-wrap items-center gap-x-1 text-sm text-stone-400', 'hidden sm:flex' => $backUrl, 'flex' => ! $backUrl])>
        @foreach ($items as $label => $url)
            <li class="flex min-w-0 items-center gap-x-1">
                @if (! $loop->first)
                    <x-heroicon-o-chevron-right class="size-4 shrink-0 text-stone-500" aria-hidden="true" />
                @endif
                @if ($url && ! $loop->last)
                    <a href="{{ $url }}" class="inline-flex min-h-11 items-center hover:text-gold-300">{{ $label }}</a>
                @else
                    <span aria-current="page" class="truncate py-3 font-medium text-offwhite">{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
