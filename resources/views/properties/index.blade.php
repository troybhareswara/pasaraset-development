@extends('layouts.app')

@php
    use App\Support\WhatsApp;
    $activeCount = count($chips);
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
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
        <h1 class="heading text-4xl sm:text-5xl">{{ $heading }}</h1>
        <div class="mt-6 h-px bg-linear-to-r from-gold-500/50 via-white/10 to-transparent" aria-hidden="true"></div>

        <div x-data="{ open: false }" class="mt-6 grid gap-8 lg:grid-cols-[18rem_1fr]"
             x-effect="document.documentElement.classList.toggle('overflow-hidden', open)"
             @keydown.escape.window="open = false">

            {{-- Latar gelap bottom sheet (mobile) --}}
            <div x-show="open" x-cloak x-transition.opacity @click="open = false" class="fixed inset-0 z-40 bg-black/70 lg:hidden" aria-hidden="true"></div>

            {{-- Filter: sidebar di desktop, bottom sheet di mobile (tanpa JS: tampil biasa di atas hasil). --}}
            <aside id="panel-filter" aria-label="{{ __('site.catalog.filter_label', ['what' => __('site.catalog.property_noun')]) }}"
                   :class="{
                       'max-lg:fixed max-lg:inset-x-0 max-lg:bottom-0 max-lg:z-40 max-lg:max-h-[85dvh] max-lg:overflow-y-auto max-lg:rounded-t-2xl max-lg:shadow-xl max-lg:transition-[transform,visibility] max-lg:duration-200': true,
                       'max-lg:invisible max-lg:translate-y-full': ! open,
                   }"
                   class="self-start rounded-md border border-white/10 bg-charcoal-900 p-5 lg:sticky lg:top-24">
                <div class="mb-4 flex items-center justify-between lg:hidden" x-show="true" x-cloak>
                    <h2 class="heading text-2xl">{{ __('site.catalog.filter') }}</h2>
                    <button type="button" x-ref="sheetClose" @click="open = false" class="inline-flex size-11 items-center justify-center rounded-lg text-stone-300 hover:bg-charcoal-800" aria-label="{{ __('site.catalog.close_filter') }}">
                        <x-heroicon-o-x-mark class="size-6" aria-hidden="true" />
                    </button>
                </div>
                <x-filter-form :filters="$filters" />
            </aside>

            <div class="min-w-0">
                {{-- Baris atas: jumlah hasil, tombol filter (mobile), urutan --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-stone-400" aria-live="polite">
                        <span class="font-semibold text-offwhite">{{ $properties->total() }}</span> {{ trans_choice('site.catalog.property_count', $properties->total()) }}
                    </p>
                    <div class="flex items-center gap-2">
                        <button type="button" x-cloak x-show="true" @click="open = true; $nextTick(() => $refs.sheetClose.focus())"
                                aria-controls="panel-filter" :aria-expanded="open"
                                class="btn-secondary px-4 lg:hidden">
                            <x-heroicon-o-adjustments-horizontal class="size-5" aria-hidden="true" />
                            {{ __('site.catalog.filter') }}
                            @if ($activeCount)
                                <span class="inline-flex size-6 items-center justify-center rounded-sm bg-gold-500 text-xs text-charcoal-950">{{ $activeCount }}</span>
                                <span class="sr-only">{{ __('site.catalog.active') }}</span>
                            @endif
                        </button>
                        <label for="urut" class="sr-only">{{ __('site.catalog.sort') }}</label>
                        <select id="urut" name="urut" form="filter-form" onchange="this.form.requestSubmit()"
                                class="field w-auto">
                            @foreach ($sorts as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['urut'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if ($chips)
                    <ul class="mt-4 flex flex-wrap items-center gap-2" aria-label="{{ __('site.catalog.active_filters') }}">
                        @foreach ($chips as $chip)
                            <li>
                                <a href="{{ $chip['url'] }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-sm border border-gold-500/30 bg-gold-500/10 pl-3 pr-2 text-sm font-medium text-gold-200 hover:bg-gold-500/20">
                                    {{ $chip['label'] }}
                                    <x-heroicon-o-x-mark class="size-4" aria-hidden="true" />
                                    <span class="sr-only">{{ __('site.catalog.remove_filter') }}</span>
                                </a>
                            </li>
                        @endforeach
                        <li>
                            <a href="{{ localized_route('properties.index') }}" class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-stone-300 underline-offset-2 hover:underline">{{ __('site.catalog.clear_all') }}</a>
                        </li>
                    </ul>
                @endif

                @if ($properties->isEmpty())
                    <x-empty-state class="mt-6" :title="__('site.catalog.empty_title', ['what' => __('site.catalog.property_noun')])">
                        {{ __('site.catalog.empty_text') }}
                        <x-slot:actions>
                            <a href="{{ localized_route('properties.index') }}" class="btn-secondary">{{ __('site.catalog.reset_filter') }}</a>
                            <x-whatsapp-button :links="WhatsApp::chatLinks(__('site.whatsapp.looking_for', ['what' => $heading]))" />
                        </x-slot:actions>
                    </x-empty-state>
                @else
                    <div class="mt-6 grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($properties as $property)
                            <x-listing-card :listing="$property" heading="h2" />
                        @endforeach
                    </div>

                    <div class="mt-10">{{ $properties->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
