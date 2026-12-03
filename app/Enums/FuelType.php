<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FuelType: string implements HasLabel
{
    use HasPublicSlug;

    case Gasoline = 'gasoline';
    case Diesel = 'diesel';
    case Hybrid = 'hybrid';
    case Electric = 'electric';

    public function getLabel(): string
    {
        return match ($this) {
            self::Gasoline => 'Bensin',
            self::Diesel => 'Diesel',
            self::Hybrid => 'Hybrid',
            self::Electric => 'Listrik',
        };
    }

    public function slug(): string
    {
        return match ($this) {
            self::Gasoline => 'bensin',
            self::Diesel => 'diesel',
            self::Hybrid => 'hybrid',
            self::Electric => 'listrik',
        };
    }

    /** Nilai schema.org fuelType. */
    public function schemaName(): string
    {
        return match ($this) {
            self::Gasoline => 'Gasoline',
            self::Diesel => 'Diesel',
            self::Hybrid => 'Hybrid',
            self::Electric => 'Electric',
        };
    }
}
