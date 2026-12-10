@props(['listing'])
@php
    $title = $listing->displayTitle();
    $media = $listing->getMedia('gallery')->values();
    $photoTotal = $media->count();
    $photos = $media->map(fn ($m, $i) => [
        'id' => $i,
        'type' => 'photo',
        'n' => $i + 1,
        'thumb' => $m->getUrl('thumb'),
        'large' => $m->getUrl('large'),
        'alt' => __('site.gallery.photo_alt', ['title' => $title, 'number' => $i + 1]),
    ])->all();

    // Video (maksimal 1) selalu item pertama; sampulnya = gambar sampul atau foto cover (bisa kosong).
    $video = $listing->video();
    $poster = $video ? $listing->videoPosterUrl() : null;
    $videoItem = $video ? [
        'id' => 'video',
        'type' => 'video',
        'title' => $title,
        'thumb' => $poster,
        'large' => $poster,
        'poster' => $poster,
        'src' => $video->getUrl(),
        'alt' => __('site.gallery.video_alt', ['title' => $title]),
    ] : null;
    $items = array_values(array_filter([$videoItem, ...$photos]));
    $total = count($items);
@endphp

@if ($total === 0)
    <div class="flex aspect-[16/9] items-center justify-center rounded-xl bg-charcoal-800 text-stone-400 lg:aspect-[21/9]">
        <x-heroicon-o-photo class="size-12" aria-hidden="true" />
        <span class="sr-only">{{ __('site.gallery.no_photo') }}</span>
    </div>
@else
    <div x-data="gallery(@js($items))">
        {{-- Tab penyaring: hanya bila listing punya video (butuh JS; tanpa JS galeri tampil lengkap). --}}
        @if ($videoItem)
            <div role="group" aria-label="{{ __('site.gallery.filters') }}" x-cloak class="mb-3 flex flex-wrap gap-2">
                @foreach (array_filter([
                    'all' => [__('site.gallery.tab_all', ['count' => $total]), true],
                    'photo' => [__('site.gallery.tab_photos', ['count' => $photoTotal]), $photoTotal > 0],
                    'video' => [__('site.gallery.tab_video', ['count' => 1]), true],
                ], fn ($tab) => $tab[1]) as $key => [$tabLabel])
                    <button type="button" @click="filter = '{{ $key }}'" :aria-pressed="filter === '{{ $key }}'"
                            class="inline-flex min-h-11 items-center rounded-full border border-charcoal-950/15 px-4 text-[0.8125rem] font-medium text-charcoal-950 transition-colors hover:border-charcoal-950 aria-pressed:border-charcoal-950 aria-pressed:bg-charcoal-950 aria-pressed:text-offwhite motion-reduce:transition-none">
                        {{ $tabLabel }}
                    </button>
                @endforeach
            </div>
        @endif

        {{-- Mobile: carousel geser dengan indikator --}}
        <div class="relative -mx-4 sm:-mx-6 lg:hidden">
            <div x-ref="scroller" class="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                 @scroll.debounce.50ms="onCarouselScroll($el)"
                 aria-label="{{ __('site.gallery.region') }}" role="region" tabindex="0">
                @foreach ($items as $i => $item)
                    @if ($item['type'] === 'video')
                        {{-- Di HP video diputar di lightbox --}}
                        <button type="button" x-show="show('video')" @click="opener = $el; open('video', true)" class="group relative aspect-[4/3] w-full shrink-0 snap-center bg-charcoal-800"
                                aria-label="{{ __('site.gallery.play', ['title' => $title]) }}">
                            @if ($item['thumb'])
                                <img src="{{ $item['thumb'] }}" alt="" width="640" height="480" class="size-full object-cover" @if ($i === 0) fetchpriority="high" @endif>
                            @endif
                            <x-gallery.play />
                        </button>
                    @else
                        <button type="button" x-show="show('photo')" @click="opener = $el; open({{ $item['id'] }})" class="relative aspect-[4/3] w-full shrink-0 snap-center bg-charcoal-800"
                                aria-label="{{ __('site.gallery.open', ['number' => $item['n'], 'total' => $photoTotal]) }}">
                            <img src="{{ $item['thumb'] }}" srcset="{{ $item['thumb'] }} 640w, {{ $item['large'] }} 1600w" sizes="100vw"
                                 width="640" height="480" alt="{{ $item['alt'] }}" class="size-full object-cover"
                                 @if ($i === 0) fetchpriority="high" @else loading="lazy" decoding="async" @endif>
                        </button>
                    @endif
                @endforeach
            </div>
            <span class="pointer-events-none absolute bottom-3 right-3 rounded-md bg-stone-900/80 px-2 py-1 text-xs font-semibold tabular-nums text-white" aria-hidden="true">
                <span x-text="slide + 1">1</span>/<span x-text="visible.length">{{ $total }}</span>
            </span>
        </div>

        {{-- Desktop: 1 tile besar + grid 4 kecil. Dengan video: satu grid per tab (Semua, Foto, Video). --}}
        @if ($videoItem)
            <x-gallery.mosaic x-show="filter === 'all'" x-transition:enter="transition-opacity duration-300 ease-out-quint" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" :tiles="$items" :photo-total="$photoTotal" />
            @if ($photoTotal > 0)
                <x-gallery.mosaic x-show="filter === 'photo'" x-cloak x-transition:enter="transition-opacity duration-300 ease-out-quint" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" :tiles="$photos" :photo-total="$photoTotal" />
            @endif
            <x-gallery.mosaic x-show="filter === 'video'" x-cloak x-transition:enter="transition-opacity duration-300 ease-out-quint" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" :tiles="[$videoItem]" :photo-total="$photoTotal" />
        @else
            <x-gallery.mosaic :tiles="$photos" :photo-total="$photoTotal" />
        @endif

        {{-- Lightbox: <dialog> native (fokus terkunci, Esc menutup) --}}
        <dialog x-ref="dialog" @close="onClose()" aria-label="{{ __('site.gallery.dialog', ['title' => $title]) }}"
                @keydown.arrow-right.prevent="next()" @keydown.arrow-left.prevent="prev()"
                class="pa-dialog m-0 h-dvh max-h-none w-screen max-w-none bg-stone-950 p-0 text-white backdrop:bg-stone-950">
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between px-4 py-2">
                    <p class="text-sm font-medium tabular-nums" aria-live="polite">
                        {!! __('site.gallery.counter', ['current' => '<span x-text="index + 1"></span>', 'total' => '<span x-text="visible.length"></span>']) !!}
                    </p>
                    <form method="dialog">
                        <button class="inline-flex size-11 items-center justify-center rounded-lg hover:bg-white/10" aria-label="{{ __('site.gallery.close') }}" autofocus>
                            <x-heroicon-o-x-mark class="size-6" aria-hidden="true" />
                        </button>
                    </form>
                </div>

                <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 pb-4 sm:px-16"
                     @touchstart.passive="touchStart($event)" @touchend="touchEnd($event)">
                    <template x-if="current.type === 'photo'">
                        <img :src="current.large" :alt="current.alt" class="max-h-full max-w-full object-contain">
                    </template>
                    <template x-if="current.type === 'video'">
                        {{-- Tanpa autoplay: .play() hanya dipanggil dari klik tombol play. x-if membuang elemen saat pindah item. --}}
                        <video x-ref="lbVideo" controls playsinline preload="none" :src="current.src" :poster="current.poster || null" :aria-label="current.title"
                               class="max-h-full max-w-full bg-black">{{ __('site.gallery.video_unsupported') }}</video>
                    </template>

                    <button type="button" x-show="visible.length > 1" @click="prev()" aria-label="{{ __('site.gallery.previous') }}"
                            class="absolute left-2 top-1/2 inline-flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 transition-colors duration-200 hover:bg-white/20 sm:left-4">
                        <x-heroicon-o-chevron-left class="size-6" aria-hidden="true" />
                    </button>
                    <button type="button" x-show="visible.length > 1" @click="next()" aria-label="{{ __('site.gallery.next') }}"
                            class="absolute right-2 top-1/2 inline-flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 transition-colors duration-200 hover:bg-white/20 sm:right-4">
                        <x-heroicon-o-chevron-right class="size-6" aria-hidden="true" />
                    </button>
                </div>
            </div>
        </dialog>
    </div>
@endif
