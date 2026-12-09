@props(['items', 'tone' => 'light']) {{-- [label => url|null], item terakhir = halaman ini; tone: light (permukaan terang) | dark --}}
@php
    // HP: cukup satu tautan kembali ke kategori (butir ke-2 setelah Beranda), agar tidak pecah dua baris.
    $labels = array_keys($items);
    $backUrl = count($items) > 2 ? $items[$labels[1]] : null;
    $dark = $tone === 'dark';
@endphp
<nav aria-label="Breadcrumb" {{ $attributes }}>
    @if ($backUrl)
        <a href="{{ $backUrl }}" @class(['inline-flex min-h-11 items-center gap-2 text-sm font-medium sm:hidden', 'text-mist hover:text-gold-200' => $dark, 'text-muted hover:text-charcoal-950' => ! $dark])>
            <x-heroicon-o-arrow-left class="size-4 shrink-0" aria-hidden="true" />
            {{ $labels[1] }}
        </a>
    @endif
    <ol @class(['flex-wrap items-center gap-x-1 text-[0.8125rem]', $dark ? 'text-mist' : 'text-muted', 'hidden sm:flex' => $backUrl, 'flex' => ! $backUrl])>
        @foreach ($items as $label => $url)
            <li class="flex min-w-0 items-center gap-x-1">
                @if (! $loop->first)
                    <span class="px-1 opacity-60" aria-hidden="true">/</span>
                @endif
                @if ($url && ! $loop->last)
                    <a href="{{ $url }}" @class(['inline-flex min-h-11 items-center', 'hover:text-gold-200' => $dark, 'hover:text-charcoal-950' => ! $dark])>{{ $label }}</a>
                @else
                    <span aria-current="page" @class(['truncate py-3 font-medium', $dark ? 'text-offwhite' : 'text-charcoal-950'])>{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
