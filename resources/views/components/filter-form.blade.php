@props(['filters' => []])
@php
    use App\Enums\BaliRegency;
    use App\Enums\PropertyType;
    use App\Support\Money;

    $priceSteps = [10_000_000, 50_000_000, 100_000_000, 500_000_000, 1_000_000_000, 2_000_000_000, 5_000_000_000, 10_000_000_000, 20_000_000_000];
    $select = 'mt-1.5 block min-h-11 w-full rounded-lg border border-stone-300 bg-white px-3 text-base text-stone-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none';
@endphp
{{-- GET biasa: tetap berfungsi tanpa JavaScript. --}}
<form id="filter-form" method="GET" action="{{ route('properties.index') }}" onsubmit="dropEmptyFields(this)" class="space-y-5">
    <fieldset>
        <legend class="text-sm font-semibold text-stone-900">Tipe</legend>
        <div class="mt-1.5 grid grid-cols-3 gap-1 rounded-lg bg-stone-100 p-1">
            @foreach (['' => 'Semua', 'jual' => 'Dijual', 'sewa' => 'Disewakan'] as $value => $label)
                <label class="flex min-h-11 cursor-pointer items-center justify-center rounded-md px-2 text-sm font-medium text-stone-700 has-checked:bg-white has-checked:text-brand-700 has-checked:shadow-sm has-focus-visible:outline-2 has-focus-visible:outline-brand-600">
                    <input type="radio" name="tipe" value="{{ $value }}" class="sr-only" @checked(($filters['tipe'] ?? '') === $value)>
                    {{ $label }}
                </label>
            @endforeach
        </div>
    </fieldset>

    <div>
        <label for="filter-jenis" class="text-sm font-semibold text-stone-900">Jenis properti</label>
        <select id="filter-jenis" name="jenis" class="{{ $select }}">
            <option value="">Semua jenis</option>
            @foreach (PropertyType::cases() as $type)
                <option value="{{ $type->slug() }}" @selected(($filters['jenis'] ?? '') === $type->slug())>{{ $type->getLabel() }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="filter-kabupaten" class="text-sm font-semibold text-stone-900">Kabupaten/kota</label>
        <select id="filter-kabupaten" name="kabupaten" class="{{ $select }}">
            <option value="">Seluruh Bali</option>
            @foreach (BaliRegency::cases() as $regency)
                <option value="{{ $regency->slug() }}" @selected(($filters['kabupaten'] ?? '') === $regency->slug())>{{ $regency->getLabel() }}</option>
            @endforeach
        </select>
    </div>

    <fieldset>
        <legend class="text-sm font-semibold text-stone-900">Rentang harga</legend>
        <div class="grid grid-cols-2 gap-2">
            @foreach (['harga_min' => ['Harga minimum', 'Min'], 'harga_max' => ['Harga maksimum', 'Maks']] as $name => [$label, $empty])
                <div>
                    <label for="filter-{{ $name }}" class="sr-only">{{ $label }}</label>
                    <select id="filter-{{ $name }}" name="{{ $name }}" class="{{ $select }}">
                        <option value="">{{ $empty }}</option>
                        @foreach ($priceSteps as $step)
                            <option value="{{ $step }}" @selected(($filters[$name] ?? '') === (string) $step)>{{ Money::short($step) }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
        </div>
        <p class="mt-1.5 text-xs text-stone-500">Harga tanah per are dihitung dari total luasnya.</p>
    </fieldset>

    <div>
        <label for="filter-q" class="text-sm font-semibold text-stone-900">Kata kunci</label>
        <input id="filter-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="mis. Canggu, villa"
               class="{{ $select }} placeholder:text-stone-400">
    </div>

    <div class="flex gap-3 pt-1">
        <button type="submit" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg bg-brand-600 px-4 font-semibold text-white transition-colors hover:bg-brand-700">
            Terapkan
        </button>
        <a href="{{ route('properties.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-stone-300 bg-white px-4 font-semibold text-stone-800 hover:bg-stone-50">
            Reset
        </a>
    </div>
</form>
