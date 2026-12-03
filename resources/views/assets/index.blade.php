@extends('layouts.app')

@php
    use App\Support\WhatsApp;
    $activeCount = count($chips);
    $sorts = ['' => 'Terbaru', 'termurah' => 'Harga terendah', 'termahal' => 'Harga tertinggi']
        + ($category->isVehicle() ? ['tahun-terbaru' => 'Tahun terbaru', 'km-terendah' => 'Km terendah'] : []);
    $indexUrl = route('assets.index', $category->slug());
    $canonical = \App\Http\Controllers\AssetController::CANONICAL;
@endphp

@section('seo')
    {{-- Canonical = URL bersih (kategori + merek/tipe/kabupaten); parameter lain → noindex (§10). --}}
    <x-seo
        :title="$heading.' | '.\App\Support\Settings::get('site_name')"
        :description="$heading.'. '.\App\Support\Settings::get('default_meta_description')"
        :canonical="route('assets.index', ['category' => $category->slug(), ...\Illuminate\Support\Arr::only($filters, $canonical)])"
        :noindex="count(\Illuminate\Support\Arr::except(request()->query(), $canonical)) > 0" />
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
            <aside id="panel-filter" aria-label="Filter {{ strtolower($category->getLabel()) }}"
                   :class="{
                       'max-lg:fixed max-lg:inset-x-0 max-lg:bottom-0 max-lg:z-40 max-lg:max-h-[85dvh] max-lg:overflow-y-auto max-lg:rounded-t-2xl max-lg:shadow-xl max-lg:transition-[transform,visibility] max-lg:duration-200': true,
                       'max-lg:invisible max-lg:translate-y-full': ! open,
                   }"
                   class="self-start rounded-md border border-white/10 bg-charcoal-900 p-5 lg:sticky lg:top-24">
                <div class="mb-4 flex items-center justify-between lg:hidden" x-show="true" x-cloak>
                    <h2 class="heading text-2xl">Filter</h2>
                    <button type="button" x-ref="sheetClose" @click="open = false" class="inline-flex size-11 items-center justify-center rounded-lg text-stone-300 hover:bg-charcoal-800" aria-label="Tutup filter">
                        <x-heroicon-o-x-mark class="size-6" aria-hidden="true" />
                    </button>
                </div>
                <x-asset-filter-form :category="$category" :filters="$filters" :options="$options" />
            </aside>

            <div class="min-w-0">
                {{-- Baris atas: jumlah hasil, tombol filter (mobile), urutan --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-stone-400" aria-live="polite">
                        <span class="font-semibold text-offwhite">{{ $assets->total() }}</span> {{ strtolower($category->getLabel()) }}
                    </p>
                    <div class="flex items-center gap-2">
                        <button type="button" x-cloak x-show="true" @click="open = true; $nextTick(() => $refs.sheetClose.focus())"
                                aria-controls="panel-filter" :aria-expanded="open"
                                class="btn-secondary px-4 lg:hidden">
                            <x-heroicon-o-adjustments-horizontal class="size-5" aria-hidden="true" />
                            Filter
                            @if ($activeCount)
                                <span class="inline-flex size-6 items-center justify-center rounded-sm bg-gold-500 text-xs text-charcoal-950">{{ $activeCount }}</span>
                                <span class="sr-only">aktif</span>
                            @endif
                        </button>
                        <label for="urut" class="sr-only">Urutkan</label>
                        <select id="urut" name="urut" form="filter-form" onchange="this.form.requestSubmit()"
                                class="field w-auto max-w-[11rem] sm:max-w-none">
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
                                <a href="{{ $chip['url'] }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-sm border border-gold-500/30 bg-gold-500/10 pl-3 pr-2 text-sm font-medium text-gold-200 hover:bg-gold-500/20">
                                    {{ $chip['label'] }}
                                    <x-heroicon-o-x-mark class="size-4" aria-hidden="true" />
                                    <span class="sr-only">hapus filter</span>
                                </a>
                            </li>
                        @endforeach
                        <li>
                            <a href="{{ $indexUrl }}" class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-stone-300 underline-offset-2 hover:underline">Hapus semua</a>
                        </li>
                    </ul>
                @endif

                @if ($assets->isEmpty())
                    <x-empty-state class="mt-6" title="Belum ada {{ strtolower($category->getLabel()) }} yang cocok">
                        Coba longgarkan filter, atau ceritakan kebutuhan Anda. Kami bantu carikan lewat WhatsApp.
                        <x-slot:actions>
                            <a href="{{ $indexUrl }}" class="btn-secondary">Reset filter</a>
                            <x-whatsapp-button :href="WhatsApp::chat('Halo PasarAset, saya sedang mencari: '.$heading.'.')" label="Tanya via WhatsApp" />
                        </x-slot:actions>
                    </x-empty-state>
                @else
                    <div class="mt-6 grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($assets as $asset)
                            <x-listing-card :listing="$asset" heading="h2" />
                        @endforeach
                    </div>

                    <div class="mt-10">{{ $assets->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
