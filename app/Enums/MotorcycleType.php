<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MotorcycleType: string implements HasLabel
{
    use HasPublicSlug;

    case Scooter = 'scooter';
    case Underbone = 'underbone';
    case Sport = 'sport';
    case Naked = 'naked';
    case Trail = 'trail';
    case Touring = 'touring';
    case Classic = 'classic';
    case BigBike = 'big_bike';
    case Electric = 'electric';

    public function getLabel(): string
    {
        return match ($this) {
            self::Scooter => 'Matic / Skuter',
            self::Underbone => 'Bebek',
            self::Sport => 'Sport',
            self::Naked => 'Naked',
            self::Trail => 'Trail / Adventure',
            self::Touring => 'Touring',
            self::Classic => 'Klasik / Retro',
            self::BigBike => 'Big Bike',
            self::Electric => 'Listrik',
        };
    }

    public function slug(): string
    {
        return match ($this) {
            self::Scooter => 'matic',
            self::BigBike => 'big-bike',
            default => $this->value,
        };
    }
}
