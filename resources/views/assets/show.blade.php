@extends('layouts.app')

@php
    use App\Enums\AssetCategory;
    use App\Support\Money;

    $category = $asset->category;
    $waUrl = $asset->whatsappUrl();
    $specs = $asset->detailSpecs();
    $documents = $category->hasField('documents') ? $asset->documentList() : [];
    $history = $category->hasField('history') ? $asset->historyList() : [];
    $features = $category->hasField('features') ? $asset->featureList() : [];
    $customSpecs = $category->hasField('specs') ? $asset->specList() : [];
    $vehicleName = $category->isVehicle() ? $asset->vehicleName() : null;
    // Breadcrumb tingkat ke-3: merek (kendaraan) atau sub-kategori (aset lainnya).
    $crumbFilter = $category->isVehicle() ? ['merek' => $asset->brand] : ['kategori' => $asset->subcategory];
@endphp

@section('seo')
    <x-seo
        :title="$asset->meta_title ?: $asset->title.' – '.$asset->formattedPrice().' | '.\App\Support\Settings::get('site_name')"
        :description="$asset->meta_description ?: \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags($asset->description))), 155)"
        :canonical="$asset->url()"
        :image="$asset->cover()?->getUrl('og')"
        type="article"
        :schema="[$asset->schema()]" />
@endsection

@section('content')
    {{-- Ruang untuk bar WhatsApp sticky di mobile --}}
    <div class="mx-auto max-w-7xl px-4 pt-4 pb-28 sm:px-6 lg:px-8 lg:pb-20">
        <x-breadcrumb class="py-2" :items="array_filter([
            __('site.nav.home') => route('home'),
            $category->getLabel() => route('assets.index', $category->slug()),
            (string) reset($crumbFilter) => reset($crumbFilter) ? route('assets.index', ['category' => $category->slug(), ...$crumbFilter]) : null,
            $asset->title => null,
        ], fn ($url, $label) => $label !== '', ARRAY_FILTER_USE_BOTH)" />

        <x-gallery :listing="$asset" />

        <div class="mt-6 grid gap-8 lg:mt-8 lg:grid-cols-3 lg:gap-12">
            {{-- Kepala listing --}}
            <header class="lg:col-span-2">
                <div class="flex flex-wrap gap-2">
                    @foreach ($asset->badges() as $badge)
                        <x-badge tone="neutral">{{ $badge }}</x-badge>
                    @endforeach
                    <x-status-badge :status="$asset->status" />
                </div>
                <h1 class="heading mt-4 text-4xl leading-[1.08] sm:text-5xl">{{ $asset->title }}</h1>
                @if ($vehicleName)
                    <p class="mt-3 text-lg text-stone-300">{{ $vehicleName }}@if ($asset->year) · {{ $asset->year }}@endif</p>
                @endif
                <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-stone-400">
                    <span class="flex items-center gap-1.5">
                        <x-heroicon-o-map-pin class="size-5 shrink-0" aria-hidden="true" />
                        {{ $asset->location() }}
                    </span>
                    <span class="text-sm">{{ __('site.listing.code') }} <span class="font-semibold text-stone-200">{{ $asset->code }}</span></span>
                </p>
            </header>

            {{-- Panel harga (sticky di desktop) --}}
            <aside class="lg:col-start-3 lg:row-span-2 lg:row-start-1" aria-label="{{ __('site.listing.price_and_contact') }}">
                <div class="relative overflow-hidden rounded-md bg-charcoal-900 p-5 text-white ring-1 ring-gold-500/25 sm:p-7 lg:sticky lg:top-28">
                    <div class="absolute inset-x-0 top-0 h-px bg-gold-metal" aria-hidden="true"></div>
                    <span class="absolute top-5 right-5 size-2 bg-gold-500 sm:top-6 sm:right-6" aria-hidden="true"></span>
                    <p class="kicker text-stone-300">{{ __('site.listing.price_sale') }}</p>
                    <p class="mt-2 font-display lining-nums text-[2.25rem] font-semibold leading-tight tabular-nums text-gold-200">{{ $asset->fullPrice() }}</p>
                    @if ($asset->is_negotiable && ! $asset->isClosed())
                        <p class="mt-2 text-sm font-medium text-gold-300">{{ __('site.listing.negotiable') }}</p>
                    @endif

                    @if ($asset->isClosed())
                        <p class="mt-4 rounded-sm bg-white/5 p-3 text-sm text-stone-200">
                            {{ __('site.listing.closed', ['what' => $category->getLabel(), 'status' => strtolower($asset->status->getLabel())]) }}
                        </p>
                    @endif

                    {{-- Ringkasan cepat kendaraan di panel: hal yang paling dicari pembeli. --}}
                    @if ($category->isVehicle() && ($quick = $asset->cardSpecs()))
                        <ul class="mt-5 grid grid-cols-3 divide-x divide-white/10 border-y border-white/10 py-3 text-center text-sm">
                            @foreach ($quick as $item)
                                <li class="px-1">
                                    <span class="block text-[0.6875rem] tracking-wider text-stone-400 uppercase">{{ $item['label'] }}</span>
                                    <span class="mt-0.5 block font-semibold tabular-nums text-offwhite">{{ $item['card'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="mt-5 space-y-3">
                        <x-whatsapp-button :href="$waUrl" class="w-full" />
                        <div x-data="share(@js($asset->url()), @js($asset->title))">
                            <button type="button" @click="share()" class="btn-secondary w-full">
                                <x-heroicon-o-share class="size-5" aria-hidden="true" />
                                {{ __('site.listing.share') }}
                            </button>
                        </div>
                    </div>
                    <p class="mt-4 text-xs text-stone-400">{{ __('site.whatsapp.code_note', ['code' => $asset->code]) }}</p>
                </div>
            </aside>

            <div class="space-y-14 lg:col-span-2">
                @if ($specs || $customSpecs)
                    <section aria-labelledby="spesifikasi">
                        <h2 id="spesifikasi" class="heading text-3xl">{{ __('site.detail.specs') }}</h2>
                        @if ($specs)
                            <dl class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($specs as $spec)
                                    <x-spec-item :icon="$spec['icon']" :label="$spec['label']" :value="$spec['value']" />
                                @endforeach
                            </dl>
                        @endif
                        {{-- Spesifikasi bebas (aset lainnya) --}}
                        @if ($customSpecs)
                            <dl class="mt-5 divide-y divide-white/10 border-y border-white/10">
                                @foreach ($customSpecs as $label => $value)
                                    <div class="flex justify-between gap-4 py-3.5">
                                        <dt class="text-stone-400">{{ $label }}</dt>
                                        <dd class="text-right font-semibold text-offwhite">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </section>
                @endif

                @if ($documents || $history)
                    <section aria-labelledby="dokumen" class="grid gap-10 sm:grid-cols-2">
                        @if ($documents)
                            <div>
                                <h2 id="dokumen" class="heading text-3xl">{{ __('site.detail.documents') }}</h2>
                                <ul class="mt-5 space-y-3">
                                    @foreach ($documents as $item)
                                        <li class="flex items-start gap-3 text-stone-200">
                                            <x-heroicon-o-check-circle class="mt-0.5 size-5 shrink-0 text-gold-400" aria-hidden="true" />
                                            {{ $item }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($history)
                            <div>
                                <h2 @if (! $documents) id="dokumen" @endif class="heading text-3xl">{{ __('site.detail.history') }}</h2>
                                <ul class="mt-5 space-y-3">
                                    @foreach ($history as $item)
                                        <li class="flex items-start gap-3 text-stone-200">
                                            <x-heroicon-o-wrench-screwdriver class="mt-0.5 size-5 shrink-0 text-gold-400" aria-hidden="true" />
                                            {{ $item }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </section>
                @endif

                @if ($asset->condition_notes && $category->hasField('history'))
                    <section aria-labelledby="kondisi">
                        <h2 id="kondisi" class="heading text-3xl">{{ __('site.detail.condition_notes') }}</h2>
                        <p class="mt-4 max-w-prose whitespace-pre-line text-stone-300">{{ $asset->condition_notes }}</p>
                    </section>
                @endif

                @if ($features)
                    <section aria-labelledby="fitur">
                        <h2 id="fitur" class="heading text-3xl">{{ __('site.detail.features') }}</h2>
                        <ul class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($features as $feature)
                                <li class="flex items-center gap-3 text-stone-200">
                                    <x-heroicon-o-check class="size-5 shrink-0 text-gold-400" aria-hidden="true" />
                                    {{ $feature->getLabel() }}
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($asset->completeness && $category->hasField('completeness'))
                    <section aria-labelledby="kelengkapan">
                        <h2 id="kelengkapan" class="heading text-3xl">{{ __('site.detail.completeness') }}</h2>
                        <p class="mt-4 max-w-prose whitespace-pre-line text-stone-300">{{ $asset->completeness }}</p>
                    </section>
                @endif

                <section aria-labelledby="deskripsi">
                    <h2 id="deskripsi" class="heading text-3xl">{{ __('site.detail.description') }}</h2>
                    {{-- Aman: sudah disanitasi dengan whitelist §11 (App\Support\Html). --}}
                    <div class="prose-pa mt-4">{!! $asset->descriptionHtml() !!}</div>
                </section>

                <section aria-labelledby="lokasi">
                    <h2 id="lokasi" class="heading text-3xl">{{ __('site.detail.location') }}</h2>
                    <p class="mt-2 flex items-center gap-2 text-stone-300">
                        <x-heroicon-o-map-pin class="size-5 shrink-0 text-gold-400" aria-hidden="true" />
                        {{ $asset->location() }}, Bali
                    </p>
                    <p class="mt-2 text-sm text-stone-400">{{ __('site.detail.asset_location_note', ['what' => strtolower($category->getLabel())]) }}</p>
                </section>
            </div>
        </div>

        @if ($similar->isNotEmpty())
            <section aria-labelledby="serupa" class="mt-20 border-t border-white/10 pt-12">
                <h2 id="serupa" class="heading text-3xl">{{ __('site.detail.similar_assets', ['category' => $category->getLabel()]) }}</h2>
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
                <p class="truncate font-display lining-nums text-xl font-semibold tabular-nums text-gold-200">{{ $asset->formattedPrice() }}</p>
                <p class="truncate text-xs text-stone-300">{{ $asset->code }} · {{ $asset->area }}</p>
            </div>
            <x-whatsapp-button :href="$waUrl" :label="__('site.whatsapp.ask_short')" class="shrink-0" />
        </div>
    </div>
@endsection
