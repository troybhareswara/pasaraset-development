<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CarBodyType: string implements HasLabel
{
    use HasPublicSlug;

    case Mpv = 'mpv';
    case Suv = 'suv';
    case Sedan = 'sedan';
    case Hatchback = 'hatchback';
    case PickUp = 'pickup';
    case DoubleCabin = 'double_cabin';
    case Minibus = 'minibus';
    case Van = 'van';
    case Coupe = 'coupe';
    case Convertible = 'convertible';

    public function getLabel(): string
    {
        return match ($this) {
            self::Mpv => 'MPV',
            self::Suv => 'SUV',
            self::Sedan => 'Sedan',
            self::Hatchback => 'Hatchback',
            self::PickUp => 'Pick-up',
            self::DoubleCabin => 'Double Cabin',
            self::Minibus => 'Minibus',
            self::Van => 'Van',
            self::Coupe => 'Coupe',
            self::Convertible => 'Convertible',
        };
    }

    public function slug(): string
    {
        return str_replace('_', '-', $this->value);
    }
}
