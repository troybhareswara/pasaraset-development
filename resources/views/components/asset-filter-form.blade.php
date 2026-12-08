@props(['category', 'filters' => [], 'options' => []])
@php
    use App\Enums\AssetCategory;

    // Urutan & label dropdown; hanya yang punya pilihan untuk kategori ini yang tampil (lihat AssetController::options()).
    $selects = __('site.catalog.asset_filters');
    $placeholder = __('site.catalog.placeholders.'.match ($category) {
        AssetCategory::Car => 'car',
        AssetCategory::Motorcycle => 'motorcycle',
        AssetCategory::Other => 'other',
    });
@endphp
{{-- GET biasa: tetap berfungsi tanpa JavaScript. --}}
<form id="filter-form" method="GET" action="{{ localized_route('assets.index', $category->slug()) }}" onsubmit="dropEmptyFields(this)" class="space-y-5">
    @foreach ($selects as $name => [$label, $empty])
        @if (! empty($options[$name]))
            <div>
                <label for="filter-{{ $name }}" class="text-sm font-semibold text-stone-200">{{ $label }}</label>
                <select id="filter-{{ $name }}" name="{{ $name }}" class="field mt-1.5">
                    <option value="">{{ $empty }}</option>
                    @foreach ($options[$name] as $value => $text)
                        <option value="{{ $value }}" @selected((string) ($filters[$name] ?? '') === (string) $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    @endforeach

    <fieldset>
        <legend class="text-sm font-semibold text-stone-200">{{ __('site.catalog.price_range') }}</legend>
        <div class="grid grid-cols-2 gap-2">
            @foreach (['harga_min' => [__('site.catalog.price_min'), __('site.catalog.min')], 'harga_max' => [__('site.catalog.price_max'), __('site.catalog.max')]] as $name => [$label, $empty])
                <div>
                    <label for="filter-{{ $name }}" class="sr-only">{{ $label }}</label>
                    <select id="filter-{{ $name }}" name="{{ $name }}" class="field mt-1.5">
                        <option value="">{{ $empty }}</option>
                        @foreach ($options['harga'] ?? [] as $value => $text)
                            <option value="{{ $value }}" @selected((string) ($filters[$name] ?? '') === (string) $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
        </div>
    </fieldset>

    <div>
        <label for="filter-q" class="text-sm font-semibold text-stone-200">{{ __('site.catalog.keyword') }}</label>
        <input id="filter-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ $placeholder }}" class="field mt-1.5">
    </div>

    <div class="flex gap-3 pt-1">
        <button type="submit" class="btn-primary flex-1 px-4">{{ __('site.catalog.apply') }}</button>
        <a href="{{ localized_route('assets.index', $category->slug()) }}" class="btn-secondary px-4">{{ __('site.catalog.reset') }}</a>
    </div>
</form>
