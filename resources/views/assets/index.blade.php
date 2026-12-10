@extends('layouts.app')

@php
    use App\Enums\AssetCategory;
    use App\Support\WhatsApp;
    $sorts = $category->isVehicle() ? __('site.catalog.sorts') : \Illuminate\Support\Arr::only(__('site.catalog.sorts'), ['', 'termurah', 'termahal']);
    $indexUrl = localized_route('assets.index', $category->slug());
    $canonical = \App\Http\Controllers\AssetController::CANONICAL;

    // Segmen di kepala katalog (redesign Figma): kondisi untuk kendaraan, jenis aset untuk aset lainnya.
    // Hanya tampil bila pilihannya sedikit; filter yang jadi segmen tidak diulang di bar filter.
    $segmentKey = $category === AssetCategory::Other ? 'kategori' : 'kondisi';
    $segmentOptions = $options[$segmentKey] ?? [];
    $segment = $segmentOptions && count($segmentOptions) <= 4 ? [
        'name' => $segmentKey,
        'label' => __('site.catalog.asset_filters.'.$segmentKey)[0],
        'value' => $filters[$segmentKey] ?? '',
        'options' => ['' => __('site.catalog.all')] + $segmentOptions,
    ] : null;
@endphp

@section('seo')
    {{-- Canonical = URL bersih (kategori + merek/tipe/kabupaten); parameter lain → noindex (§10). --}}
    <x-seo
        :title="$heading.' | '.\App\Support\Settings::get('site_name')"
        :description="$heading.'. '.\App\Support\Settings::text('default_meta_description')"
        :canonical="localized_route('assets.index', ['category' => $category->slug(), ...\Illuminate\Support\Arr::only($filters, $canonical)])"
        :noindex="count(\Illuminate\Support\Arr::except(request()->query(), $canonical)) > 0" />
@endsection

@section('content')
    <x-catalog-layout
        :heading="$heading"
        :crumbs="[__('site.nav.home') => localized_route('home'), $category->getLabel() => null]"
        :filter-label="__('site.catalog.filter_label', ['what' => strtolower($category->getLabel())])"
        :segment="$segment"
        :total="$assets->total()"
        :total-label="strtolower($category->getLabel())"
        :sorts="$sorts"
        :sort="$filters['urut'] ?? ''"
        :chips="$chips"
        :clear-url="$indexUrl">
        <x-slot:filter>
            <x-asset-filter-form :category="$category" :filters="$filters" :options="$options" :skip="$segment ? $segmentKey : null" />
        </x-slot:filter>

        @if ($assets->isEmpty())
            <x-empty-state class="mt-6" :title="__('site.catalog.empty_title', ['what' => strtolower($category->getLabel())])">
                {{ __('site.catalog.empty_text') }}
                <x-slot:actions>
                    <a href="{{ $indexUrl }}" class="btn-outline">{{ __('site.catalog.reset_filter') }}</a>
                    <x-whatsapp-button :links="WhatsApp::chatLinks(__('site.whatsapp.looking_for', ['what' => $heading]))" />
                </x-slot:actions>
            </x-empty-state>
        @else
            <div class="mt-6 grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($assets as $asset)
                    <div data-reveal data-reveal-delay="{{ ($loop->index % 3) * 60 }}">
                        <x-listing-card :listing="$asset" heading="h2" />
                    </div>
                @endforeach
                {{-- Slot kosong di baris terakhir (3 kolom) diisi kartu "Mencari aset lain?", hanya di halaman terakhir. --}}
                @if (! $assets->hasMorePages() && $assets->count() % 3 !== 0)
                    <x-catalog-cta :what="$heading" data-reveal data-reveal-delay="{{ ($assets->count() % 3) * 60 }}" class="max-xl:hidden" />
                @endif
            </div>

            <div class="mt-12">{{ $assets->links() }}</div>
        @endif
    </x-catalog-layout>
@endsection
