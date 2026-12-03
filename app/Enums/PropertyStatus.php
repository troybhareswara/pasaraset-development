<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PropertyStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Available = 'available';
    case Reserved = 'reserved';
    case Sold = 'sold';
    case Rented = 'rented';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Available => 'Tersedia',
            self::Reserved => 'Booking',
            self::Sold => 'Terjual',
            self::Rented => 'Tersewa',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Available => 'success',
            self::Reserved => 'warning',
            self::Sold, self::Rented => 'stone',
        };
    }

    /** Status untuk aset yang hanya dijual (tanpa Tersewa). @return list<self> */
    public static function saleOptions(): array
    {
        return [self::Draft, self::Available, self::Reserved, self::Sold];
    }

    /** Terjual/Tersewa: tetap tampil publik tapi di urutan paling akhir. */
    public function isClosed(): bool
    {
        return in_array($this, [self::Sold, self::Rented], true);
    }
}
