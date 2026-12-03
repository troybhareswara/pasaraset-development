<?php

namespace App\Support;

use App\Contracts\Listing;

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

    /** Link wa.me berisi template pesan yang sudah diisi data listing (properti atau aset). */
    public static function link(Listing $listing): string
    {
        $message = strtr(Settings::get('whatsapp_template'), [
            '{title}' => $listing->title,
            '{code}' => $listing->code,
            '{url}' => $listing->url(),
            '{price}' => $listing->formattedPrice(),
        ]);

        return self::chat($message);
    }

    /** Link wa.me umum (tombol "Hubungi kami", CTA). */
    public static function chat(?string $message = null): string
    {
        $url = 'https://wa.me/'.self::normalize(Settings::get('whatsapp_number'));

        return $message ? $url.'?text='.rawurlencode($message) : $url;
    }
}
