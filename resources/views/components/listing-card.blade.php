@props(['listing', 'heading' => 'h3'])
@php
    use App\Enums\PropertyStatus;
    use App\Models\Property;
    use App\Support\Money;

    $cover = $listing->cover();
    // Redesign Figma: harga utama tebal, satuan sewa/are lebih kecil dan redup ("Rp 15 jt /bulan").
    [$priceMain, $priceUnit] = $listing instanceof Property
        ? [Money::short($listing->price), $listing->price_unit->suffix()]
        : [$listing->formattedPrice(), ''];
    // Spesifikasi dibaca utuh tanpa singkatan luas: "300 m² tanah · 180 m² bangunan · 2 KT".
    $specWord = fn (array $spec) => match ($spec['short']) {
        __('site.spec.land_area_short') => __('site.spec.card_land'),
        __('site.spec.building_area_short') => __('site.spec.card_building'),
        default => $spec['short'],
    };
@endphp
{{-- Kartu untuk semua listing (App\Contracts\Listing: properti & aset). Seluruh card satu link (§6.4).
     Redesign Figma: kartu putih di permukaan terang, chip di atas foto, harga tebal, ringkasan spesifikasi di bawah garis. --}}
<a href="{{ $listing->url() }}"
   class="group relative flex h-full flex-col overflow-hidden rounded-sm bg-white text-charcoal-950 ring-1 ring-charcoal-950/10 transition duration-300 ease-out-quint hover:-translate-y-0.5 hover:ring-gold-500/45 hover:shadow-[0_18px_40px_-12px] hover:shadow-charcoal-950/20 motion-reduce:hover:translate-y-0">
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

    <div class="@container flex flex-1 flex-col px-4 pt-4 pb-5 sm:px-5">
        <p class="flex items-center gap-1.5 text-[0.8125rem] font-medium text-muted">
            <x-heroicon-o-map-pin class="size-4 shrink-0" aria-hidden="true" />
            {{ $listing->location() }}
        </p>
        <{{ $heading }} class="mt-1.5 line-clamp-2 text-[1.0625rem] leading-6 font-semibold text-pretty transition-colors duration-300 group-hover:text-gold-800">{{ $listing->displayTitle() }}</{{ $heading }}>
        <p class="mt-2 mb-4 flex flex-wrap items-baseline gap-x-2">
            <span class="text-xl font-semibold tabular-nums">
                {{ $priceMain }}
                @if ($priceUnit)
                    <span class="text-[0.8125rem] font-medium text-muted">{{ $priceUnit }}</span>
                @endif
            </span>
            @if ($listing->is_negotiable && ! $listing->isClosed())
                <span class="text-[0.8125rem] font-medium text-gold-700">{{ __('site.listing.nego') }}</span>
            @endif
        </p>

        @if ($specs = array_slice($listing->cardSpecs(), 0, 3))
            {{-- Maksimal 3 spesifikasi dalam satu baris (tanpa turun baris), dipisah titik tengah.
                 Container query: kartu sempit (grid 3 kolom di laptop kecil, HP kecil) memakai bentuk pendek "LT 200 m²",
                 kartu lebar memakai bentuk lengkap "200 m² tanah", jadi baris tidak pernah terpotong. --}}
            <ul class="mt-auto flex flex-nowrap gap-x-1.5 overflow-hidden whitespace-nowrap border-t border-charcoal-950/10 pt-3 text-xs tabular-nums text-muted @[19rem]:gap-x-2 @[19rem]:text-[0.8125rem]">
                @foreach ($specs as $spec)
                    @php $word = $specWord($spec); @endphp
                    <li title="{{ $spec['label'] }}" class="not-first:before:mr-1.5 not-first:before:content-['·'] @[19rem]:not-first:before:mr-2">
                        @if ($spec['short'] !== '' && $word !== $spec['short'])
                            <span class="hidden @[17rem]:inline">{{ $spec['card'] }} {{ $word }}</span><span class="@[17rem]:hidden">{{ $spec['short'] }} {{ $spec['card'] }}</span>
                        @else
                            {{ trim($spec['card'].' '.$word) }}
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</a>
