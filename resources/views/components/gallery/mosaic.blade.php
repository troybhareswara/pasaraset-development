@props(['tiles', 'photoTotal'])
@php
    // Grid desktop: 1 tile besar + sampai 4 kecil; tata letak menyesuaikan jumlah tile kecil (0–4).
    $count = count($tiles);
    $big = $tiles[0];
    $small = array_slice($tiles, 1, 4);
    $smallSpan = fn (int $i) => match (count($small)) {
        1 => 'col-span-2 row-span-2',
        2 => 'col-span-2',
        3 => $i === 0 ? 'col-span-2' : '',
        default => '',
    };
    $label = fn (array $t) => $t['type'] === 'video'
        ? __('site.gallery.play', ['title' => $t['title']])
        : __('site.gallery.open', ['number' => $t['n'], 'total' => $photoTotal]);
@endphp
<div {{ $attributes->class('hidden h-[28rem] grid-cols-4 grid-rows-2 gap-2 overflow-hidden rounded-sm lg:grid xl:h-[34rem]') }}>
    @if ($big['type'] === 'video')
        {{-- Video diputar di tempat (desktop); tanpa autoplay dan tanpa preload sampai tombol play ditekan. --}}
        <div x-data="{ playing: false }" @class(['relative overflow-hidden bg-charcoal-800', 'col-span-4 row-span-2' => $count === 1, 'col-span-2 row-span-2' => $count > 1])>
            <video x-show="playing" x-cloak controls playsinline preload="none" @if ($big['poster']) poster="{{ $big['poster'] }}" @endif src="{{ $big['src'] }}"
                   aria-label="{{ $big['title'] }}" class="size-full bg-black object-contain">
                {{ __('site.gallery.video_unsupported') }}
            </video>
            <button type="button" x-show="! playing" @click="playing = true; $nextTick(() => $el.parentElement.querySelector('video').play().catch(() => {}))"
                    aria-label="{{ $label($big) }}" class="group absolute inset-0 focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-gold-300">
                @if ($big['poster'])
                    <img src="{{ $big['poster'] }}" alt="" width="1600" height="1200" class="size-full object-cover">
                @endif
                <x-gallery.play />
            </button>
        </div>
    @else
        <button type="button" @click="opener = $el; open({{ $big['id'] }})" aria-label="{{ $label($big) }}"
                @class(['group relative overflow-hidden bg-charcoal-800', 'col-span-4 row-span-2' => $count === 1, 'col-span-2 row-span-2' => $count > 1])>
            <img src="{{ $big['large'] }}" srcset="{{ $big['thumb'] }} 640w, {{ $big['large'] }} 1600w"
                 sizes="(min-width: 1280px) 640px, 50vw" width="1600" height="1200" fetchpriority="high"
                 alt="{{ $big['alt'] }}" class="size-full object-cover transition duration-700 ease-out-quint group-hover:scale-[1.03] group-hover:brightness-95 motion-reduce:group-hover:scale-100">
        </button>
    @endif

    @foreach ($small as $i => $tile)
        <button type="button" @click="opener = $el; open({{ $tile['id'] }})" aria-label="{{ $label($tile) }}"
                class="group relative overflow-hidden bg-charcoal-800 {{ $smallSpan($i) }}">
            <img src="{{ $tile['thumb'] }}" width="640" height="480" loading="lazy" decoding="async"
                 alt="{{ $tile['alt'] }}" class="size-full object-cover transition duration-700 ease-out-quint group-hover:scale-[1.03] group-hover:brightness-95 motion-reduce:group-hover:scale-100">
            @if ($loop->last && $count > 5)
                <span class="absolute inset-0 flex items-center justify-center bg-charcoal-950/50 text-base font-semibold text-white">
                    {{ __('site.gallery.more', ['count' => $count - 5]) }}
                </span>
            @endif
        </button>
    @endforeach
</div>
