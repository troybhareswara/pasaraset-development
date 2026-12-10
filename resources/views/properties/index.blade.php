@extends('layouts.app')

@php
    use App\Enums\ListingType;
    use App\Support\WhatsApp;
    $sorts = \Illuminate\Support\Arr::only(__('site.catalog.sorts'), ['', 'termurah', 'termahal']);
@endphp

@section('seo')
    {{-- Canonical = URL bersih (hanya tipe/jenis/kabupaten); parameter lain → noindex (§10). --}}
    <x-seo
        :title="$heading.' | '.\App\Support\Settings::get('site_name')"
        :description="$heading.'. '.\App\Support\Settings::text('default_meta_description')"
        :canonical="localized_route('properties.index', \Illuminate\Support\Arr::only($filters, ['tipe', 'jenis', 'kabupaten']))"
        :noindex="count(\Illuminate\Support\Arr::except(request()->query(), ['tipe', 'jenis', 'kabupaten'])) > 0" />
@endsection

@section('content')
    <x-catalog-layout
        :heading="$heading"
        :crumbs="[__('site.nav.home') => localized_route('home'), __('site.nav.properties') => null]"
        :filter-label="__('site.catalog.filter_label', ['what' => __('site.catalog.property_noun')])"
        :segment="[
            'name' => 'tipe',
            'label' => __('site.catalog.listing_type'),
            'value' => $filters['tipe'] ?? '',
            'options' => ['' => __('site.catalog.all'), 'jual' => ListingType::Sale->getLabel(), 'sewa' => ListingType::Rent->getLabel()],
        ]"
        :total="$properties->total()"
        :total-label="trans_choice('site.catalog.property_count', $properties->total())"
        :sorts="$sorts"
        :sort="$filters['urut'] ?? ''"
        :chips="$chips"
        :clear-url="localized_route('properties.index')"
        :note="__('site.catalog.per_are_note')">
        <x-slot:filter>
            <x-filter-form :filters="$filters" />
        </x-slot:filter>

        @if ($properties->isEmpty())
            <x-empty-state class="mt-6" :title="__('site.catalog.empty_title', ['what' => __('site.catalog.property_noun')])">
                {{ __('site.catalog.empty_text') }}
                <x-slot:actions>
                    <a href="{{ localized_route('properties.index') }}" class="btn-outline">{{ __('site.catalog.reset_filter') }}</a>
                    <x-whatsapp-button :links="WhatsApp::chatLinks(__('site.whatsapp.looking_for', ['what' => $heading]))" />
                </x-slot:actions>
            </x-empty-state>
        @else
            <div class="mt-6 grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($properties as $property)
                    <div data-reveal data-reveal-delay="{{ ($loop->index % 3) * 60 }}">
                        <x-listing-card :listing="$property" heading="h2" />
                    </div>
                @endforeach
                {{-- Slot kosong di baris terakhir (3 kolom) diisi kartu "Mencari aset lain?", hanya di halaman terakhir. --}}
                @if (! $properties->hasMorePages() && $properties->count() % 3 !== 0)
                    <x-catalog-cta :what="$heading" data-reveal data-reveal-delay="{{ ($properties->count() % 3) * 60 }}" class="max-xl:hidden" />
                @endif
            </div>

            <div class="mt-12">{{ $properties->links() }}</div>
        @endif
    </x-catalog-layout>
@endsection
