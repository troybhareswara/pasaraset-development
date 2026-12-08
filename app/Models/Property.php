<?php

namespace App\Models;

use App\Contracts\Listing;
use App\Enums\BaliRegency;
use App\Enums\Certificate;
use App\Enums\Facility;
use App\Enums\Furnishing;
use App\Enums\ListingType;
use App\Enums\PriceUnit;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\Zoning;
use App\Models\Concerns\HasEnglishVersion;
use App\Models\Concerns\HasListingGallery;
use App\Support\Area;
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

class Property extends Model implements HasMedia, Listing
{
    use HasEnglishVersion, HasFactory, HasListingGallery, SoftDeletes;

    /** Preset rentang harga untuk filter (katalog & pencarian beranda). */
    public const PRICE_STEPS = [10_000_000, 50_000_000, 100_000_000, 500_000_000, 1_000_000_000, 2_000_000_000, 5_000_000_000, 10_000_000_000, 20_000_000_000];

    /** Harga yang bisa dibandingkan untuk filter/urutan (lihat Catatan Implementasi #1). */
    public const EFFECTIVE_PRICE_SQL = "CASE WHEN listing_type = 'sale' AND price_unit = 'per_are' AND land_area IS NOT NULL THEN price * land_area / 100 ELSE price END";

    protected $guarded = ['id', 'code', 'views_count', 'whatsapp_clicks'];

    protected function casts(): array
    {
        return [
            'listing_type' => ListingType::class,
            'property_type' => PropertyType::class,
            'status' => PropertyStatus::class,
            'price_unit' => PriceUnit::class,
            'certificate' => Certificate::class,
            'zoning' => Zoning::class,
            'furnishing' => Furnishing::class,
            'regency' => BaliRegency::class,
            'facilities' => 'array',
            'is_featured' => 'boolean',
            'is_negotiable' => 'boolean',
            'show_exact_location' => 'boolean',
            'price' => 'integer',
            'land_area' => 'float',
            'building_area' => 'float',
            'frontage' => 'float',
            'road_access' => 'float',
            'latitude' => 'float',
            'longitude' => 'float',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Property $property) {
            $property->code ??= self::nextCode();
        });

        static::saving(function (Property $property) {
            // Slug hanya dibuat otomatis saat kosong, jadi link yang sudah dibagikan tidak berubah saat judul diedit.
            $property->slug = self::uniqueSlug($property->slug ?: $property->title, $property->id);

            if ($property->status !== PropertyStatus::Draft && $property->published_at === null) {
                $property->published_at = now();
            }
        });
    }

    public static function nextCode(): string
    {
        $last = static::withTrashed()->where('code', 'like', 'PA-%')->max('code');
        $number = $last ? (int) substr($last, 3) + 1 : 1;

        return 'PA-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($source), 170, '') ?: 'properti';
        $slug = $base;

        for ($i = 2; static::withTrashed()->where('slug', $slug)->whereKeyNot($ignoreId)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    // ---- Scopes -----------------------------------------------------------

    /** Tampil publik: bukan draf. Terjual/Tersewa diurutkan paling akhir. */
    #[Scope]
    protected function public(Builder $query): void
    {
        $query->where('status', '!=', PropertyStatus::Draft)
            ->orderByRaw("CASE WHEN status IN ('sold', 'rented') THEN 1 ELSE 0 END");
    }

    /**
     * Filter katalog dari query string (§5): tipe, jenis, kabupaten, harga_min, harga_max, q, urut.
     *
     * @param  array<string, mixed>  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        if ($type = ListingType::fromSlug($filters['tipe'] ?? null)) {
            $query->where('listing_type', $type);
        }

        if ($kind = PropertyType::fromSlug($filters['jenis'] ?? null)) {
            $query->where('property_type', $kind);
        }

        if ($regency = BaliRegency::fromSlug($filters['kabupaten'] ?? null)) {
            $query->where('regency', $regency);
        }

        if (is_numeric($filters['harga_min'] ?? null)) {
            $query->whereRaw(self::EFFECTIVE_PRICE_SQL.' >= ?', [(int) $filters['harga_min']]);
        }

        if (is_numeric($filters['harga_max'] ?? null)) {
            $query->whereRaw(self::EFFECTIVE_PRICE_SQL.' <= ?', [(int) $filters['harga_max']]);
        }

        if (is_string($filters['q'] ?? null) && trim($filters['q']) !== '') {
            $term = '%'.trim($filters['q']).'%';
            $query->where(fn (Builder $q) => $q->where('title', 'like', $term)->orWhere('area', 'like', $term));
        }

        match ($filters['urut'] ?? null) {
            'termurah' => $query->orderByRaw(self::EFFECTIVE_PRICE_SQL.' asc'),
            'termahal' => $query->orderByRaw(self::EFFECTIVE_PRICE_SQL.' desc'),
            default => $query->latest('published_at'),
        };
    }

    // ---- Tampilan ---------------------------------------------------------

    public function url(): string
    {
        return localized_route('properties.show', $this);
    }

    public function whatsappUrl(int $contact = 0): string
    {
        return route('properties.whatsapp', [$this] + $this->whatsappQuery($contact));
    }

    /** ["Dijual", "Villa"] */
    public function badges(): array
    {
        return [$this->listing_type->getLabel(), $this->property_type->getLabel()];
    }

    /** "Rp 1,6 M", "Rp 45 jt/are", "Rp 350 jt/tahun" */
    public function formattedPrice(): string
    {
        return Money::short($this->price).$this->price_unit->suffix();
    }

    /** "Rp 1.600.000.000/are" untuk panel harga di detail. */
    public function fullPrice(): string
    {
        return Money::full($this->price).$this->price_unit->suffix();
    }

    /** Harga per are untuk tanah dijual dengan harga total (§8), null jika tidak berlaku. */
    public function pricePerAre(): ?int
    {
        if ($this->property_type !== PropertyType::Land || $this->listing_type !== ListingType::Sale || $this->price_unit !== PriceUnit::Total || ! $this->land_area) {
            return null;
        }

        return (int) round($this->price / ($this->land_area / Area::M2_PER_ARE));
    }

    /** "Canggu, Badung" */
    public function location(): string
    {
        return $this->area.', '.$this->regency->getLabel();
    }

    /** Deskripsi rich text yang sudah disanitasi, aman untuk {!! !!}. */
    public function descriptionHtml(): string
    {
        return Html::sanitize($this->description);
    }

    /**
     * Spesifikasi ringkas untuk card: LT, LB, KT, KM (hanya yang relevan & terisi).
     *
     * @return list<array{label: string, short: string, value: string, icon: string}>
     */
    public function cardSpecs(): array
    {
        return array_values(array_filter($this->detailSpecs(), fn ($spec) => $spec['short'] !== ''));
    }

    /**
     * Spesifikasi lengkap untuk halaman detail (§6.5), hanya field yang relevan untuk jenisnya & terisi.
     *
     * @return list<array{label: string, short: string, value: string, icon: string}>
     */
    public function detailSpecs(): array
    {
        $type = $this->property_type;
        $rows = [
            ['land_area', __('site.spec.land_area'), __('site.spec.land_area_short'), 'o-map', fn ($v) => Area::format($v)],
            ['building_area', __('site.spec.building_area'), __('site.spec.building_area_short'), 'o-home', fn ($v) => Area::squareMeters($v)],
            ['bedrooms', __('site.spec.bedrooms'), __('site.spec.bedrooms_short'), 'o-moon', fn ($v) => trans_choice('site.spec.rooms', $v)],
            ['bathrooms', __('site.spec.bathrooms'), __('site.spec.bathrooms_short'), 'o-beaker', fn ($v) => trans_choice('site.spec.rooms', $v)],
            ['floors', $type === PropertyType::Apartment ? __('site.spec.unit_floor') : __('site.spec.floors'), '', 'o-building-office', fn ($v) => $type === PropertyType::Apartment ? __('site.spec.floor_number', ['number' => $v]) : trans_choice('site.spec.floor_count', $v)],
            ['frontage', __('site.spec.frontage'), '', 'o-arrows-right-left', fn ($v) => Money::decimal($v).' m'],
            ['road_access', __('site.spec.road_access'), '', 'o-truck', fn ($v) => __('site.spec.road_width', ['width' => Money::decimal($v)])],
            ['furnishing', __('site.spec.furnishing'), '', 'o-swatch', fn ($v) => $v->getLabel()],
        ];

        $specs = [];
        foreach ($rows as [$field, $label, $short, $icon, $format]) {
            $value = $this->{$field};
            if ($value === null || $value === '' || ! $type->hasField($field)) {
                continue;
            }

            $display = $format($value);
            $specs[] = [
                'label' => $label,
                'short' => $short,
                // Card memakai versi pendek: "500 m²", "3".
                'card' => match ($field) {
                    'land_area', 'building_area' => Area::squareMeters($value),
                    default => $short !== '' ? (string) $value : $display,
                },
                'value' => $display,
                'icon' => $icon,
            ];
        }

        return $specs;
    }

    /** Masa leasehold hanya berlaku jika sertifikatnya leasehold. */
    public function leaseLabel(): ?string
    {
        return $this->certificate === Certificate::Leasehold && $this->lease_years
            ? trans_choice('site.spec.lease_years', $this->lease_years)
            : null;
    }

    /** URL embed Google Maps tanpa API key (§6.5). */
    public function mapEmbedUrl(): string
    {
        return 'https://www.google.com/maps?'.http_build_query(['q' => $this->mapQuery(), 'z' => $this->hasExactLocation() ? 15 : 13, 'output' => 'embed']);
    }

    public function mapLinkUrl(): string
    {
        return 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => $this->mapQuery()]);
    }

    public function hasExactLocation(): bool
    {
        return $this->show_exact_location && $this->latitude !== null && $this->longitude !== null;
    }

    private function mapQuery(): string
    {
        return $this->hasExactLocation()
            ? "{$this->latitude},{$this->longitude}"
            : "{$this->area}, {$this->regency->getLabel()}, Bali";
    }

    /** @return list<Facility> */
    public function facilityList(): array
    {
        return array_values(array_filter(array_map(Facility::tryFrom(...), $this->facilities ?? [])));
    }

    /** JSON-LD schema.org RealEstateListing + Offer (IDR) untuk halaman detail (§10). */
    public function schema(): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'RealEstateListing',
            'name' => $this->displayTitle(),
            'description' => $this->displayDescriptionText(300),
            'url' => localized_route('properties.show', $this),
            'identifier' => $this->code,
            'datePosted' => $this->published_at?->toIso8601String(),
            'image' => $this->getMedia('gallery')->map(fn (Media $m) => $m->getUrl('large'))->all() ?: null,
            'contentLocation' => [
                '@type' => 'Place',
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => $this->area,
                    'addressRegion' => $this->regency->getLabel().', Bali',
                    'addressCountry' => 'ID',
                ],
            ],
            'offers' => [
                '@type' => 'Offer',
                'price' => $this->price,
                'priceCurrency' => 'IDR',
                'businessFunction' => $this->listing_type === ListingType::Sale
                    ? 'https://purl.org/goodrelations/v1#Sell'
                    : 'https://purl.org/goodrelations/v1#LeaseOut',
                'availability' => $this->isClosed() ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
            ],
        ]);
    }

    public function isClosed(): bool
    {
        return $this->status->isClosed();
    }
}
