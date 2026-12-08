<?php

namespace App\Http\Controllers;

use App\Enums\AssetCategory;
use App\Enums\AssetCondition;
use App\Enums\BaliRegency;
use App\Enums\CarBodyType;
use App\Enums\FuelType;
use App\Enums\MotorcycleType;
use App\Enums\PropertyStatus;
use App\Enums\Transmission;
use App\Http\Controllers\Concerns\CountsViews;
use App\Http\Controllers\Concerns\SimilarListings;
use App\Models\Asset;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Katalog & detail aset non-properti: /mobil, /motor, /aset-lainnya. */
class AssetController extends Controller
{
    use CountsViews, SimilarListings;

    /** Parameter filter yang dikenali. */
    public const FILTERS = ['merek', 'bodi', 'tipe', 'transmisi', 'bbm', 'tahun_min', 'kondisi', 'kategori', 'kabupaten', 'harga_min', 'harga_max', 'q', 'urut'];

    /** Parameter yang membentuk URL kanonis (halaman kategori yang layak diindeks). */
    public const CANONICAL = ['merek', 'bodi', 'tipe', 'kategori', 'kabupaten'];

    public function index(Request $request, string $category): View
    {
        $category = AssetCategory::fromSlug($category);
        $filters = array_filter($request->only(self::FILTERS), fn ($value) => is_string($value) && trim($value) !== '');

        $assets = Asset::public()
            ->where('category', $category)
            ->filter($filters)
            ->with('media')
            ->paginate(12)
            ->withQueryString();

        return view('assets.index', [
            'category' => $category,
            'assets' => $assets,
            'filters' => $filters,
            'options' => $this->options($category),
            'heading' => $this->heading($category, $filters),
            'chips' => $this->chips($category, $filters),
        ]);
    }

    public function show(Request $request, string $category, Asset $asset): View|RedirectResponse
    {
        abort_if($asset->status === PropertyStatus::Draft, 404);

        // Kategori diubah di admin → arahkan ke URL yang benar, jangan 404.
        if ($asset->category !== AssetCategory::fromSlug($category)) {
            return redirect($asset->url(), 301);
        }

        $this->countView($request, $asset);

        $similar = Asset::public()
            ->with('media')
            ->where('category', $asset->category)
            ->whereKeyNot($asset->id)
            ->orderByRaw('CASE WHEN brand = ? OR subcategory = ? THEN 0 ELSE 1 END', [$asset->brand, $asset->subcategory])
            ->latest('published_at')
            ->take(3)
            ->get();
        $similar = $this->fillSimilar($similar, $asset);

        return view('assets.show', compact('asset', 'similar'));
    }

    /**
     * Pilihan dropdown filter. Merek & sub-kategori diambil dari listing yang tampil, jadi tidak ada pilihan kosong.
     *
     * @return array<string, array<string, string>>
     */
    private function options(AssetCategory $category): array
    {
        $public = fn () => Asset::query()->where('category', $category)->where('status', '!=', PropertyStatus::Draft);
        $distinct = fn (string $column): array => $public()->whereNotNull($column)->distinct()->orderBy($column)->pluck($column)
            ->mapWithKeys(fn ($v) => [$v => $v])->all();
        $enum = fn (array $cases): array => collect($cases)->mapWithKeys(fn ($c) => [$c->slug() => $c->getLabel()])->all();

        $years = $category->hasField('year') && ($oldest = $public()->min('year'))
            ? collect(range((int) now()->year, (int) $oldest))->mapWithKeys(fn ($y) => [$y => __('site.catalog.year_from', ['year' => $y])])->all()
            : [];

        return array_filter([
            'merek' => $category->hasField('brand') ? $distinct('brand') : [],
            'kategori' => $category->hasField('subcategory') ? $distinct('subcategory') : [],
            'bodi' => $category->hasField('car_body') ? $enum(CarBodyType::cases()) : [],
            'tipe' => $category->hasField('motorcycle_type') ? $enum(MotorcycleType::cases()) : [],
            'transmisi' => $enum(Transmission::forCategory($category)),
            'bbm' => $category->hasField('fuel') ? $enum(FuelType::cases()) : [],
            'kondisi' => $enum(AssetCondition::forCategory($category)),
            'tahun_min' => $years,
            'kabupaten' => $enum(BaliRegency::cases()),
            'harga' => collect($category->priceSteps())->mapWithKeys(fn ($v) => [$v => Money::short($v)])->all(),
        ]);
    }

    /** "Mobil SUV Toyota dijual di Badung", "Motor big bike dijual di Bali", "Peralatan usaha dijual di Bali" */
    private function heading(AssetCategory $category, array $filters): string
    {
        // Sentence case: tipe di tengah kalimat ditulis kecil, kecuali singkatan (MPV, SUV).
        $inline = fn (?string $label) => $label && $label !== mb_strtoupper($label) ? mb_strtolower($label) : $label;
        $parts = array_filter([
            $filters['kategori'] ?? $category->getLabel(),
            $inline(CarBodyType::fromSlug($filters['bodi'] ?? null)?->getLabel()),
            $inline(MotorcycleType::fromSlug($filters['tipe'] ?? null)?->getLabel()),
            $filters['merek'] ?? null,
        ]);
        $regency = BaliRegency::fromSlug($filters['kabupaten'] ?? null)?->getLabel() ?? 'Bali';

        return __('site.catalog.heading', ['subject' => implode(' ', $parts).' '.__('site.catalog.for_sale'), 'region' => $regency]);
    }

    /**
     * Chip filter aktif (bisa dihapus satu per satu). Urutan tidak dihitung sebagai filter.
     *
     * @return list<array{label: string, url: string}>
     */
    private function chips(AssetCategory $category, array $filters): array
    {
        $labels = [
            'merek' => fn ($v) => $v,
            'kategori' => fn ($v) => $v,
            'bodi' => fn ($v) => CarBodyType::fromSlug($v)?->getLabel(),
            'tipe' => fn ($v) => MotorcycleType::fromSlug($v)?->getLabel(),
            'transmisi' => fn ($v) => Transmission::fromSlug($v)?->getLabel(),
            'bbm' => fn ($v) => FuelType::fromSlug($v)?->getLabel(),
            'kondisi' => fn ($v) => AssetCondition::fromSlug($v)?->getLabel(),
            'tahun_min' => fn ($v) => is_numeric($v) ? __('site.chip.year', ['year' => $v]) : null,
            'kabupaten' => fn ($v) => BaliRegency::fromSlug($v)?->getLabel(),
            'harga_min' => fn ($v) => is_numeric($v) ? __('site.chip.min', ['price' => Money::short((int) $v)]) : null,
            'harga_max' => fn ($v) => is_numeric($v) ? __('site.chip.max', ['price' => Money::short((int) $v)]) : null,
            'q' => fn ($v) => '"'.Str::limit($v, 30).'"',
        ];

        return Collection::make($labels)
            ->filter(fn ($label, $key) => isset($filters[$key]) && $label($filters[$key]))
            ->map(fn ($label, $key) => [
                'label' => $label($filters[$key]),
                'url' => localized_route('assets.index', ['category' => $category->slug(), ...Arr::except($filters, [$key])]),
            ])
            ->values()->all();
    }
}
