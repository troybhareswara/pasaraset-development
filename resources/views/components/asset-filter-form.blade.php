@props(['category', 'filters' => [], 'options' => [], 'skip' => null])
@php
    use App\Enums\AssetCategory;

    // Urutan & label dropdown; hanya yang punya pilihan untuk kategori ini yang tampil (lihat AssetController::options()).
    // `skip`: filter yang sudah tampil sebagai segmen di kepala katalog (terhubung lewat form="filter-form").
    $selects = __('site.catalog.asset_filters');
    $placeholder = __('site.catalog.placeholders.'.match ($category) {
        AssetCategory::Car => 'car',
        AssetCategory::Motorcycle => 'motorcycle',
        AssetCategory::Other => 'other',
    });
    $label = 'text-sm font-semibold text-charcoal-950 lg:sr-only';
    $control = 'field-light mt-1.5 lg:mt-0';
@endphp
{{-- GET biasa: tetap berfungsi tanpa JavaScript. Redesign Figma: bar mendatar di desktop, bottom sheet di HP. --}}
<form id="filter-form" method="GET" action="{{ localized_route('assets.index', $category->slug()) }}" onsubmit="dropEmptyFields(this)"
      class="grid gap-4 lg:flex lg:flex-wrap lg:items-center lg:gap-3">
    <div class="lg:min-w-48 lg:flex-1">
        <label for="filter-q" class="{{ $label }}">{{ __('site.catalog.keyword') }}</label>
        <div class="relative">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3.5 mt-0.75 size-5 -translate-y-1/2 text-muted lg:mt-0" aria-hidden="true" />
            <input id="filter-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ $placeholder }}" class="{{ $control }} border-transparent bg-offwhite pl-11 focus:bg-white">
        </div>
    </div>

    @foreach ($selects as $name => [$selectLabel, $empty])
        @if (! empty($options[$name]) && $name !== $skip)
            <div class="lg:w-44">
                <label for="filter-{{ $name }}" class="{{ $label }}">{{ $selectLabel }}</label>
                <select id="filter-{{ $name }}" name="{{ $name }}" class="{{ $control }}">
                    <option value="">{{ $empty }}</option>
                    @foreach ($options[$name] as $value => $text)
                        <option value="{{ $value }}" @selected((string) ($filters[$name] ?? '') === (string) $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    @endforeach

    <fieldset class="lg:contents">
        <legend class="{{ $label }}">{{ __('site.catalog.price_range') }}</legend>
        <div class="grid grid-cols-2 gap-2 lg:contents">
            @foreach (['harga_min' => [__('site.catalog.price_min'), __('site.catalog.price_min_short')], 'harga_max' => [__('site.catalog.price_max'), __('site.catalog.price_max_short')]] as $name => [$fieldLabel, $empty])
                <div class="lg:w-40">
                    <label for="filter-{{ $name }}" class="sr-only">{{ $fieldLabel }}</label>
                    <select id="filter-{{ $name }}" name="{{ $name }}" class="{{ $control }}">
                        <option value="">{{ $empty }}</option>
                        @foreach ($options['harga'] ?? [] as $value => $text)
                            <option value="{{ $value }}" @selected((string) ($filters[$name] ?? '') === (string) $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
        </div>
    </fieldset>

    <div class="flex gap-3 pt-1 lg:pt-0">
        <button type="submit" class="btn-ink flex-1 px-6 lg:flex-none">{{ __('site.catalog.apply') }}</button>
        <a href="{{ localized_route('assets.index', $category->slug()) }}" class="btn-line px-5 lg:hidden">{{ __('site.catalog.reset') }}</a>
    </div>
</form>
