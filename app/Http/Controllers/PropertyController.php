<?php

namespace App\Http\Controllers;

use App\Enums\BaliRegency;
use App\Enums\ListingType;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Http\Controllers\Concerns\CountsViews;
use App\Http\Controllers\Concerns\SimilarListings;
use App\Models\Property;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PropertyController extends Controller
{
    use CountsViews, SimilarListings;

    /** Parameter filter yang dikenali (§5). */
    public const FILTERS = ['tipe', 'jenis', 'kabupaten', 'harga_min', 'harga_max', 'q', 'urut'];

    public function index(Request $request): View
    {
        $filters = array_filter($request->only(self::FILTERS), fn ($value) => is_string($value) && trim($value) !== '');

        $properties = Property::public()
            ->filter($filters)
            ->with('media')
            ->paginate(12)
            ->withQueryString();

        return view('properties.index', [
            'properties' => $properties,
            'filters' => $filters,
            'heading' => $this->heading($filters),
            'chips' => $this->chips($filters),
        ]);
    }

    public function show(Request $request, Property $property): View
    {
        abort_if($property->status === PropertyStatus::Draft, 404);

        $this->countView($request, $property);

        $similar = Property::public()
            ->with('media')
            ->whereKeyNot($property->id)
            ->where(fn ($q) => $q->where('property_type', $property->property_type)->orWhere('regency', $property->regency))
            ->latest('published_at')
            ->take(3)
            ->get();
        $similar = $this->fillSimilar($similar, $property);

        return view('properties.show', compact('property', 'similar'));
    }

    /** "Tanah dijual di Badung", "Properti disewakan di Bali", "Semua properti di Bali" (sentence case, lang/id/site.php). */
    private function heading(array $filters): string
    {
        $kind = PropertyType::fromSlug($filters['jenis'] ?? null)?->getLabel();
        $type = ListingType::fromSlug($filters['tipe'] ?? null)?->getLabel();
        $regency = BaliRegency::fromSlug($filters['kabupaten'] ?? null)?->getLabel() ?? 'Bali';

        if (! $kind && ! $type) {
            return __('site.catalog.all_properties', ['region' => $regency]);
        }

        return __('site.catalog.heading', [
            'subject' => trim(($kind ?? __('site.nav.properties')).' '.mb_strtolower((string) $type)),
            'region' => $regency,
        ]);
    }

    /**
     * Chip filter aktif (bisa dihapus satu per satu). Urutan tidak dihitung sebagai filter.
     *
     * @return list<array{label: string, url: string}>
     */
    private function chips(array $filters): array
    {
        $labels = [
            'tipe' => fn ($v) => ListingType::fromSlug($v)?->getLabel(),
            'jenis' => fn ($v) => PropertyType::fromSlug($v)?->getLabel(),
            'kabupaten' => fn ($v) => BaliRegency::fromSlug($v)?->getLabel(),
            'harga_min' => fn ($v) => is_numeric($v) ? __('site.chip.min', ['price' => Money::short((int) $v)]) : null,
            'harga_max' => fn ($v) => is_numeric($v) ? __('site.chip.max', ['price' => Money::short((int) $v)]) : null,
            'q' => fn ($v) => '"'.Str::limit($v, 30).'"',
        ];

        $chips = [];
        foreach ($labels as $key => $label) {
            if (isset($filters[$key]) && ($text = $label($filters[$key]))) {
                $chips[] = ['label' => $text, 'url' => localized_route('properties.index', Arr::except($filters, [$key]))];
            }
        }

        return $chips;
    }
}
