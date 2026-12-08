<?php

namespace App\Support;

class Area
{
    /** 1 are = 100 m² (konvensi Bali). */
    public const M2_PER_ARE = 100;

    /** "500 m² (5 are)" — sama untuk Indonesia dan English; yang berbeda hanya pemisah angka. */
    public static function format(float $squareMeters, ?string $locale = null): string
    {
        return self::squareMeters($squareMeters, $locale).' ('.Money::decimal($squareMeters / self::M2_PER_ARE, 2, $locale).' are)';
    }

    /** "500 m²" */
    public static function squareMeters(float $squareMeters, ?string $locale = null): string
    {
        return Money::decimal($squareMeters, 2, $locale).' m²';
    }
}
