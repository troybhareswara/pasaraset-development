<?php

namespace App\Support;

use App\Models\Property;

class WhatsApp
{
    /** 08xx / +628xx / 628xx / 8xx → 628xx. Hasil kosong jika tidak ada digit. */
    public static function normalize(?string $number): string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);

        return match (true) {
            $digits === '' => '',
            str_starts_with($digits, '62') => $digits,
            str_starts_with($digits, '0') => '62'.substr($digits, 1),
            str_starts_with($digits, '8') => '62'.$digits,
            default => $digits,
        };
    }

    /** Link wa.me berisi template pesan yang sudah diisi data properti. */
    public static function link(Property $property): string
    {
        $message = strtr(Settings::get('whatsapp_template'), [
            '{title}' => $property->title,
            '{code}' => $property->code,
            '{url}' => route('properties.show', $property),
            '{price}' => $property->formattedPrice(),
        ]);

        return self::chat($message);
    }

    /** Link wa.me umum (tombol "Hubungi Kami", CTA). */
    public static function chat(?string $message = null): string
    {
        $url = 'https://wa.me/'.self::normalize(Settings::get('whatsapp_number'));

        return $message ? $url.'?text='.rawurlencode($message) : $url;
    }
}
