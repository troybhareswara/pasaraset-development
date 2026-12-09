@props(['listing', 'heading' => 'h3'])
@php
    use App\Enums\PropertyStatus;
    $cover = $listing->cover();
@endphp
{{-- Kartu untuk semua listing (App\Contracts\Listing: properti & aset). Seluruh card satu link (§6.4).
     Redesign Figma: kartu putih di permukaan terang, chip di atas foto, harga tebal, ringkasan spesifikasi di bawah garis. --}}
<a href="{{ $listing->url() }}"
   class="group relative flex h-full flex-col overflow-hidden rounded-sm bg-white text-charcoal-950 ring-1 ring-charcoal-950/10 transition duration-300 ease-out-quint hover:-translate-y-0.5 hover:shadow-[0_18px_40px_-12px] hover:shadow-charcoal-950/20 motion-reduce:hover:translate-y-0">
    <div class="relative aspect-[4/3] overflow-hidden bg-charcoal-900">
        @if ($cover)
            <img src="{{ $cover->getUrl('thumb') }}"
                 srcset="{{ $cover->getUrl('thumb') }} 640w, {{ $cover->getUrl('large') }} 1600w"
                 sizes="(min-width: 1280px) 400px, (min-width: 640px) 50vw, 100vw"
                 width="640" height="480" loading="lazy" decoding="async"
                 alt="{{ $listing->displayTitle() }}"
                 @class([
                     'size-full object-cover transition duration-700 ease-out-quint group-hover:scale-[1.03] motion-reduce:group-hover:scale-100',
                     'brightness-75 grayscale-[0.4]' => $listing->isClosed(),
                 ])>
        @else
            <div class="flex size-full items-center justify-center text-mist">
                <x-heroicon-o-photo class="size-10" aria-hidden="true" />
            </div>
        @endif

        <div class="absolute left-3.5 top-3.5 flex flex-wrap gap-1.5">
            @foreach ($listing->badges() as $badge)
                <x-badge tone="white">{{ $badge }}</x-badge>
            @endforeach
        </div>

        @if ($listing->hasVideo())
            <span class="chip absolute bottom-3.5 left-3.5">
                <x-heroicon-s-play class="size-3 text-gold-200" aria-hidden="true" />
                {{ __('site.gallery.video') }}
            </span>
        @endif

        @if ($listing->isClosed())
            <x-badge tone="dark" class="absolute right-3.5 top-3.5">{{ $listing->status->getLabel() }}</x-badge>
        @elseif ($listing->status === PropertyStatus::Reserved)
            <x-badge tone="gold" class="absolute right-3.5 top-3.5">{{ __('site.listing.booking') }}</x-badge>
        @endif
    </div>

    <div class="flex flex-1 flex-col px-5 pt-4 pb-5">
        <p class="flex items-center gap-1.5 text-[0.8125rem] font-medium text-muted">
            <x-heroicon-o-map-pin class="size-4 shrink-0" aria-hidden="true" />
            {{ $listing->location() }}
        </p>
        <{{ $heading }} class="mt-1.5 line-clamp-2 text-[1.0625rem] leading-6 font-semibold text-pretty">{{ $listing->displayTitle() }}</{{ $heading }}>
        <p class="mt-2 mb-4 flex flex-wrap items-baseline gap-x-2">
            <span class="text-xl font-semibold tabular-nums">{{ $listing->formattedPrice() }}</span>
            @if ($listing->is_negotiable && ! $listing->isClosed())
                <span class="text-[0.8125rem] font-medium text-gold-700">{{ __('site.listing.nego') }}</span>
            @endif
        </p>

        @if ($specs = array_slice($listing->cardSpecs(), 0, 3))
            {{-- Maksimal 3 spesifikasi dalam satu baris (tanpa turun baris). --}}
            <ul class="mt-auto flex flex-nowrap gap-x-4 overflow-hidden whitespace-nowrap border-t border-charcoal-950/10 pt-3 text-[0.8125rem] font-medium tabular-nums text-muted">
                @foreach ($specs as $spec)
                    <li title="{{ $spec['label'] }}">
                        <span class="text-[0.6875rem] font-semibold tracking-wider text-charcoal-900/70" aria-hidden="true">{{ $spec['short'] }}</span>
                        <span class="sr-only">{{ $spec['label'] }}</span>
                        {{ $spec['card'] }}
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</a>
