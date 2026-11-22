<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Certificate: string implements HasLabel
{
    case Shm = 'shm';
    case Hgb = 'hgb';
    case HakPakai = 'hak_pakai';
    case Strata = 'strata';
    case Girik = 'girik';
    case Leasehold = 'leasehold';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Shm => 'SHM',
            self::Hgb => 'HGB',
            self::HakPakai => 'Hak Pakai',
            self::Strata => 'Strata Title (SHMSRS)',
            self::Girik => 'Girik/Petok D',
            self::Leasehold => 'Leasehold (Hak Sewa)',
            self::Other => 'Lainnya',
        };
    }
}
