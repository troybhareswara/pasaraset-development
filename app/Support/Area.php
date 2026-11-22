<?php

namespace App\Support;

class Area
{
    /** 1 are = 100 m² (konvensi Bali). */
    public const M2_PER_ARE = 100;

    /** "500 m² (5 are)" */
    public static function format(float $squareMeters): string
    {
        return self::squareMeters($squareMeters).' ('.Money::decimal($squareMeters / self::M2_PER_ARE).' are)';
    }

    /** "500 m²" */
    public static function squareMeters(float $squareMeters): string
    {
        return Money::decimal($squareMeters).' m²';
    }
}
