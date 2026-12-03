<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Transmission: string implements HasLabel
{
    use HasPublicSlug;

    // Mobil
    case Manual = 'manual';
    case Automatic = 'automatic';
    case Cvt = 'cvt';
    // Motor
    case Matic = 'matic';
    case SemiAuto = 'semi_auto';
    case Clutch = 'clutch';

    public function getLabel(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Automatic => 'Otomatis (AT)',
            self::Cvt => 'CVT',
            self::Matic => 'Matic',
            self::SemiAuto => 'Semi-otomatis (bebek)',
            self::Clutch => 'Manual (kopling)',
        };
    }

    /** Label ringkas untuk kartu & panel harga. */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Automatic => 'AT',
            self::SemiAuto => 'Semi-auto',
            self::Clutch => 'Kopling',
            default => $this->getLabel(),
        };
    }

    public function slug(): string
    {
        return str_replace('_', '-', $this->value);
    }

    /** @return list<self> */
    public static function forCategory(AssetCategory $category): array
    {
        return match ($category) {
            AssetCategory::Car => [self::Manual, self::Automatic, self::Cvt],
            AssetCategory::Motorcycle => [self::Matic, self::SemiAuto, self::Clutch],
            AssetCategory::Other => [],
        };
    }
}
