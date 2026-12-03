@props(['category', 'filters' => [], 'options' => []])
@php
    use App\Enums\AssetCategory;

    // Urutan & label dropdown; hanya yang punya pilihan untuk kategori ini yang tampil (lihat AssetController::options()).
    $selects = [
        'kategori' => ['Kategori', 'Semua kategori'],
        'merek' => ['Merek', 'Semua merek'],
        'bodi' => ['Tipe bodi', 'Semua tipe'],
        'tipe' => ['Tipe motor', 'Semua tipe'],
        'transmisi' => ['Transmisi', 'Semua transmisi'],
        'bbm' => ['Bahan bakar', 'Semua bahan bakar'],
        'tahun_min' => ['Tahun', 'Semua tahun'],
        'kondisi' => ['Kondisi', 'Semua kondisi'],
        'kabupaten' => ['Kabupaten/kota', 'Seluruh Bali'],
    ];
    $placeholder = match ($category) {
        AssetCategory::Car => 'mis. Innova, Fortuner',
        AssetCategory::Motorcycle => 'mis. Vario, NMAX',
        AssetCategory::Other => 'mis. genset, jam tangan',
    };
@endphp
{{-- GET biasa: tetap berfungsi tanpa JavaScript. --}}
<form id="filter-form" method="GET" action="{{ route('assets.index', $category->slug()) }}" onsubmit="dropEmptyFields(this)" class="space-y-5">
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
        <legend class="text-sm font-semibold text-stone-200">Rentang harga</legend>
        <div class="grid grid-cols-2 gap-2">
            @foreach (['harga_min' => ['Harga minimum', 'Min'], 'harga_max' => ['Harga maksimum', 'Maks']] as $name => [$label, $empty])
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
        <label for="filter-q" class="text-sm font-semibold text-stone-200">Kata kunci</label>
        <input id="filter-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ $placeholder }}" class="field mt-1.5">
    </div>

    <div class="flex gap-3 pt-1">
        <button type="submit" class="btn-primary flex-1 px-4">Terapkan</button>
        <a href="{{ route('assets.index', $category->slug()) }}" class="btn-secondary px-4">Reset</a>
    </div>
</form>
