<?php

namespace App\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/** Kategori aset non-properti — semuanya hanya dijual (lihat Catatan Implementasi #21). */
enum AssetCategory: string implements HasIcon, HasLabel
{
    use HasPublicSlug;

    case Car = 'car';
    case Motorcycle = 'motorcycle';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Car => 'Mobil',
            self::Motorcycle => 'Motor',
            self::Other => 'Aset Lainnya',
        };
    }

    /** Nama ikon blade-icons (set "pa" = resources/svg). */
    public function getIcon(): string
    {
        return match ($this) {
            self::Car => 'pa-car',
            self::Motorcycle => 'pa-motorbike',
            self::Other => 'heroicon-o-cube',
        };
    }

    /** Segmen URL publik: /mobil, /motor, /aset-lainnya. */
    public function slug(): string
    {
        return match ($this) {
            self::Car => 'mobil',
            self::Motorcycle => 'motor',
            self::Other => 'aset-lainnya',
        };
    }

    /** Awalan kode listing: MB-0001, MT-0001, AL-0001 (properti tetap PA-0001). */
    public function codePrefix(): string
    {
        return match ($this) {
            self::Car => 'MB',
            self::Motorcycle => 'MT',
            self::Other => 'AL',
        };
    }

    public function isVehicle(): bool
    {
        return $this !== self::Other;
    }

    /**
     * Aturan field per kategori: 'required', 'optional', atau tidak ada = disembunyikan.
     * Dipakai form admin (tampil/wajib), filter katalog, dan halaman detail.
     */
    private const FIELD_RULES = [
        'brand' => ['car' => 'required', 'motorcycle' => 'required', 'other' => 'optional'],
        'model' => ['car' => 'required', 'motorcycle' => 'required'],
        'variant' => ['car' => 'optional', 'motorcycle' => 'optional'],
        'year' => ['car' => 'required', 'motorcycle' => 'required', 'other' => 'optional'],
        'color' => ['car' => 'optional', 'motorcycle' => 'optional'],
        'condition' => ['car' => 'required', 'motorcycle' => 'required', 'other' => 'required'],
        'car_body' => ['car' => 'required'],
        'motorcycle_type' => ['motorcycle' => 'required'],
        'transmission' => ['car' => 'required', 'motorcycle' => 'required'],
        'fuel' => ['car' => 'required', 'motorcycle' => 'required'],
        'engine_cc' => ['car' => 'optional', 'motorcycle' => 'optional'],
        'mileage_km' => ['car' => 'optional', 'motorcycle' => 'optional'],
        'seats' => ['car' => 'optional'],
        'documents' => ['car' => 'optional', 'motorcycle' => 'optional'],
        'history' => ['car' => 'optional', 'motorcycle' => 'optional'],
        'features' => ['car' => 'optional', 'motorcycle' => 'optional'],
        'subcategory' => ['other' => 'required'],
        'specs' => ['other' => 'optional'],
        'completeness' => ['other' => 'optional'],
    ];

    public function hasField(string $field): bool
    {
        return isset(self::FIELD_RULES[$field][$this->value]);
    }

    public function requiresField(string $field): bool
    {
        return (self::FIELD_RULES[$field][$this->value] ?? null) === 'required';
    }

    /** Preset harga filter katalog (kendaraan lebih murah dari properti). */
    public function priceSteps(): array
    {
        return match ($this) {
            self::Car => [50_000_000, 100_000_000, 150_000_000, 200_000_000, 300_000_000, 500_000_000, 750_000_000, 1_000_000_000, 2_000_000_000, 5_000_000_000],
            self::Motorcycle => [5_000_000, 10_000_000, 15_000_000, 20_000_000, 30_000_000, 50_000_000, 100_000_000, 200_000_000, 500_000_000],
            self::Other => [1_000_000, 5_000_000, 10_000_000, 50_000_000, 100_000_000, 500_000_000, 1_000_000_000],
        };
    }

    /** Saran merek (admin bisa mengetik bebas). */
    public function brandSuggestions(): array
    {
        return match ($this) {
            self::Car => ['Toyota', 'Honda', 'Daihatsu', 'Mitsubishi', 'Suzuki', 'Nissan', 'Mazda', 'Hyundai', 'Kia', 'Wuling', 'Chery', 'BYD', 'Isuzu', 'Ford', 'Chevrolet', 'Volkswagen', 'BMW', 'Mercedes-Benz', 'Audi', 'Lexus', 'Porsche', 'Land Rover', 'Mini', 'Jeep', 'Subaru', 'Volvo', 'Tesla'],
            self::Motorcycle => ['Honda', 'Yamaha', 'Suzuki', 'Kawasaki', 'Vespa', 'Piaggio', 'Royal Enfield', 'Harley-Davidson', 'BMW Motorrad', 'KTM', 'Ducati', 'Triumph', 'Benelli', 'Kymco', 'TVS', 'Gesits', 'Alva', 'Viar'],
            self::Other => [],
        };
    }
}
