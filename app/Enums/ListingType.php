<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ListingType: string implements HasColor, HasLabel
{
    use HasPublicSlug;

    case Sale = 'sale';
    case Rent = 'rent';

    public function getLabel(): string
    {
        return match ($this) {
            self::Sale => 'Dijual',
            self::Rent => 'Disewakan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Sale => 'primary',
            self::Rent => 'info',
        };
    }

    public function slug(): string
    {
        return match ($this) {
            self::Sale => 'jual',
            self::Rent => 'sewa',
        };
    }

    /** @return list<PriceUnit> Satuan harga yang sah untuk tipe listing ini (§4.3). */
    public function priceUnits(): array
    {
        return match ($this) {
            self::Sale => [PriceUnit::Total, PriceUnit::PerAre],
            self::Rent => [PriceUnit::PerMonth, PriceUnit::PerYear, PriceUnit::PerArePerYear],
        };
    }
}
