<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum BaliRegency: string implements HasLabel
{
    use HasPublicSlug;

    case Badung = 'badung';
    case Bangli = 'bangli';
    case Buleleng = 'buleleng';
    case Gianyar = 'gianyar';
    case Jembrana = 'jembrana';
    case Karangasem = 'karangasem';
    case Klungkung = 'klungkung';
    case Tabanan = 'tabanan';
    case Denpasar = 'denpasar';

    public function getLabel(): string
    {
        return match ($this) {
            self::Denpasar => 'Kota Denpasar',
            default => ucfirst($this->value),
        };
    }

    /** Value sudah berupa slug yang bersih untuk URL (?kabupaten=badung). */
    public function slug(): string
    {
        return $this->value;
    }
}
