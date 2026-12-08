<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PriceUnit: string implements HasLabel
{
    case Total = 'total';
    case PerAre = 'per_are';
    case PerMonth = 'per_month';
    case PerYear = 'per_year';
    case PerArePerYear = 'per_are_per_year';

    /** Label untuk pilihan di form admin. */
    public function getLabel(): string
    {
        return __('enums.price_unit.'.$this->value);
    }

    /** Akhiran di belakang harga, mis. "Rp 45 jt/are". */
    public function suffix(): string
    {
        return __('enums.price_unit_suffix.'.$this->value);
    }
}
