@extends('layouts.app')

@php
    use App\Support\WhatsApp;
    $activeCount = count($chips);
    $sorts = ['' => 'Terbaru', 'termurah' => 'Harga terendah', 'termahal' => 'Harga tertinggi'];
@endphp

@section('seo')
    {{-- Canonical = URL bersih (hanya tipe/jenis/kabupaten); parameter lain → noindex (§10). --}}
    <x-seo
        :title="$heading.' | '.\App\Support\Settings::get('site_name')"
        :description="$heading.'. '.\App\Support\Settings::get('default_meta_description')"
        :canonical="route('properties.index', \Illuminate\Support\Arr::only($filters, ['tipe', 'jenis', 'kabupaten']))"
        :noindex="count(\Illuminate\Support\Arr::except(request()->query(), ['tipe', 'jenis', 'kabupaten'])) > 0" />
@endsection

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
        <h1 class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">{{ $heading }}</h1>

        <div x-data="{ open: false }" class="mt-6 grid gap-8 lg:grid-cols-[18rem_1fr]"
             x-effect="document.documentElement.classList.toggle('overflow-hidden', open)"
             @keydown.escape.window="open = false">

            {{-- Latar gelap bottom sheet (mobile) --}}
            <div x-show="open" x-cloak x-transition.opacity @click="open = false" class="fixed inset-0 z-40 bg-stone-950/50 lg:hidden" aria-hidden="true"></div>

            {{-- Filter: sidebar di desktop, bottom sheet di mobile (tanpa JS: tampil biasa di atas hasil). --}}
            <aside id="panel-filter" aria-label="Filter properti"
                   :class="{
                       'max-lg:fixed max-lg:inset-x-0 max-lg:bottom-0 max-lg:z-40 max-lg:max-h-[85dvh] max-lg:overflow-y-auto max-lg:rounded-t-2xl max-lg:shadow-xl max-lg:transition-[transform,visibility] max-lg:duration-200': true,
                       'max-lg:invisible max-lg:translate-y-full': ! open,
                   }"
                   class="self-start rounded-xl border border-stone-200 bg-white p-5 lg:sticky lg:top-24">
                <div class="mb-4 flex items-center justify-between lg:hidden" x-show="true" x-cloak>
                    <h2 class="text-lg font-semibold text-stone-900">Filter</h2>
                    <button type="button" x-ref="sheetClose" @click="open = false" class="inline-flex size-11 items-center justify-center rounded-lg text-stone-700 hover:bg-stone-100" aria-label="Tutup filter">
                        <x-heroicon-o-x-mark class="size-6" aria-hidden="true" />
                    </button>
                </div>
                <x-filter-form :filters="$filters" />
            </aside>

            <div class="min-w-0">
                {{-- Baris atas: jumlah hasil, tombol filter (mobile), urutan --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-stone-600" aria-live="polite">
                        <span class="font-semibold text-stone-900">{{ $properties->total() }}</span> properti
                    </p>
                    <div class="flex items-center gap-2">
                        <button type="button" x-cloak x-show="true" @click="open = true; $nextTick(() => $refs.sheetClose.focus())"
                                aria-controls="panel-filter" :aria-expanded="open"
                                class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-stone-300 bg-white px-4 font-semibold text-stone-800 hover:bg-stone-50 lg:hidden">
                            <x-heroicon-o-adjustments-horizontal class="size-5" aria-hidden="true" />
                            Filter
                            @if ($activeCount)
                                <span class="inline-flex size-6 items-center justify-center rounded-full bg-brand-600 text-xs text-white">{{ $activeCount }}</span>
                                <span class="sr-only">aktif</span>
                            @endif
                        </button>
                        <label for="urut" class="sr-only">Urutkan</label>
                        <select id="urut" name="urut" form="filter-form" onchange="this.form.requestSubmit()"
                                class="min-h-11 rounded-lg border border-stone-300 bg-white px-3 text-base text-stone-900 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/20">
                            @foreach ($sorts as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['urut'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if ($chips)
                    <ul class="mt-4 flex flex-wrap items-center gap-2" aria-label="Filter aktif">
                        @foreach ($chips as $chip)
                            <li>
                                <a href="{{ $chip['url'] }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-brand-200 bg-brand-50 pl-3 pr-2 text-sm font-medium text-brand-800 hover:bg-brand-100">
                                    {{ $chip['label'] }}
                                    <x-heroicon-o-x-mark class="size-4" aria-hidden="true" />
                                    <span class="sr-only">hapus filter</span>
                                </a>
                            </li>
                        @endforeach
                        <li>
                            <a href="{{ route('properties.index') }}" class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-stone-700 underline-offset-2 hover:underline">Hapus semua</a>
                        </li>
                    </ul>
                @endif

                @if ($properties->isEmpty())
                    <x-empty-state class="mt-6" title="Belum ada properti yang cocok">
                        Coba longgarkan filter, atau ceritakan kebutuhan Anda. Kami bantu carikan lewat WhatsApp.
                        <x-slot:actions>
                            <a href="{{ route('properties.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-stone-300 bg-white px-5 font-semibold text-stone-800 hover:bg-stone-50">Reset filter</a>
                            <x-whatsapp-button :href="WhatsApp::chat('Halo PasarAset, saya sedang mencari: '.$heading.'.')" label="Tanya via WhatsApp" />
                        </x-slot:actions>
                    </x-empty-state>
                @else
                    <div class="mt-6 grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($properties as $property)
                            <x-property-card :property="$property" heading="h2" />
                        @endforeach
                    </div>

                    <div class="mt-10">{{ $properties->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
