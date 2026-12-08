@props(['filters' => []])
@php
    use App\Enums\BaliRegency;
    use App\Enums\PropertyType;
    use App\Support\Money;

    $select = 'field mt-1.5';
@endphp
{{-- GET biasa: tetap berfungsi tanpa JavaScript. --}}
<form id="filter-form" method="GET" action="{{ localized_route('properties.index') }}" onsubmit="dropEmptyFields(this)" class="space-y-5">
    <fieldset>
        <legend class="text-sm font-semibold text-stone-200">{{ __('site.catalog.listing_type') }}</legend>
        <div class="mt-1.5 grid grid-cols-3 gap-1 rounded-md bg-charcoal-800 p-1">
            @foreach (['' => __('site.catalog.all'), 'jual' => \App\Enums\ListingType::Sale->getLabel(), 'sewa' => \App\Enums\ListingType::Rent->getLabel()] as $value => $label)
                <label class="flex min-h-11 cursor-pointer items-center justify-center rounded-sm px-2 text-sm font-medium text-stone-300 transition-colors hover:text-offwhite has-checked:bg-charcoal-950 has-checked:text-gold-200 has-checked:ring-1 has-checked:ring-gold-500/40 has-focus-visible:outline-2 has-focus-visible:outline-gold-400">
                    <input type="radio" name="tipe" value="{{ $value }}" class="sr-only" @checked(($filters['tipe'] ?? '') === $value)>
                    {{ $label }}
                </label>
            @endforeach
        </div>
    </fieldset>

    <div>
        <label for="filter-jenis" class="text-sm font-semibold text-stone-200">{{ __('site.catalog.property_type') }}</label>
        <select id="filter-jenis" name="jenis" class="{{ $select }}">
            <option value="">{{ __('site.catalog.any_type') }}</option>
            @foreach (PropertyType::cases() as $type)
                <option value="{{ $type->slug() }}" @selected(($filters['jenis'] ?? '') === $type->slug())>{{ $type->getLabel() }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="filter-kabupaten" class="text-sm font-semibold text-stone-200">{{ __('site.catalog.regency') }}</label>
        <select id="filter-kabupaten" name="kabupaten" class="{{ $select }}">
            <option value="">{{ __('site.catalog.all_bali') }}</option>
            @foreach (BaliRegency::cases() as $regency)
                <option value="{{ $regency->slug() }}" @selected(($filters['kabupaten'] ?? '') === $regency->slug())>{{ $regency->getLabel() }}</option>
            @endforeach
        </select>
    </div>

    <fieldset>
        <legend class="text-sm font-semibold text-stone-200">{{ __('site.catalog.price_range') }}</legend>
        <div class="grid grid-cols-2 gap-2">
            @foreach (['harga_min' => [__('site.catalog.price_min'), __('site.catalog.min')], 'harga_max' => [__('site.catalog.price_max'), __('site.catalog.max')]] as $name => [$label, $empty])
                <div>
                    <label for="filter-{{ $name }}" class="sr-only">{{ $label }}</label>
                    <select id="filter-{{ $name }}" name="{{ $name }}" class="{{ $select }}">
                        <option value="">{{ $empty }}</option>
                        @foreach (\App\Models\Property::PRICE_STEPS as $step)
                            <option value="{{ $step }}" @selected(($filters[$name] ?? '') === (string) $step)>{{ Money::short($step) }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
        </div>
        <p class="mt-1.5 text-xs text-stone-400">{{ __('site.catalog.per_are_note') }}</p>
    </fieldset>

    <div>
        <label for="filter-q" class="text-sm font-semibold text-stone-200">{{ __('site.catalog.keyword') }}</label>
        <input id="filter-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('site.catalog.placeholders.property') }}"
               class="{{ $select }}">
    </div>

    <div class="flex gap-3 pt-1">
        <button type="submit" class="btn-primary flex-1 px-4">
            {{ __('site.catalog.apply') }}
        </button>
        <a href="{{ localized_route('properties.index') }}" class="btn-secondary px-4">
            {{ __('site.catalog.reset') }}
        </a>
    </div>
</form>
