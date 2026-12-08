@extends('layouts.app')

@php
    use App\Support\Money;
    $waLinks = \App\Support\WhatsApp::listingLinks($property);
    $specs = $property->detailSpecs();
    $facilities = $property->facilityList();
    $legal = array_filter([
        __('site.detail.certificate') => $property->certificate?->getLabel(),
        __('site.detail.lease') => $property->leaseLabel(),
        __('site.detail.zoning') => $property->property_type->hasField('zoning') ? $property->zoning?->getLabel() : null,
    ]);
    $perAre = $property->pricePerAre();
@endphp

@section('seo')
    <x-seo
        :title="$property->displayMetaTitle() ?: $property->displayTitle().' – '.$property->formattedPrice().' | '.\App\Support\Settings::get('site_name')"
        :description="$property->displayMetaDescription() ?: $property->displayDescriptionText(155)"
        :canonical="localized_route('properties.show', $property)"
        :image="$property->cover()?->getUrl('og')"
        type="article"
        :schema="array_filter([$property->schema(), $property->videoSchema()])" />
@endsection

@section('content')
    {{-- Ruang untuk bar WhatsApp sticky di mobile --}}
    <div class="mx-auto max-w-7xl px-4 pt-4 pb-28 sm:px-6 lg:px-8 lg:pb-20">
        <x-breadcrumb class="py-2" :items="[
            __('site.nav.home') => localized_route('home'),
            __('site.nav.properties') => localized_route('properties.index'),
            $property->property_type->getLabel() => localized_route('properties.index', ['jenis' => $property->property_type->slug()]),
            $property->displayTitle() => null,
        ]" />

        <x-gallery :listing="$property" />

        <div class="mt-6 grid gap-8 lg:mt-8 lg:grid-cols-3 lg:gap-12">
            {{-- Kepala listing --}}
            <header class="lg:col-span-2">
                <div class="flex flex-wrap gap-2">
                    <x-badge tone="neutral">{{ $property->listing_type->getLabel() }}</x-badge>
                    <x-badge tone="neutral">{{ $property->property_type->getLabel() }}</x-badge>
                    <x-status-badge :status="$property->status" />
                </div>
                <h1 class="heading mt-4 text-4xl leading-[1.08] sm:text-5xl">{{ $property->displayTitle() }}</h1>
                <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-stone-400">
                    <span class="flex items-center gap-1.5">
                        <x-heroicon-o-map-pin class="size-5 shrink-0" aria-hidden="true" />
                        {{ $property->location() }}
                    </span>
                    <span class="text-sm">{{ __('site.listing.code') }} <span class="font-semibold text-stone-200">{{ $property->code }}</span></span>
                </p>
            </header>

            {{-- Panel harga (sticky di desktop): zona brand charcoal agar aksi utama menonjol di antara konten terang. --}}
            <aside class="lg:col-start-3 lg:row-span-2 lg:row-start-1" aria-label="{{ __('site.listing.price_and_contact') }}">
                <div class="relative overflow-hidden rounded-md bg-charcoal-900 p-5 text-white ring-1 ring-gold-500/25 sm:p-7 lg:sticky lg:top-28">
                    <div class="absolute inset-x-0 top-0 h-px bg-gold-metal" aria-hidden="true"></div>
                    {{-- Kotak aksen kecil di pojok: diambil dari aksen monogram logo. --}}
                    <p class="kicker text-stone-300">{{ __($property->listing_type === \App\Enums\ListingType::Sale ? 'site.listing.price_sale' : 'site.listing.price_rent') }}</p>
                    <p class="mt-2 font-display lining-nums text-[2.25rem] font-semibold leading-tight tabular-nums text-gold-200">
                        {{ Money::full($property->price) }}<span class="font-sans text-base font-medium text-stone-300">{{ $property->price_unit->suffix() }}</span>
                    </p>
                    @if ($perAre)
                        <p class="mt-1 text-sm tabular-nums text-stone-300">
                            ≈ {{ Money::short($perAre) }}/are · {{ Money::full((int) round($perAre / 100)) }}/m²
                        </p>
                    @endif
                    @if ($property->is_negotiable && ! $property->isClosed())
                        <p class="mt-2 text-sm font-medium text-gold-300">{{ __('site.listing.negotiable') }}</p>
                    @endif

                    @if ($property->isClosed())
                        <p class="mt-4 rounded-sm bg-white/5 p-3 text-sm text-stone-200">
                            {{ __('site.listing.closed', ['what' => __('site.nav.properties'), 'status' => strtolower($property->status->getLabel())]) }}
                        </p>
                    @endif

                    <div class="mt-5 space-y-3">
                        <x-whatsapp-button :links="$waLinks" class="w-full" />
                        <div x-data="share(@js(localized_route('properties.show', $property)), @js($property->displayTitle()))">
                            <button type="button" @click="share()" class="btn-secondary w-full">
                                <x-heroicon-o-share class="size-5" aria-hidden="true" />
                                {{ __('site.listing.share') }}
                            </button>
                        </div>
                    </div>
                    <p class="mt-4 text-xs text-stone-400">{{ __('site.whatsapp.code_note', ['code' => $property->code]) }}</p>
                </div>
            </aside>

            <div class="space-y-14 lg:col-span-2">
                @if ($specs)
                    <section aria-labelledby="spesifikasi">
                        <h2 id="spesifikasi" class="heading text-3xl">{{ __('site.detail.specs') }}</h2>
                        <dl class="mt-4 grid grid-cols-2 gap-3 xl:grid-cols-3">
                            @foreach ($specs as $spec)
                                <x-spec-item :icon="$spec['icon']" :label="$spec['label']" :value="$spec['value']" />
                            @endforeach
                        </dl>
                        @if (app()->getLocale() === 'en' && $property->land_area)
                            <p class="mt-3 text-sm text-stone-400">{{ __('site.detail.are_note') }}</p>
                        @endif
                    </section>
                @endif

                @if ($legal)
                    <section aria-labelledby="legalitas">
                        <h2 id="legalitas" class="heading text-3xl">{{ __('site.detail.legal') }}</h2>
                        <dl class="mt-5 divide-y divide-white/10 border-y border-white/10">
                            @foreach ($legal as $label => $value)
                                <div class="flex justify-between gap-4 py-3.5">
                                    <dt class="text-stone-400">{{ $label }}</dt>
                                    <dd class="text-right font-semibold text-offwhite">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif

                <section aria-labelledby="deskripsi">
                    <h2 id="deskripsi" class="heading text-3xl">{{ __('site.detail.description') }}</h2>
                    {{-- Aman: sudah disanitasi dengan whitelist §11 (App\Support\Html). --}}
                    <div class="prose-pa mt-4">{!! $property->displayDescriptionHtml() !!}</div>
                </section>

                @if ($facilities)
                    <section aria-labelledby="fasilitas">
                        <h2 id="fasilitas" class="heading text-3xl">{{ __('site.detail.facilities') }}</h2>
                        <ul class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($facilities as $facility)
                                <li class="flex items-center gap-3 text-stone-200">
                                    @svg('heroicon-'.$facility->getIcon()->value, 'size-5 shrink-0 text-gold-400', ['aria-hidden' => 'true'])
                                    {{ $facility->getLabel() }}
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section aria-labelledby="lokasi">
                    <h2 id="lokasi" class="heading text-3xl">{{ __('site.detail.location') }}</h2>
                    <p class="mt-2 text-stone-300">
                        {{ $property->hasExactLocation() && $property->address ? $property->address.', ' : '' }}{{ $property->location() }}, Bali
                    </p>
                    <div class="mt-4 overflow-hidden rounded-md bg-charcoal-900 ring-1 ring-white/[0.06]">
                        <iframe src="{{ $property->mapEmbedUrl() }}" title="{{ __('site.detail.map_title', ['place' => $property->location()]) }}"
                                class="map-dark aspect-[4/3] w-full sm:aspect-[16/9]" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                        @unless ($property->hasExactLocation())
                            <p class="text-sm text-stone-400">{{ __('site.detail.map_area_note') }}</p>
                        @endunless
                        <a href="{{ $property->mapLinkUrl() }}" target="_blank" rel="noopener"
                           class="inline-flex min-h-11 items-center gap-2 font-semibold text-gold-300 hover:text-gold-200 hover:underline">
                            {{ __('site.detail.open_maps') }}
                            <x-heroicon-o-arrow-top-right-on-square class="size-4" aria-hidden="true" />
                        </a>
                    </div>
                </section>
            </div>
        </div>

        @if ($similar->isNotEmpty())
            <section aria-labelledby="serupa" class="mt-20 border-t border-white/10 pt-12">
                <h2 id="serupa" class="heading text-3xl">{{ __('site.detail.similar_properties') }}</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($similar as $item)
                        <x-listing-card :listing="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Bar bawah sticky (mobile): harga + WhatsApp --}}
    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-white/10 bg-charcoal-950 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:hidden">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="truncate font-display lining-nums text-xl font-semibold tabular-nums text-gold-200">{{ $property->formattedPrice() }}</p>
                <p class="truncate text-xs text-stone-300">{{ $property->code }} · {{ $property->area }}</p>
            </div>
            <x-whatsapp-button :links="$waLinks" :label="__('site.whatsapp.ask_short')" class="shrink-0" />
        </div>
    </div>
@endsection
