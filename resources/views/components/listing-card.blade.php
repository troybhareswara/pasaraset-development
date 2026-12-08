@props(['listing', 'heading' => 'h3'])
@php
    use App\Enums\PropertyStatus;
    $cover = $listing->cover();
@endphp
{{-- Kartu untuk semua listing (App\Contracts\Listing: properti & aset). Seluruh card satu link (§6.4). --}}
<a href="{{ $listing->url() }}"
   class="group relative flex h-full flex-col overflow-hidden rounded-md bg-charcoal-900 ring-1 ring-white/[0.06] transition duration-500 ease-out-quint hover:-translate-y-1 hover:ring-gold-500/40 hover:shadow-2xl hover:shadow-black/40 motion-reduce:hover:translate-y-0">
    <div class="relative aspect-[4/3] overflow-hidden bg-charcoal-800">
        @if ($cover)
            <img src="{{ $cover->getUrl('thumb') }}"
                 srcset="{{ $cover->getUrl('thumb') }} 640w, {{ $cover->getUrl('large') }} 1600w"
                 sizes="(min-width: 1280px) 400px, (min-width: 640px) 50vw, 100vw"
                 width="640" height="480" loading="lazy" decoding="async"
                 alt="{{ $listing->displayTitle() }}"
                 class="size-full object-cover transition-transform duration-700 ease-out-quint group-hover:scale-[1.04] motion-reduce:group-hover:scale-100">
            <div class="absolute inset-x-0 bottom-0 h-1/3 bg-linear-to-t from-charcoal-900/70 to-transparent" aria-hidden="true"></div>
        @else
            <div class="flex size-full items-center justify-center text-stone-400">
                <x-heroicon-o-photo class="size-10" aria-hidden="true" />
            </div>
        @endif

        <div class="absolute left-3 top-3 flex flex-wrap gap-1.5">
            @foreach ($listing->badges() as $badge)
                <x-badge tone="white">{{ $badge }}</x-badge>
            @endforeach
        </div>

        @if ($listing->hasVideo())
            <span class="absolute bottom-3 left-3 inline-flex items-center gap-1 rounded-md bg-charcoal-950/80 px-2 py-1 text-[0.6875rem] font-semibold tracking-wider text-white uppercase">
                <x-heroicon-s-play class="size-3 text-gold-300" aria-hidden="true" />
                {{ __('site.gallery.video') }}
            </span>
        @endif

        @if ($listing->isClosed())
            <div class="absolute inset-0 flex items-center justify-center bg-charcoal-950/55">
                <x-badge tone="dark" class="px-3 py-1.5">{{ $listing->status->getLabel() }}</x-badge>
            </div>
        @elseif ($listing->status === PropertyStatus::Reserved)
            <x-badge tone="booking" class="absolute right-3 top-3 bg-charcoal-950/80">{{ __('site.listing.booking') }}</x-badge>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-5">
        <{{ $heading }} class="heading line-clamp-2 text-xl leading-snug text-pretty transition-colors group-hover:text-gold-200">{{ $listing->displayTitle() }}</{{ $heading }}>
        <p class="mt-1.5 flex items-center gap-1.5 text-sm text-stone-400">
            <x-heroicon-o-map-pin class="size-4 shrink-0" aria-hidden="true" />
            {{ $listing->location() }}
        </p>
        <p class="mb-4 mt-3 flex flex-wrap items-baseline gap-x-2">
            <span class="text-lg font-semibold tabular-nums text-gold-300">{{ $listing->formattedPrice() }}</span>
            @if ($listing->is_negotiable && ! $listing->isClosed())
                <span class="text-xs font-medium text-stone-400">{{ __('site.listing.nego') }}</span>
            @endif
        </p>

        @if ($specs = array_slice($listing->cardSpecs(), 0, 3))
            {{-- Maksimal 3 spesifikasi dalam satu baris (tanpa turun baris). --}}
            <ul class="mt-auto flex flex-nowrap gap-x-4 overflow-hidden whitespace-nowrap border-t border-white/10 pt-3 text-sm tabular-nums text-stone-300">
                @foreach ($specs as $spec)
                    <li title="{{ $spec['label'] }}">
                        <span class="text-[0.6875rem] font-semibold tracking-wider text-stone-400" aria-hidden="true">{{ $spec['short'] }}</span>
                        <span class="sr-only">{{ $spec['label'] }}</span>
                        {{ $spec['card'] }}
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</a>
