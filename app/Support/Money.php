<?php

namespace App\Support;

class Money
{
    /** "Rp 1,6 M", "Rp 350 jt", atau format penuh untuk di bawah 1 juta. */
    public static function short(int $amount): string
    {
        $billions = round($amount / 1_000_000_000, 2);
        $millions = round($amount / 1_000_000, 2);

        // Pembulatan bisa membuat 999,999 jt menjadi 1.000 jt → naikkan ke M.
        if ($billions >= 1 || $millions >= 1000) {
            return 'Rp '.self::decimal($billions).' M';
        }

        if ($millions >= 1) {
            return 'Rp '.self::decimal($millions).' jt';
        }

        return self::full($amount);
    }

    /** "Rp 1.600.000.000" */
    public static function full(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    /** Angka gaya Indonesia, maks. 2 desimal, tanpa ",0" di belakang: 1,6 · 1.250 · 2,25 */
    public static function decimal(float $number, int $decimals = 2): string
    {
        $formatted = number_format($number, $decimals, ',', '.');

        return $decimals > 0 ? rtrim(rtrim($formatted, '0'), ',') : $formatted;
    }
}
