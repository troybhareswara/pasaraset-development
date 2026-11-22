<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Zoning: string implements HasLabel
{
    case Residential = 'residential';
    case Tourism = 'tourism';
    case Commercial = 'commercial';
    case Agricultural = 'agricultural';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Residential => 'Perumahan',
            self::Tourism => 'Pariwisata/Akomodasi',
            self::Commercial => 'Komersial',
            self::Agricultural => 'Pertanian/Jalur Hijau',
            self::Other => 'Lainnya',
        };
    }
}
