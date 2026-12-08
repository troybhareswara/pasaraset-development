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
        return __('enums.motorcycle_type.'.$this->value);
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
