<?php

namespace App\Models;

use App\Enums\BaliRegency;
use App\Enums\Certificate;
use App\Enums\Facility;
use App\Enums\Furnishing;
use App\Enums\ListingType;
use App\Enums\PriceUnit;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\Zoning;
use App\Support\Area;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Property extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, SoftDeletes;

    public const MAX_PHOTOS = 7;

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

    // ---- Media ------------------------------------------------------------

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->fit(Fit::Crop, 640, 480)->format('webp')->nonQueued();
        $this->addMediaConversion('large')->fit(Fit::Max, 1600, 1600)->format('webp')->nonQueued();
        $this->addMediaConversion('og')->fit(Fit::Crop, 1200, 630)->format('webp')->nonQueued();
    }

    /** Foto pertama (urutan order_column) = cover. */
    public function cover(): ?Media
    {
        return $this->getFirstMedia('gallery');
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
        if ($this->listing_type !== ListingType::Sale || $this->price_unit !== PriceUnit::Total || ! $this->land_area) {
            return null;
        }

        return (int) round($this->price / ($this->land_area / Area::M2_PER_ARE));
    }

    /** "Canggu, Badung" */
    public function location(): string
    {
        return $this->area.', '.$this->regency->getLabel();
    }

    /** @return list<Facility> */
    public function facilityList(): array
    {
        return array_values(array_filter(array_map(Facility::tryFrom(...), $this->facilities ?? [])));
    }

    public function isClosed(): bool
    {
        return $this->status->isClosed();
    }
}
