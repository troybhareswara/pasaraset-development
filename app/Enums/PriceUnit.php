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
        return match ($this) {
            self::Total => 'Harga total',
            self::PerAre => 'Per are',
            self::PerMonth => 'Per bulan',
            self::PerYear => 'Per tahun',
            self::PerArePerYear => 'Per are per tahun',
        };
    }

    /** Akhiran di belakang harga, mis. "Rp 45 jt/are". */
    public function suffix(): string
    {
        return match ($this) {
            self::Total => '',
            self::PerAre => '/are',
            self::PerMonth => '/bulan',
            self::PerYear => '/tahun',
            self::PerArePerYear => '/are/tahun',
        };
    }
}
