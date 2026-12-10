@extends('layouts.app')

@php
    use App\Enums\AssetCategory;
    use App\Support\Money;

    $category = $asset->category;
    $waLinks = \App\Support\WhatsApp::listingLinks($asset);
    $specs = $asset->detailSpecs();
    $documents = $category->hasField('documents') ? $asset->documentList() : [];
    $history = $category->hasField('history') ? $asset->historyList() : [];
    $features = $category->hasField('features') ? $asset->featureList() : [];
    $customSpecs = $category->hasField('specs') ? $asset->specList() : [];
    $vehicleName = $category->isVehicle() ? $asset->vehicleName() : null;
    // Breadcrumb tingkat ke-3: merek (kendaraan) atau sub-kategori (aset lainnya).
    $crumbFilter = $category->isVehicle() ? ['merek' => $asset->brand] : ['kategori' => $asset->subcategory];
    $sectionTitle = 'text-[1.375rem] font-semibold text-charcoal-950';
@endphp

@section('seo')
    <x-seo
        :title="$asset->displayMetaTitle() ?: $asset->displayTitle().' – '.$asset->formattedPrice().' | '.\App\Support\Settings::get('site_name')"
        :description="$asset->displayMetaDescription() ?: $asset->displayDescriptionText(155)"
        :canonical="$asset->url()"
        :image="$asset->cover()?->getUrl('og')"
        type="article"
        :schema="array_filter([$asset->schema(), $asset->videoSchema()])" />
@endsection

@section('content')
    {{-- Redesign Figma: halaman detail di permukaan terang. Ruang bawah untuk bar WhatsApp sticky di mobile. --}}
    <div class="surface-light">
    <div class="mx-auto max-w-7xl px-4 pt-4 pb-16 sm:px-6 lg:px-8 lg:pb-24">
        <x-breadcrumb class="py-2" :items="array_filter([
            __('site.nav.home') => localized_route('home'),
            $category->getLabel() => localized_route('assets.index', $category->slug()),
            (string) reset($crumbFilter) => reset($crumbFilter) ? localized_route('assets.index', ['category' => $category->slug(), ...$crumbFilter]) : null,
            $asset->displayTitle() => null,
        ], fn ($url, $label) => $label !== '', ARRAY_FILTER_USE_BOTH)" />

        <x-gallery :listing="$asset" />

        <div class="mt-8 grid gap-10 lg:mt-10 lg:grid-cols-[minmax(0,1fr)_24rem] lg:gap-16">
            {{-- Kepala listing --}}
            <header class="animate-rise-fast">
                <x-listing-status :status="$asset->status" :parts="$asset->badges()" />
                <h1 class="heading mt-3 text-4xl leading-[1.08] text-pretty sm:text-5xl">{{ $asset->displayTitle() }}</h1>
                @if ($vehicleName)
                    <p class="mt-3 text-lg text-charcoal-900">{{ $vehicleName }}@if ($asset->year) · {{ $asset->year }}@endif</p>
                @endif
                <p class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1 text-sm font-medium text-muted">
                    <span class="flex items-center gap-1.5">
                        <x-heroicon-o-map-pin class="size-4 shrink-0" aria-hidden="true" />
                        {{ $asset->location() }}
                    </span>
                    <span>{{ __('site.listing.code') }} <span class="font-semibold text-charcoal-950">{{ $asset->code }}</span></span>
                </p>
            </header>

            {{-- Panel harga (sticky di desktop) --}}
            <aside class="animate-rise-fast [animation-delay:80ms] lg:col-start-2 lg:row-span-2 lg:row-start-1" aria-label="{{ __('site.listing.price_and_contact') }}">
                <div class="surface-white rounded-sm p-6 ring-1 ring-charcoal-950/10 shadow-[0_16px_40px_-16px] shadow-charcoal-950/15 sm:p-8 lg:sticky lg:top-28">
                    <p class="text-[0.8125rem] text-muted">{{ __('site.listing.price_sale') }}</p>
                    <p class="mt-1 text-[1.875rem] leading-tight font-semibold tabular-nums">{{ $asset->fullPrice() }}</p>
                    @if ($asset->is_negotiable && ! $asset->isClosed())
                        <p class="mt-1.5 text-sm font-medium text-gold-700">{{ __('site.listing.negotiable') }}</p>
                    @endif

                    @if ($asset->isClosed())
                        <p class="mt-4 rounded-sm bg-offwhite p-3 text-sm text-charcoal-900">
                            {{ __('site.listing.closed', ['what' => $category->getLabel(), 'status' => strtolower($asset->status->getLabel())]) }}
                        </p>
                    @endif

                    {{-- Ringkasan cepat kendaraan di panel: hal yang paling dicari pembeli. --}}
                    @if ($category->isVehicle() && ($quick = $asset->cardSpecs()))
                        <ul class="mt-5 grid grid-cols-3 divide-x divide-charcoal-950/10 border-y border-charcoal-950/10 py-3 text-center text-sm">
                            @foreach ($quick as $item)
                                <li class="px-1">
                                    <span class="block text-xs text-muted">{{ $item['label'] }}</span>
                                    <span class="mt-0.5 block font-semibold tabular-nums">{{ $item['card'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="mt-6 space-y-3">
                        <x-whatsapp-picker :links="$waLinks" />
                        <div x-data="share(@js($asset->url()), @js($asset->displayTitle()))">
                            <button type="button" @click="share()" class="btn-line w-full">
                                <x-heroicon-o-share class="size-5" aria-hidden="true" />
                                {{ __('site.listing.share') }}
                            </button>
                        </div>
                    </div>
                    <p class="mt-4 text-xs text-muted">{{ __('site.whatsapp.code_note', ['code' => $asset->code]) }}</p>
                </div>
            </aside>

            <div class="space-y-12 lg:col-start-1">
                @if ($specs || $customSpecs)
                    <section data-reveal aria-labelledby="spesifikasi">
                        <h2 id="spesifikasi" class="{{ $sectionTitle }}">{{ __('site.detail.specs') }}</h2>
                        @if ($specs)
                            <dl class="mt-4 grid grid-cols-2 border-t border-charcoal-950/10 xl:grid-cols-3">
                                @foreach ($specs as $spec)
                                    <x-spec-item :icon="$spec['icon']" :label="$spec['label']" :value="$spec['value']" />
                                @endforeach
                            </dl>
                        @endif
                        {{-- Spesifikasi bebas (aset lainnya) --}}
                        @if ($customSpecs)
                            <dl class="mt-5 divide-y divide-charcoal-950/10 border-y border-charcoal-950/10">
                                @foreach ($customSpecs as $label => $value)
                                    <div class="flex justify-between gap-4 py-3.5">
                                        <dt class="text-muted">{{ $label }}</dt>
                                        <dd class="text-right font-semibold">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </section>
                @endif

                @if ($documents || $history)
                    <section data-reveal aria-labelledby="dokumen" class="grid gap-10 sm:grid-cols-2">
                        @if ($documents)
                            <div>
                                <h2 id="dokumen" class="{{ $sectionTitle }}">{{ __('site.detail.documents') }}</h2>
                                <ul class="mt-5 space-y-3">
                                    @foreach ($documents as $item)
                                        <li class="flex items-start gap-3">
                                            <x-heroicon-o-check-circle class="mt-0.5 size-5 shrink-0 text-gold-700" aria-hidden="true" />
                                            {{ $item }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($history)
                            <div>
                                <h2 @if (! $documents) id="dokumen" @endif class="{{ $sectionTitle }}">{{ __('site.detail.history') }}</h2>
                                <ul class="mt-5 space-y-3">
                                    @foreach ($history as $item)
                                        <li class="flex items-start gap-3">
                                            <x-heroicon-o-wrench-screwdriver class="mt-0.5 size-5 shrink-0 text-gold-700" aria-hidden="true" />
                                            {{ $item }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </section>
                @endif

                @if ($asset->condition_notes && $category->hasField('history'))
                    <section data-reveal aria-labelledby="kondisi">
                        <h2 id="kondisi" class="{{ $sectionTitle }}">{{ __('site.detail.condition_notes') }}</h2>
                        <p class="mt-4 max-w-prose whitespace-pre-line text-charcoal-900">{{ $asset->condition_notes }}</p>
                    </section>
                @endif

                @if ($features)
                    <section data-reveal aria-labelledby="fitur">
                        <h2 id="fitur" class="{{ $sectionTitle }}">{{ __('site.detail.features') }}</h2>
                        <ul class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($features as $feature)
                                <li class="flex items-center gap-3">
                                    <x-heroicon-o-check class="size-5 shrink-0 text-gold-700" aria-hidden="true" />
                                    {{ $feature->getLabel() }}
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($asset->completeness && $category->hasField('completeness'))
                    <section data-reveal aria-labelledby="kelengkapan">
                        <h2 id="kelengkapan" class="{{ $sectionTitle }}">{{ __('site.detail.completeness') }}</h2>
                        <p class="mt-4 max-w-prose whitespace-pre-line text-charcoal-900">{{ $asset->completeness }}</p>
                    </section>
                @endif

                <section data-reveal aria-labelledby="deskripsi">
                    <h2 id="deskripsi" class="{{ $sectionTitle }}">{{ __('site.detail.description') }}</h2>
                    {{-- Aman: sudah disanitasi dengan whitelist §11 (App\Support\Html). --}}
                    <div class="prose-pa mt-4">{!! $asset->displayDescriptionHtml() !!}</div>
                </section>

                <section data-reveal aria-labelledby="lokasi">
                    <h2 id="lokasi" class="{{ $sectionTitle }}">{{ __('site.detail.location') }}</h2>
                    <p class="mt-2 flex items-center gap-2 text-charcoal-900">
                        <x-heroicon-o-map-pin class="size-5 shrink-0 text-gold-700" aria-hidden="true" />
                        {{ $asset->location() }}, Bali
                    </p>
                    <p class="mt-2 text-sm text-muted">{{ __('site.detail.asset_location_note', ['what' => strtolower($category->getLabel())]) }}</p>
                </section>
            </div>
        </div>

        @if ($similar->isNotEmpty())
            <section aria-labelledby="serupa" class="mt-16 border-t border-charcoal-950/10 pt-12 lg:mt-24 lg:pt-14">
                <h2 id="serupa" data-reveal class="heading text-4xl">{{ __('site.detail.similar_assets', ['category' => $category->getLabel()]) }}</h2>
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
                <p class="truncate text-lg font-semibold tabular-nums">{{ $asset->formattedPrice() }}</p>
                <p class="truncate text-xs text-muted">{{ $asset->code }} · {{ $asset->area }}</p>
            </div>
            <x-whatsapp-button :links="$waLinks" :label="__('site.whatsapp.ask_short')" class="shrink-0" />
        </div>
    </div>
@endsection
