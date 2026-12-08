<?php

namespace App\Models;

use App\Contracts\Listing;
use App\Enums\AssetCategory;
use App\Enums\AssetCondition;
use App\Enums\BaliRegency;
use App\Enums\CarBodyType;
use App\Enums\FuelType;
use App\Enums\MotorcycleType;
use App\Enums\PropertyStatus;
use App\Enums\Transmission;
use App\Enums\VehicleFeature;
use App\Models\Concerns\HasEnglishVersion;
use App\Models\Concerns\HasListingGallery;
use App\Support\Html;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Aset non-properti yang dijual: mobil, motor, aset lainnya.
 * Field yang berlaku per kategori: AssetCategory::FIELD_RULES.
 */
class Asset extends Model implements HasMedia, Listing
{
    use HasEnglishVersion, HasFactory, HasListingGallery, SoftDeletes;

    protected $guarded = ['id', 'code', 'views_count', 'whatsapp_clicks'];

    protected function casts(): array
    {
        return [
            'category' => AssetCategory::class,
            'status' => PropertyStatus::class,
            'condition' => AssetCondition::class,
            'car_body' => CarBodyType::class,
            'motorcycle_type' => MotorcycleType::class,
            'transmission' => Transmission::class,
            'fuel' => FuelType::class,
            'regency' => BaliRegency::class,
            'features' => 'array',
            'specs' => 'array',
            'price' => 'integer',
            'year' => 'integer',
            'engine_cc' => 'integer',
            'mileage_km' => 'integer',
            'seats' => 'integer',
            'owner_number' => 'integer',
            'is_featured' => 'boolean',
            'is_negotiable' => 'boolean',
            'has_bpkb' => 'boolean',
            'bpkb_own_name' => 'boolean',
            'stnk_active' => 'boolean',
            'has_invoice' => 'boolean',
            'has_spare_key' => 'boolean',
            'official_service' => 'boolean',
            'has_service_book' => 'boolean',
            'tax_valid_until' => 'date',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Asset $asset) {
            $asset->code ??= self::nextCode($asset->category);
        });

        static::saving(function (Asset $asset) {
            // Slug hanya dibuat otomatis saat kosong, jadi link yang sudah dibagikan tidak berubah saat judul diedit.
            $asset->slug = self::uniqueSlug($asset->slug ?: $asset->title, $asset->id);

            if ($asset->status !== PropertyStatus::Draft && $asset->published_at === null) {
                $asset->published_at = now();
            }
        });
    }

    /** MB-0001, MT-0001, AL-0001 — berurutan per kategori. */
    public static function nextCode(AssetCategory $category): string
    {
        $prefix = $category->codePrefix().'-';
        $last = static::withTrashed()->where('code', 'like', $prefix.'%')->max('code');
        $number = $last ? (int) substr($last, strlen($prefix)) + 1 : 1;

        return $prefix.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($source), 170, '') ?: 'aset';
        $slug = $base;

        for ($i = 2; static::withTrashed()->where('slug', $slug)->whereKeyNot($ignoreId)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    // ---- Scopes -----------------------------------------------------------

    /** Tampil publik: bukan draf. Terjual diurutkan paling akhir. */
    #[Scope]
    protected function public(Builder $query): void
    {
        $query->where('status', '!=', PropertyStatus::Draft)
            ->orderByRaw("CASE WHEN status = 'sold' THEN 1 ELSE 0 END");
    }

    /**
     * Filter katalog dari query string: merek, bodi, tipe, transmisi, bbm, tahun_min, kondisi, kategori,
     * kabupaten, harga_min, harga_max, q, urut. Kategori sendiri ditentukan URL (/mobil, /motor, /aset-lainnya).
     *
     * @param  array<string, mixed>  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        foreach (['merek' => 'brand', 'kategori' => 'subcategory'] as $param => $column) {
            if (is_string($filters[$param] ?? null)) {
                $query->where($column, $filters[$param]);
            }
        }

        $enums = [
            'bodi' => ['car_body', CarBodyType::class],
            'tipe' => ['motorcycle_type', MotorcycleType::class],
            'transmisi' => ['transmission', Transmission::class],
            'bbm' => ['fuel', FuelType::class],
            'kondisi' => ['condition', AssetCondition::class],
            'kabupaten' => ['regency', BaliRegency::class],
        ];
        foreach ($enums as $param => [$column, $enum]) {
            if ($case = $enum::fromSlug($filters[$param] ?? null)) {
                $query->where($column, $case);
            }
        }

        if (is_numeric($filters['tahun_min'] ?? null)) {
            $query->where('year', '>=', (int) $filters['tahun_min']);
        }

        if (is_numeric($filters['harga_min'] ?? null)) {
            $query->where('price', '>=', (int) $filters['harga_min']);
        }

        if (is_numeric($filters['harga_max'] ?? null)) {
            $query->where('price', '<=', (int) $filters['harga_max']);
        }

        if (is_string($filters['q'] ?? null) && trim($filters['q']) !== '') {
            $term = '%'.trim($filters['q']).'%';
            $query->where(fn (Builder $q) => $q->where('title', 'like', $term)
                ->orWhere('brand', 'like', $term)
                ->orWhere('model', 'like', $term)
                ->orWhere('subcategory', 'like', $term)
                ->orWhere('area', 'like', $term));
        }

        match ($filters['urut'] ?? null) {
            'termurah' => $query->orderBy('price'),
            'termahal' => $query->orderByDesc('price'),
            'tahun-terbaru' => $query->orderByDesc('year'),
            'km-terendah' => $query->orderByRaw('mileage_km IS NULL')->orderBy('mileage_km'),
            default => $query->latest('published_at'),
        };
    }

    // ---- Listing (kontrak bersama dengan Property) --------------------------

    public function url(): string
    {
        return localized_route('assets.show', ['category' => $this->category->slug(), 'asset' => $this]);
    }

    public function whatsappUrl(int $contact = 0): string
    {
        return route('assets.whatsapp', ['category' => $this->category->slug(), 'asset' => $this] + $this->whatsappQuery($contact));
    }

    public function formattedPrice(): string
    {
        return Money::short($this->price);
    }

    public function location(): string
    {
        return $this->area.', '.$this->regency->getLabel();
    }

    /** ["Dijual", "Mobil"] / ["Dijual", "Alat Berat"] */
    public function badges(): array
    {
        return [__('site.badge.for_sale'), $this->category === AssetCategory::Other ? ($this->subcategory ?: __('site.badge.asset')) : $this->category->getLabel()];
    }

    /** Ringkas untuk kartu: kendaraan "2021 · 45.000 km · CVT", aset lain "Bekas · 2020". */
    public function cardSpecs(): array
    {
        $items = $this->category->isVehicle()
            ? [
                [__('site.asset_spec.year'), $this->year],
                [__('site.asset_spec.mileage'), $this->mileage_km !== null ? self::km($this->mileage_km) : null],
                [__('site.asset_spec.transmission'), $this->transmission?->shortLabel()],
            ]
            : [
                [__('site.asset_spec.condition'), $this->condition?->getLabel()],
                [__('site.asset_spec.year'), $this->year],
            ];

        return collect($items)
            ->filter(fn ($item) => $item[1] !== null && $item[1] !== '')
            ->map(fn ($item) => ['label' => $item[0], 'short' => '', 'card' => (string) $item[1]])
            ->values()->all();
    }

    public function isClosed(): bool
    {
        return $this->status->isClosed();
    }

    // ---- Tampilan detail ------------------------------------------------------

    /** "Toyota Innova Zenix 2.0 Q" — nama kendaraan tanpa judul iklan. */
    public function vehicleName(): string
    {
        return trim(implode(' ', array_filter([$this->brand, $this->model, $this->variant])));
    }

    public function fullPrice(): string
    {
        return Money::full($this->price);
    }

    /**
     * Spesifikasi utama untuk halaman detail (hanya yang relevan & terisi).
     *
     * @return list<array{label: string, value: string, icon: string}>
     */
    public function detailSpecs(): array
    {
        $rows = [
            ['subcategory', __('site.asset_spec.category'), 'o-tag', fn ($v) => $v],
            ['brand', __('site.asset_spec.brand'), 'o-check-badge', fn ($v) => $v],
            ['year', __('site.asset_spec.year'), 'o-calendar', fn ($v) => (string) $v],
            ['mileage_km', __('site.asset_spec.mileage'), 'o-map', fn ($v) => self::km($v)],
            ['transmission', __('site.asset_spec.transmission'), 'o-cog-6-tooth', fn ($v) => $v->getLabel()],
            ['fuel', __('site.asset_spec.fuel'), 'o-fire', fn ($v) => $v->getLabel()],
            ['engine_cc', __('site.asset_spec.engine'), 'o-bolt', fn ($v) => Money::decimal($v, 0).' cc'],
            ['car_body', __('site.asset_spec.car_body'), 'pa-car', fn ($v) => $v->getLabel()],
            ['motorcycle_type', __('site.asset_spec.motorcycle_type'), 'pa-motorbike', fn ($v) => $v->getLabel()],
            ['seats', __('site.asset_spec.seats'), 'o-user-group', fn ($v) => trans_choice('site.asset_spec.seats_value', $v)],
            ['color', __('site.asset_spec.color'), 'o-swatch', fn ($v) => $v],
            ['condition', __('site.asset_spec.condition'), 'o-sparkles', fn ($v) => $v->getLabel()],
        ];

        $specs = [];
        foreach ($rows as [$field, $label, $icon, $format]) {
            $value = $this->{$field};
            if ($value === null || $value === '' || ! $this->category->hasField($field)) {
                continue;
            }
            $specs[] = ['label' => $label, 'value' => $format($value), 'icon' => $icon];
        }

        return $specs;
    }

    /**
     * Dokumen & legalitas kendaraan. Hanya yang dicentang "ya" yang ditampilkan.
     *
     * @return list<string>
     */
    public function documentList(): array
    {
        return array_values(array_filter([
            $this->has_bpkb ? __('site.asset_doc.bpkb') : null,
            $this->bpkb_own_name ? __('site.asset_doc.bpkb_own_name') : null,
            $this->stnk_active ? __('site.asset_doc.stnk') : null,
            $this->tax_valid_until ? __('site.asset_doc.tax_until', ['date' => $this->tax_valid_until->translatedFormat('F Y')]) : null,
            $this->plate_region ? __('site.asset_doc.plate', ['region' => $this->plate_region]) : null,
            $this->has_invoice ? __('site.asset_doc.invoice') : null,
            $this->has_spare_key ? __('site.asset_doc.spare_key') : null,
        ]));
    }

    /** @return list<string> */
    public function historyList(): array
    {
        return array_values(array_filter([
            $this->owner_number ? __('site.asset_history.owner', ['number' => $this->owner_number]) : null,
            $this->official_service ? __('site.asset_history.service') : null,
            $this->has_service_book ? __('site.asset_history.book') : null,
        ]));
    }

    /** @return list<VehicleFeature> */
    public function featureList(): array
    {
        return array_values(array_filter(array_map(VehicleFeature::tryFrom(...), $this->features ?? [])));
    }

    /**
     * Spesifikasi bebas aset lainnya, mis. ["Bahan" => "Stainless"].
     *
     * @return array<string, string>
     */
    public function specList(): array
    {
        return array_filter($this->specs ?? [], fn ($value, $label) => trim((string) $label) !== '' && trim((string) $value) !== '', ARRAY_FILTER_USE_BOTH);
    }

    public function descriptionHtml(): string
    {
        return Html::sanitize($this->description);
    }

    /** JSON-LD: Car / Motorcycle / Product + Offer (IDR). */
    public function schema(): array
    {
        $vehicle = $this->category->isVehicle();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => match ($this->category) {
                AssetCategory::Car => 'Car',
                AssetCategory::Motorcycle => 'Motorcycle',
                AssetCategory::Other => 'Product',
            },
            'name' => $this->displayTitle(),
            'description' => $this->displayDescriptionText(300),
            'url' => $this->url(),
            'sku' => $this->code,
            'image' => $this->getMedia('gallery')->map(fn (Media $m) => $m->getUrl('large'))->all() ?: null,
            'brand' => $this->brand ? ['@type' => 'Brand', 'name' => $this->brand] : null,
            'model' => $vehicle ? $this->model : null,
            'vehicleModelDate' => $vehicle && $this->year ? (string) $this->year : null,
            'mileageFromOdometer' => $vehicle && $this->mileage_km !== null ? ['@type' => 'QuantitativeValue', 'value' => $this->mileage_km, 'unitCode' => 'KMT'] : null,
            'fuelType' => $this->fuel?->schemaName(),
            'vehicleTransmission' => $this->transmission?->getLabel(),
            'color' => $this->color,
            'itemCondition' => $this->condition === AssetCondition::New ? 'https://schema.org/NewCondition' : 'https://schema.org/UsedCondition',
            'offers' => [
                '@type' => 'Offer',
                'price' => $this->price,
                'priceCurrency' => 'IDR',
                'availability' => $this->isClosed() ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
            ],
        ]);
    }

    /** "45.000 km" */
    public static function km(int $value): string
    {
        return Money::decimal($value, 0).' km';
    }
}
