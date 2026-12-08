<?php

namespace App\Support;

use Illuminate\Container\Container;
use Illuminate\Contracts\Foundation\Application;

/**
 * Format harga per bahasa. Indonesia: "Rp 1,6 M" (miliar), "Rp 350 jt", titik ribuan, koma desimal.
 * English: "Rp 1.6B", "Rp 350M" (juta), koma ribuan, titik desimal. Parameter $locale opsional (default: bahasa aktif).
 */
class Money
{
    /** "Rp 1,6 M" / "Rp 1.6B", "Rp 350 jt" / "Rp 350M", atau format penuh untuk di bawah 1 juta. */
    public static function short(int $amount, ?string $locale = null): string
    {
        $locale ??= self::locale();
        $billions = round($amount / 1_000_000_000, 2);
        $millions = round($amount / 1_000_000, 2);

        // Pembulatan bisa membuat 999,999 jt menjadi 1.000 jt → naikkan ke miliar.
        if ($billions >= 1 || $millions >= 1000) {
            return 'Rp '.self::decimal($billions, 2, $locale).($locale === 'en' ? 'B' : ' M');
        }

        if ($millions >= 1) {
            return 'Rp '.self::decimal($millions, 2, $locale).($locale === 'en' ? 'M' : ' jt');
        }

        return self::full($amount, $locale);
    }

    /** "Rp 1.600.000.000" / "Rp 1,600,000,000" */
    public static function full(int $amount, ?string $locale = null): string
    {
        [$decimal, $thousands] = self::separators($locale ?? self::locale());

        return 'Rp '.number_format($amount, 0, $decimal, $thousands);
    }

    /** Angka sesuai bahasa, maks. 2 desimal, tanpa nol di belakang: 1,6 · 1.250 · 2,25 (ID) atau 1.6 · 1,250 · 2.25 (EN). */
    public static function decimal(float $number, int $decimals = 2, ?string $locale = null): string
    {
        [$decimal, $thousands] = self::separators($locale ?? self::locale());
        $formatted = number_format($number, $decimals, $decimal, $thousands);

        return $decimals > 0 ? rtrim(rtrim($formatted, '0'), $decimal) : $formatted;
    }

    /** @return array{string, string} [pemisah desimal, pemisah ribuan] */
    public static function separators(string $locale): array
    {
        return $locale === 'en' ? ['.', ','] : [',', '.'];
    }

    /** Bahasa aktif aplikasi; 'id' bila aplikasi belum diboot (mis. unit test murni). */
    private static function locale(): string
    {
        $app = Container::getInstance();

        return $app instanceof Application ? $app->getLocale() : 'id';
    }
}
