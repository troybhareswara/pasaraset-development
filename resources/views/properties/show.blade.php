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
    $sectionTitle = 'text-[1.375rem] font-semibold text-charcoal-950';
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
    {{-- Redesign Figma: halaman detail di permukaan terang. Ruang bawah untuk bar WhatsApp sticky di mobile. --}}
    <div class="surface-light">
        <div class="mx-auto max-w-7xl px-4 pt-4 pb-16 sm:px-6 lg:px-8 lg:pb-24">
            <x-breadcrumb class="py-2" :items="[
                __('site.nav.home') => localized_route('home'),
                __('site.nav.properties') => localized_route('properties.index'),
                $property->property_type->getLabel() => localized_route('properties.index', ['jenis' => $property->property_type->slug()]),
                $property->displayTitle() => null,
            ]" />

            <x-gallery :listing="$property" />

            <div class="mt-8 grid gap-10 lg:mt-10 lg:grid-cols-[minmax(0,1fr)_24rem] lg:gap-16">
                {{-- Kepala listing --}}
                <header class="animate-rise-fast">
                    <x-listing-status :status="$property->status" :parts="[$property->listing_type->getLabel(), $property->property_type->getLabel()]" />
                    <h1 class="heading mt-3 text-4xl leading-[1.08] text-pretty sm:text-5xl">{{ $property->displayTitle() }}</h1>
                    <p class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1 text-sm font-medium text-muted">
                        <span class="flex items-center gap-1.5">
                            <x-heroicon-o-map-pin class="size-4 shrink-0" aria-hidden="true" />
                            {{ $property->location() }}
                        </span>
                        <span>{{ __('site.listing.code') }} <span class="font-semibold text-charcoal-950">{{ $property->code }}</span></span>
                    </p>
                </header>

                {{-- Panel harga (sticky di desktop): kartu putih, satu tindakan utama. --}}
                <aside class="animate-rise-fast [animation-delay:80ms] lg:col-start-2 lg:row-span-2 lg:row-start-1" aria-label="{{ __('site.listing.price_and_contact') }}">
                    <div class="surface-white rounded-sm p-6 ring-1 ring-charcoal-950/10 shadow-[0_16px_40px_-16px] shadow-charcoal-950/15 sm:p-8 lg:sticky lg:top-28">
                        <p class="text-[0.8125rem] text-muted">{{ __($property->listing_type === \App\Enums\ListingType::Sale ? 'site.listing.price_sale' : 'site.listing.price_rent') }}</p>
                        <p class="mt-1 text-[1.875rem] leading-tight font-semibold tabular-nums">
                            {{ Money::full($property->price) }}<span class="text-[0.9375rem] font-medium text-muted">{{ $property->price_unit->suffix() }}</span>
                        </p>
                        @if ($perAre)
                            <p class="mt-1 text-sm tabular-nums text-muted">
                                ≈ {{ Money::short($perAre) }}/are · {{ Money::full((int) round($perAre / 100)) }}/m²
                            </p>
                        @endif
                        @if ($property->is_negotiable && ! $property->isClosed())
                            <p class="mt-1.5 text-sm font-medium text-gold-700">{{ __('site.listing.negotiable') }}</p>
                        @endif

                        @if ($property->isClosed())
                            <p class="mt-4 rounded-sm bg-offwhite p-3 text-sm text-charcoal-900">
                                {{ __('site.listing.closed', ['what' => __('site.nav.properties'), 'status' => strtolower($property->status->getLabel())]) }}
                            </p>
                        @endif

                        <div class="mt-6 space-y-3">
                            <x-whatsapp-picker :links="$waLinks" />
                            <div x-data="share(@js(localized_route('properties.show', $property)), @js($property->displayTitle()))">
                                <button type="button" @click="share()" class="btn-line w-full">
                                    <x-heroicon-o-share class="size-5" aria-hidden="true" />
                                    {{ __('site.listing.share') }}
                                </button>
                            </div>
                        </div>
                        <p class="mt-4 text-xs text-muted">{{ __('site.whatsapp.code_note', ['code' => $property->code]) }}</p>
                    </div>
                </aside>

                <div class="space-y-12 lg:col-start-1">
                    @if ($specs)
                        <section data-reveal aria-labelledby="spesifikasi">
                            <h2 id="spesifikasi" class="{{ $sectionTitle }}">{{ __('site.detail.specs') }}</h2>
                            <dl class="mt-4 grid grid-cols-2 border-t border-charcoal-950/10 xl:grid-cols-3">
                                @foreach ($specs as $spec)
                                    <x-spec-item :icon="$spec['icon']" :label="$spec['label']" :value="$spec['value']" />
                                @endforeach
                            </dl>
                            @if (app()->getLocale() === 'en' && $property->land_area)
                                <p class="mt-3 text-sm text-muted">{{ __('site.detail.are_note') }}</p>
                            @endif
                        </section>
                    @endif

                    @if ($legal)
                        <section data-reveal aria-labelledby="legalitas">
                            <h2 id="legalitas" class="{{ $sectionTitle }}">{{ __('site.detail.legal') }}</h2>
                            <dl class="mt-4 divide-y divide-charcoal-950/10 border-y border-charcoal-950/10">
                                @foreach ($legal as $label => $value)
                                    <div class="flex justify-between gap-4 py-3.5">
                                        <dt class="text-muted">{{ $label }}</dt>
                                        <dd class="text-right font-semibold">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </section>
                    @endif

                    <section data-reveal aria-labelledby="deskripsi">
                        <h2 id="deskripsi" class="{{ $sectionTitle }}">{{ __('site.detail.description') }}</h2>
                        {{-- Aman: sudah disanitasi dengan whitelist §11 (App\Support\Html). --}}
                        <div class="prose-pa mt-4">{!! $property->displayDescriptionHtml() !!}</div>
                    </section>

                    @if ($facilities)
                        <section data-reveal aria-labelledby="fasilitas">
                            <h2 id="fasilitas" class="{{ $sectionTitle }}">{{ __('site.detail.facilities') }}</h2>
                            <ul class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($facilities as $facility)
                                    <li class="flex items-center gap-3">
                                        @svg('heroicon-'.$facility->getIcon()->value, 'size-5 shrink-0 text-gold-700', ['aria-hidden' => 'true'])
                                        {{ $facility->getLabel() }}
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    <section data-reveal aria-labelledby="lokasi">
                        <h2 id="lokasi" class="{{ $sectionTitle }}">{{ __('site.detail.location') }}</h2>
                        <p class="mt-2 text-charcoal-900">
                            {{ $property->hasExactLocation() && $property->address ? $property->address.', ' : '' }}{{ $property->location() }}, Bali
                        </p>
                        <div class="mt-4 overflow-hidden rounded-sm bg-charcoal-950 ring-1 ring-charcoal-950/10">
                            <iframe src="{{ $property->mapEmbedUrl() }}" title="{{ __('site.detail.map_title', ['place' => $property->location()]) }}"
                                    class="map-dark aspect-[4/3] w-full sm:aspect-[16/9]" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                        </div>
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                            @unless ($property->hasExactLocation())
                                <p class="max-w-md text-sm text-muted">{{ __('site.detail.map_area_note') }}</p>
                            @endunless
                            <a href="{{ $property->mapLinkUrl() }}" target="_blank" rel="noopener" class="btn-line min-h-11 px-5 text-sm">
                                {{ __('site.detail.open_maps') }}
                                <x-heroicon-o-arrow-top-right-on-square class="size-4" aria-hidden="true" />
                            </a>
                        </div>
                    </section>
                </div>
            </div>

            @if ($similar->isNotEmpty())
                <section aria-labelledby="serupa" class="mt-16 border-t border-charcoal-950/10 pt-12 lg:mt-24 lg:pt-14">
                    <h2 id="serupa" data-reveal class="heading text-4xl">{{ __('site.detail.similar_properties') }}</h2>
                    {{-- HP: kartu digeser ke samping (seperti beranda); tablet ke atas: grid. --}}
                    <div class="-mx-4 mt-8 flex snap-x snap-mandatory scroll-px-4 gap-5 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-2 sm:gap-6 sm:overflow-visible sm:px-0 sm:pb-0 lg:grid-cols-3 [&::-webkit-scrollbar]:hidden">
                        @foreach ($similar as $item)
                            <div data-reveal data-reveal-delay="{{ ($loop->index % 3) * 70 }}" class="w-[88%] shrink-0 snap-start sm:w-auto"><x-listing-card :listing="$item" /></div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>

    {{-- Bar bawah sticky (mobile): harga + WhatsApp --}}
    <div data-sticky-bar class="surface-white fixed inset-x-0 bottom-0 z-30 border-t border-charcoal-950/10 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:hidden">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="truncate text-lg font-semibold tabular-nums">{{ $property->formattedPrice() }}</p>
                <p class="truncate text-xs text-muted">{{ $property->code }} · {{ $property->area }}</p>
            </div>
            <x-whatsapp-button :links="$waLinks" :label="__('site.whatsapp.ask_short')" class="shrink-0" />
        </div>
    </div>
@endsection
