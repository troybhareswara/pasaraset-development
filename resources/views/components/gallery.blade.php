@props(['listing'])
@php
    $media = $listing->getMedia('gallery');
    $count = $media->count();
    $photos = $media->values()->map(fn ($m, $i) => [
        'thumb' => $m->getUrl('thumb'),
        'large' => $m->getUrl('large'),
        'alt' => __('site.gallery.photo_alt', ['title' => $listing->title, 'number' => $i + 1]),
    ])->all();
    $small = $media->slice(1, 4)->values();
    // Tata letak grid desktop menyesuaikan jumlah foto kecil (0–4).
    $smallSpan = fn (int $i) => match ($small->count()) {
        1 => 'col-span-2 row-span-2',
        2 => 'col-span-2',
        3 => $i === 0 ? 'col-span-2' : '',
        default => '',
    };
@endphp

@if ($count === 0)
    <div class="flex aspect-[16/9] items-center justify-center rounded-xl bg-charcoal-800 text-stone-400 lg:aspect-[21/9]">
        <x-heroicon-o-photo class="size-12" aria-hidden="true" />
        <span class="sr-only">{{ __('site.gallery.no_photo') }}</span>
    </div>
@else
    <div x-data="gallery(@js($photos))">
        {{-- Mobile: carousel geser dengan indikator --}}
        <div class="relative -mx-4 sm:-mx-6 lg:hidden">
            <div class="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                 @scroll.debounce.50ms="onCarouselScroll($el)"
                 aria-label="{{ __('site.gallery.region') }}" role="region" tabindex="0">
                @foreach ($photos as $i => $photo)
                    <button type="button" @click="opener = $el; open({{ $i }})" class="relative aspect-[4/3] w-full shrink-0 snap-center bg-charcoal-800"
                            aria-label="{{ __('site.gallery.open', ['number' => $i + 1, 'total' => $count]) }}">
                        <img src="{{ $photo['thumb'] }}" srcset="{{ $photo['thumb'] }} 640w, {{ $photo['large'] }} 1600w" sizes="100vw"
                             width="640" height="480" alt="{{ $photo['alt'] }}" class="size-full object-cover"
                             @if ($i === 0) fetchpriority="high" @else loading="lazy" decoding="async" @endif>
                    </button>
                @endforeach
            </div>
            <span class="pointer-events-none absolute bottom-3 right-3 rounded-md bg-stone-900/80 px-2 py-1 text-xs font-semibold tabular-nums text-white" aria-hidden="true">
                <span x-text="slide + 1">1</span>/{{ $count }}
            </span>
        </div>

        {{-- Desktop: 1 foto besar + grid 4 kecil --}}
        <div class="hidden h-[28rem] grid-cols-4 grid-rows-2 gap-2 overflow-hidden rounded-xl lg:grid xl:h-[32rem]">
            <button type="button" @click="opener = $el; open(0)" aria-label="{{ __('site.gallery.open', ['number' => 1, 'total' => $count]) }}"
                    @class(['group relative overflow-hidden bg-charcoal-800', 'col-span-4 row-span-2' => $count === 1, 'col-span-2 row-span-2' => $count > 1])>
                <img src="{{ $photos[0]['large'] }}" srcset="{{ $photos[0]['thumb'] }} 640w, {{ $photos[0]['large'] }} 1600w"
                     sizes="(min-width: 1280px) 640px, 50vw" width="1600" height="1200" fetchpriority="high"
                     alt="{{ $photos[0]['alt'] }}" class="size-full object-cover transition duration-200 group-hover:brightness-95">
            </button>
            @foreach ($small as $i => $m)
                <button type="button" @click="opener = $el; open({{ $i + 1 }})" aria-label="{{ __('site.gallery.open', ['number' => $i + 2, 'total' => $count]) }}"
                        class="group relative overflow-hidden bg-charcoal-800 {{ $smallSpan($i) }}">
                    <img src="{{ $photos[$i + 1]['thumb'] }}" width="640" height="480" loading="lazy" decoding="async"
                         alt="{{ $photos[$i + 1]['alt'] }}" class="size-full object-cover transition duration-200 group-hover:brightness-95">
                    @if ($loop->last && $count > 5)
                        <span class="absolute inset-0 flex items-center justify-center bg-stone-950/55 text-lg font-semibold text-white">
                            {{ __('site.gallery.more', ['count' => $count - 5]) }}
                        </span>
                    @endif
                </button>
            @endforeach
        </div>

        {{-- Lightbox: <dialog> native (fokus terkunci, Esc menutup) --}}
        <dialog x-ref="dialog" @close="onClose()" aria-label="{{ __('site.gallery.dialog', ['title' => $listing->title]) }}"
                @keydown.arrow-right.prevent="next()" @keydown.arrow-left.prevent="prev()"
                class="m-0 h-dvh max-h-none w-screen max-w-none bg-stone-950 p-0 text-white backdrop:bg-stone-950">
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between px-4 py-2">
                    <p class="text-sm font-medium tabular-nums" aria-live="polite">
                        {!! __('site.gallery.counter', ['current' => '<span x-text="index + 1"></span>', 'total' => $count]) !!}
                    </p>
                    <form method="dialog">
                        <button class="inline-flex size-11 items-center justify-center rounded-lg hover:bg-white/10" aria-label="{{ __('site.gallery.close') }}" autofocus>
                            <x-heroicon-o-x-mark class="size-6" aria-hidden="true" />
                        </button>
                    </form>
                </div>

                <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 pb-4 sm:px-16"
                     @touchstart.passive="touchStart($event)" @touchend="touchEnd($event)">
                    <img :src="photos[index].large" :alt="photos[index].alt" class="max-h-full max-w-full object-contain">

                    @if ($count > 1)
                        <button type="button" @click="prev()" aria-label="{{ __('site.gallery.previous') }}"
                                class="absolute left-2 top-1/2 inline-flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 hover:bg-white/20 sm:left-4">
                            <x-heroicon-o-chevron-left class="size-6" aria-hidden="true" />
                        </button>
                        <button type="button" @click="next()" aria-label="{{ __('site.gallery.next') }}"
                                class="absolute right-2 top-1/2 inline-flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 hover:bg-white/20 sm:right-4">
                            <x-heroicon-o-chevron-right class="size-6" aria-hidden="true" />
                        </button>
                    @endif
                </div>
            </div>
        </dialog>
    </div>
@endif
