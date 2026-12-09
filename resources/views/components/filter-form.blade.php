@props(['filters' => []])
@php
    use App\Enums\BaliRegency;
    use App\Enums\PropertyType;
    use App\Support\Money;

    // Redesign Figma: bar filter mendatar di desktop (label tersembunyi, pilihan pertama menjelaskan isinya),
    // daftar bertumpuk di bottom sheet HP. Tipe (Semua/Dijual/Disewakan) ada di kepala katalog, terhubung lewat form="filter-form".
    $label = 'text-sm font-semibold text-charcoal-950 lg:sr-only';
    $control = 'field-light mt-1.5 lg:mt-0';
@endphp
{{-- GET biasa: tetap berfungsi tanpa JavaScript. --}}
<form id="filter-form" method="GET" action="{{ localized_route('properties.index') }}" onsubmit="dropEmptyFields(this)"
      class="grid gap-4 lg:flex lg:flex-nowrap lg:items-center lg:gap-3">
    <div class="lg:min-w-0 lg:flex-1 xl:flex-[1.6]">
        <label for="filter-q" class="{{ $label }}">{{ __('site.catalog.keyword') }}</label>
        <div class="relative">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3.5 mt-0.75 size-5 -translate-y-1/2 text-muted lg:mt-0" aria-hidden="true" />
            <input id="filter-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('site.catalog.placeholders.property') }}"
                   class="{{ $control }} border-transparent bg-offwhite pl-11 focus:bg-white">
        </div>
    </div>

    <div class="lg:min-w-0 lg:max-w-44 lg:flex-1">
        <label for="filter-jenis" class="{{ $label }}">{{ __('site.catalog.property_type') }}</label>
        <select id="filter-jenis" name="jenis" class="{{ $control }}">
            <option value="">{{ __('site.catalog.any_type') }}</option>
            @foreach (PropertyType::cases() as $type)
                <option value="{{ $type->slug() }}" @selected(($filters['jenis'] ?? '') === $type->slug())>{{ $type->getLabel() }}</option>
            @endforeach
        </select>
    </div>

    <div class="lg:min-w-0 lg:max-w-44 lg:flex-1">
        <label for="filter-kabupaten" class="{{ $label }}">{{ __('site.catalog.regency') }}</label>
        <select id="filter-kabupaten" name="kabupaten" class="{{ $control }}">
            <option value="">{{ __('site.catalog.all_bali') }}</option>
            @foreach (BaliRegency::cases() as $regency)
                <option value="{{ $regency->slug() }}" @selected(($filters['kabupaten'] ?? '') === $regency->slug())>{{ $regency->getLabel() }}</option>
            @endforeach
        </select>
    </div>

    <fieldset class="lg:contents">
        <legend class="{{ $label }}">{{ __('site.catalog.price_range') }}</legend>
        <div class="grid grid-cols-2 gap-2 lg:contents">
            @foreach (['harga_min' => [__('site.catalog.price_min'), __('site.catalog.price_min_short')], 'harga_max' => [__('site.catalog.price_max'), __('site.catalog.price_max_short')]] as $name => [$fieldLabel, $empty])
                <div class="lg:min-w-0 lg:max-w-40 lg:flex-1">
                    <label for="filter-{{ $name }}" class="sr-only">{{ $fieldLabel }}</label>
                    <select id="filter-{{ $name }}" name="{{ $name }}" class="{{ $control }}">
                        <option value="">{{ $empty }}</option>
                        @foreach (\App\Models\Property::PRICE_STEPS as $step)
                            <option value="{{ $step }}" @selected(($filters[$name] ?? '') === (string) $step)>{{ Money::short($step) }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
        </div>
        <p class="mt-1.5 text-xs text-muted lg:hidden">{{ __('site.catalog.per_are_note') }}</p>
    </fieldset>

    {{-- Di bottom sheet HP tombol menempel di bawah, jadi tetap terlihat walau daftar filter panjang. --}}
    <div class="flex gap-3 pt-1 max-lg:sticky max-lg:-bottom-5 max-lg:-mx-5 max-lg:border-t max-lg:border-charcoal-950/10 max-lg:bg-white max-lg:px-5 max-lg:pt-4 max-lg:pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:max-lg:-mx-6 sm:max-lg:px-6 lg:pt-0">
        <button type="submit" class="btn-ink flex-1 px-6 lg:flex-none">
            {{ __('site.catalog.apply') }}
        </button>
        <a href="{{ localized_route('properties.index') }}" class="btn-line px-5 lg:hidden">
            {{ __('site.catalog.reset') }}
        </a>
    </div>
</form>
