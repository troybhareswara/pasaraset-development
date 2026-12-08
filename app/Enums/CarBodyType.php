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
        return __('enums.car_body_type.'.$this->value);
    }

    public function slug(): string
    {
        return str_replace('_', '-', $this->value);
    }
}
