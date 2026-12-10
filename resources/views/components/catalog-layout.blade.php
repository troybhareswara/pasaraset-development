@props([
    'heading',
    'crumbs',            // [label => url|null] untuk breadcrumb di kepala katalog
    'filterLabel',       // aria-label panel filter
    'segment' => null,   // ['name' => 'tipe', 'value' => '', 'options' => ['' => 'Semua', ...]] atau null
    'total',
    'totalLabel',
    'sorts',
    'sort' => '',
    'chips' => [],
    'clearUrl',
    'note' => null,      // catatan kecil di baris hasil (desktop)
])
@php $activeCount = count($chips); @endphp
{{-- Kerangka katalog (redesign Figma): kepala gelap (breadcrumb, judul, segmen), bar filter putih mendatar yang menempel di desktop,
     hasil di permukaan terang. Di HP bar filter menjadi bottom sheet. Semua kontrol tetap form GET biasa (#filter-form). --}}
<section class="bg-charcoal-950 pt-6 pb-10 lg:pt-10 lg:pb-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <x-breadcrumb tone="dark" :items="$crumbs" />
        <div class="mt-2 flex animate-rise-fast flex-wrap items-end justify-between gap-x-8 gap-y-6">
            <h1 class="heading text-[2.5rem] leading-[1.05] sm:text-5xl lg:text-[3.5rem]">{{ $heading }}</h1>
            @if ($segment)
                <div role="radiogroup" aria-label="{{ $segment['label'] }}"
                     class="-mx-4 flex max-w-[calc(100%+2rem)] overflow-x-auto px-4 [scrollbar-width:none] sm:mx-0 sm:max-w-full sm:px-0 [&::-webkit-scrollbar]:hidden">
                    <div class="flex rounded-sm border border-white/20">
                        @foreach ($segment['options'] as $value => $text)
                            <label class="flex min-h-11 shrink-0 cursor-pointer items-center px-5 text-sm font-medium whitespace-nowrap text-offwhite transition-colors hover:bg-white/5 has-checked:bg-gold-200 has-checked:text-charcoal-950 has-focus-visible:outline-2 has-focus-visible:-outline-offset-2 has-focus-visible:outline-gold-400">
                                <input type="radio" name="{{ $segment['name'] }}" value="{{ $value }}" form="filter-form" class="sr-only"
                                       onchange="this.form.requestSubmit()" @checked((string) $segment['value'] === (string) $value)>
                                {{ $text }}
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>

<div x-data="{ open: false }" x-effect="document.documentElement.classList.toggle('overflow-hidden', open)" @keydown.escape.window="open = false">
    {{-- Latar gelap bottom sheet (mobile) --}}
    <div x-show="open" x-cloak
         x-transition:enter="transition-opacity duration-300 ease-out"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity duration-200 ease-in"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="open = false" class="fixed inset-0 z-40 bg-black/70 backdrop-blur-[2px] lg:hidden" aria-hidden="true"></div>

    {{-- Bar filter: menempel di bawah header (desktop); bottom sheet (HP); tanpa JS tampil biasa di atas hasil. --}}
    <div class="lg:sticky lg:top-20 lg:z-20 lg:border-b lg:border-charcoal-950/10 lg:bg-white">
        <aside id="panel-filter" aria-label="{{ $filterLabel }}"
               :class="{
                   'max-lg:fixed max-lg:inset-x-0 max-lg:bottom-0 max-lg:z-40 max-lg:max-h-[85dvh] max-lg:overflow-y-auto max-lg:rounded-t-2xl max-lg:shadow-xl max-lg:transition-[transform,visibility] max-lg:duration-350 max-lg:ease-out-quint': true,
                   'max-lg:invisible max-lg:translate-y-full': ! open,
               }"
               class="surface-white mx-auto max-w-7xl p-5 sm:px-6 lg:bg-transparent lg:px-8 lg:py-3.5">
            <div class="mb-4 flex items-center justify-between lg:hidden" x-show="true" x-cloak>
                <h2 class="heading text-3xl">{{ __('site.catalog.filter') }}</h2>
                <button type="button" x-ref="sheetClose" @click="open = false" class="-mr-2 inline-flex size-11 items-center justify-center rounded-sm text-charcoal-950 hover:bg-charcoal-950/5" aria-label="{{ __('site.catalog.close_filter') }}">
                    <x-heroicon-o-x-mark class="size-6" aria-hidden="true" />
                </button>
            </div>
            {{ $filter }}
        </aside>
    </div>

    <section class="surface-light">
        <div class="mx-auto max-w-7xl px-4 pt-8 pb-24 sm:px-6 lg:px-8 lg:pt-10">
            {{-- Baris atas: jumlah hasil, tombol filter (mobile), urutan --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-muted" aria-live="polite">
                    <span class="font-semibold text-charcoal-950">{{ $total }}</span> {{ $totalLabel }}
                    @if ($note)
                        <span class="hidden text-xs lg:inline">· {{ $note }}</span>
                    @endif
                </p>
                <div class="flex items-center gap-2">
                    <button type="button" x-cloak x-show="true" @click="open = true; $nextTick(() => $refs.sheetClose.focus())"
                            aria-controls="panel-filter" :aria-expanded="open"
                            class="btn-line min-h-11 px-4 lg:hidden">
                        <x-heroicon-o-adjustments-horizontal class="size-5" aria-hidden="true" />
                        {{ __('site.catalog.filter') }}
                        @if ($activeCount)
                            <span class="inline-flex size-6 items-center justify-center rounded-sm bg-charcoal-950 text-xs text-gold-200">{{ $activeCount }}</span>
                            <span class="sr-only">{{ __('site.catalog.active') }}</span>
                        @endif
                    </button>
                    <label for="urut" class="sr-only">{{ __('site.catalog.sort') }}</label>
                    <select id="urut" name="urut" form="filter-form" onchange="this.form.requestSubmit()"
                            class="field-light min-h-11 w-auto max-w-[11rem] pr-9 sm:max-w-none">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if ($chips)
                <ul class="mt-4 flex flex-wrap items-center gap-2" aria-label="{{ __('site.catalog.active_filters') }}">
                    @foreach ($chips as $chip)
                        <li>
                            <a href="{{ $chip['url'] }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-charcoal-950 pr-3 pl-4 text-[0.8125rem] font-medium text-offwhite transition-colors duration-200 hover:bg-charcoal-900">
                                {{ $chip['label'] }}
                                <x-heroicon-o-x-mark class="size-4 text-gold-200" aria-hidden="true" />
                                <span class="sr-only">{{ __('site.catalog.remove_filter') }}</span>
                            </a>
                        </li>
                    @endforeach
                    <li>
                        <a href="{{ $clearUrl }}" class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-gold-700 underline-offset-2 hover:underline">{{ __('site.catalog.clear_all') }}</a>
                    </li>
                </ul>
            @endif

            {{ $slot }}
        </div>
    </section>
</div>
