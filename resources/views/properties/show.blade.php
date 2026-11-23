@extends('layouts.app')

@php
    use App\Support\Money;
    $waUrl = route('properties.whatsapp', $property);
    $specs = $property->detailSpecs();
    $facilities = $property->facilityList();
    $legal = array_filter([
        'Sertifikat' => $property->certificate?->getLabel(),
        'Masa sewa' => $property->leaseLabel(),
        'Zonasi' => $property->property_type->hasField('zoning') ? $property->zoning?->getLabel() : null,
    ]);
    $perAre = $property->pricePerAre();
@endphp

@section('seo')
    <x-seo
        :title="$property->meta_title ?: $property->title.' – '.$property->formattedPrice().' | '.\App\Support\Settings::get('site_name')"
        :description="$property->meta_description ?: \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags($property->description))), 155)"
        :canonical="route('properties.show', $property)"
        :image="$property->cover()?->getUrl('og')"
        type="article"
        :schema="[$property->schema()]" />
@endsection

@section('content')
    {{-- Ruang untuk bar WhatsApp sticky di mobile --}}
    <div class="mx-auto max-w-7xl px-4 pb-28 sm:px-6 lg:px-8 lg:pb-16">
        <x-breadcrumb class="py-2" :items="[
            'Beranda' => route('home'),
            'Properti' => route('properties.index'),
            $property->property_type->getLabel() => route('properties.index', ['jenis' => $property->property_type->slug()]),
            $property->title => null,
        ]" />

        <x-gallery :property="$property" />

        <div class="mt-6 grid gap-8 lg:mt-8 lg:grid-cols-3 lg:gap-12">
            {{-- Kepala listing --}}
            <header class="lg:col-span-2">
                <div class="flex flex-wrap gap-2">
                    <x-badge tone="neutral">{{ $property->listing_type->getLabel() }}</x-badge>
                    <x-badge tone="neutral">{{ $property->property_type->getLabel() }}</x-badge>
                    <x-status-badge :status="$property->status" />
                </div>
                <h1 class="mt-3 text-2xl font-bold leading-tight tracking-tight text-stone-900 sm:text-4xl">{{ $property->title }}</h1>
                <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-stone-600">
                    <span class="flex items-center gap-1.5">
                        <x-heroicon-o-map-pin class="size-5 shrink-0" aria-hidden="true" />
                        {{ $property->location() }}
                    </span>
                    <span class="text-sm">Kode <span class="font-semibold text-stone-800">{{ $property->code }}</span></span>
                </p>
            </header>

            {{-- Panel harga (sticky di desktop) --}}
            <aside class="lg:col-start-3 lg:row-span-2 lg:row-start-1" aria-label="Harga dan kontak">
                <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm shadow-stone-900/5 sm:p-6 lg:sticky lg:top-24">
                    <p class="text-sm text-stone-600">Harga {{ $property->listing_type === \App\Enums\ListingType::Sale ? 'jual' : 'sewa' }}</p>
                    <p class="mt-1 text-[1.75rem] font-bold leading-tight tabular-nums tracking-tight text-stone-900">
                        {{ Money::full($property->price) }}<span class="text-base font-medium text-stone-600">{{ $property->price_unit->suffix() }}</span>
                    </p>
                    @if ($perAre)
                        <p class="mt-1 text-sm tabular-nums text-stone-600">
                            ≈ {{ Money::short($perAre) }}/are · {{ Money::full((int) round($perAre / 100)) }}/m²
                        </p>
                    @endif
                    @if ($property->is_negotiable && ! $property->isClosed())
                        <p class="mt-2 text-sm font-medium text-brand-700">Harga masih bisa dinegosiasikan</p>
                    @endif

                    @if ($property->isClosed())
                        <p class="mt-4 rounded-lg bg-stone-100 p-3 text-sm text-stone-700">
                            Properti ini sudah {{ strtolower($property->status->getLabel()) }}. Hubungi kami untuk listing serupa.
                        </p>
                    @endif

                    <div class="mt-5 space-y-3">
                        <x-whatsapp-button :href="$waUrl" class="w-full" />
                        <div x-data="share(@js(route('properties.show', $property)), @js($property->title))">
                            <button type="button" @click="share()"
                                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-stone-300 bg-white px-5 font-semibold text-stone-900 transition-colors hover:border-stone-400 hover:bg-stone-50">
                                <x-heroicon-o-share class="size-5" aria-hidden="true" />
                                Bagikan
                            </button>
                        </div>
                    </div>
                    <p class="mt-4 text-xs text-stone-500">Kode listing {{ $property->code }} otomatis disertakan di pesan WhatsApp.</p>
                </div>
            </aside>

            <div class="space-y-10 lg:col-span-2">
                @if ($specs)
                    <section aria-labelledby="spesifikasi">
                        <h2 id="spesifikasi" class="text-xl font-bold tracking-tight text-stone-900">Spesifikasi</h2>
                        <dl class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($specs as $spec)
                                <x-spec-item :icon="$spec['icon']" :label="$spec['label']" :value="$spec['value']" />
                            @endforeach
                        </dl>
                    </section>
                @endif

                @if ($legal)
                    <section aria-labelledby="legalitas">
                        <h2 id="legalitas" class="text-xl font-bold tracking-tight text-stone-900">Legalitas</h2>
                        <dl class="mt-4 divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
                            @foreach ($legal as $label => $value)
                                <div class="flex justify-between gap-4 px-4 py-3">
                                    <dt class="text-stone-600">{{ $label }}</dt>
                                    <dd class="text-right font-semibold text-stone-900">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif

                <section aria-labelledby="deskripsi">
                    <h2 id="deskripsi" class="text-xl font-bold tracking-tight text-stone-900">Deskripsi</h2>
                    {{-- Aman: sudah disanitasi dengan whitelist §11 (App\Support\Html). --}}
                    <div class="prose-pa mt-4">{!! $property->descriptionHtml() !!}</div>
                </section>

                @if ($facilities)
                    <section aria-labelledby="fasilitas">
                        <h2 id="fasilitas" class="text-xl font-bold tracking-tight text-stone-900">Fasilitas</h2>
                        <ul class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($facilities as $facility)
                                <li class="flex items-center gap-3 text-stone-800">
                                    @svg('heroicon-'.$facility->getIcon()->value, 'size-5 shrink-0 text-brand-600', ['aria-hidden' => 'true'])
                                    {{ $facility->getLabel() }}
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section aria-labelledby="lokasi">
                    <h2 id="lokasi" class="text-xl font-bold tracking-tight text-stone-900">Lokasi</h2>
                    <p class="mt-2 text-stone-700">
                        {{ $property->hasExactLocation() && $property->address ? $property->address.', ' : '' }}{{ $property->location() }}, Bali
                    </p>
                    <div class="mt-4 overflow-hidden rounded-xl border border-stone-200 bg-stone-100">
                        <iframe src="{{ $property->mapEmbedUrl() }}" title="Peta lokasi {{ $property->location() }}"
                                class="aspect-[4/3] w-full sm:aspect-[16/9]" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                        @unless ($property->hasExactLocation())
                            <p class="text-sm text-stone-600">Peta menunjukkan kawasan. Lokasi persis diinformasikan saat survei.</p>
                        @endunless
                        <a href="{{ $property->mapLinkUrl() }}" target="_blank" rel="noopener"
                           class="inline-flex min-h-11 items-center gap-2 font-semibold text-brand-700 hover:text-brand-800 hover:underline">
                            Buka di Google Maps
                            <x-heroicon-o-arrow-top-right-on-square class="size-4" aria-hidden="true" />
                        </a>
                    </div>
                </section>
            </div>
        </div>

        @if ($similar->isNotEmpty())
            <section aria-labelledby="serupa" class="mt-16 border-t border-stone-200 pt-10">
                <h2 id="serupa" class="text-xl font-bold tracking-tight text-stone-900 sm:text-2xl">Properti serupa</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($similar as $item)
                        <x-property-card :property="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Bar bawah sticky (mobile): harga + WhatsApp --}}
    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-stone-200 bg-white px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:hidden">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="truncate text-lg font-bold tabular-nums text-stone-900">{{ $property->formattedPrice() }}</p>
                <p class="truncate text-xs text-stone-600">{{ $property->code }} · {{ $property->area }}</p>
            </div>
            <x-whatsapp-button :href="$waUrl" label="Tanya via WA" class="shrink-0" />
        </div>
    </div>
@endsection
