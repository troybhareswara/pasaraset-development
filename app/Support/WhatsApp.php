<?php

namespace App\Support;

use App\Contracts\Listing;

class WhatsApp
{
    /** Minimal 1, maksimal 2 kontak (Catatan Implementasi #25). */
    public const MAX_CONTACTS = 2;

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

    /**
     * Kontak WhatsApp dari Pengaturan Situs (`whatsapp_contacts`, JSON), nomor sudah dinormalkan.
     *
     * @return list<array{label: string, number: string}>
     */
    public static function contacts(): array
    {
        $rows = json_decode((string) Settings::get('whatsapp_contacts'), true);

        return collect(is_array($rows) ? $rows : [])
            ->map(fn ($row) => ['label' => trim((string) ($row['label'] ?? '')), 'number' => self::normalize($row['number'] ?? null)])
            ->filter(fn ($contact) => $contact['number'] !== '')
            ->take(self::MAX_CONTACTS)
            ->values()
            ->all();
    }

    /** Kontak ke-$index; indeks tidak valid memakai kontak pertama; kosong bila belum ada kontak. */
    public static function contact(int $index = 0): array
    {
        $contacts = self::contacts();

        return $contacts[$index] ?? $contacts[0] ?? ['label' => '', 'number' => ''];
    }

    /** "+62 812 ••••• 890": cukup untuk dikenali, tidak mudah dipanen. */
    public static function mask(string $number): string
    {
        if (strlen($number) < 9) {
            return '+'.$number;
        }

        return '+'.substr($number, 0, 2).' '.substr($number, 2, 3).' '.str_repeat('•', strlen($number) - 8).' '.substr($number, -3);
    }

    /** Link wa.me berisi template pesan yang sudah diisi data listing (properti atau aset). */
    public static function link(Listing $listing, int $contact = 0): string
    {
        $message = strtr(Settings::get('whatsapp_template'), [
            '{title}' => $listing->title,
            '{code}' => $listing->code,
            '{url}' => $listing->url(),
            '{price}' => $listing->formattedPrice(),
        ]);

        // Pengunjung versi English: pesan tetap Indonesia, ditandai "(EN)" (Catatan Implementasi #24).
        if (request()->query('bahasa') === 'en') {
            $message .= ' (EN)';
        }

        return self::chat($message, $contact);
    }

    /** Link wa.me umum (tombol "Hubungi kami", CTA). */
    public static function chat(?string $message = null, int $contact = 0): string
    {
        $url = 'https://wa.me/'.self::contact($contact)['number'];

        return $message ? $url.'?text='.rawurlencode($message) : $url;
    }

    /**
     * Pilihan untuk x-whatsapp-button: satu entri per kontak (satu entri = tombol langsung, tanpa panel).
     *
     * @return list<array{label: string, masked: string, url: string}>
     */
    public static function chatLinks(?string $message = null): array
    {
        return self::links(fn (int $i) => self::chat($message, $i));
    }

    /** Sama seperti chatLinks, lewat route redirect listing agar klik terhitung. */
    public static function listingLinks(Listing $listing): array
    {
        return self::links(fn (int $i) => $listing->whatsappUrl($i));
    }

    private static function links(\Closure $url): array
    {
        $contacts = self::contacts() ?: [['label' => '', 'number' => '']];

        return array_map(fn (array $contact, int $i) => [
            'label' => $contact['label'],
            'masked' => self::mask($contact['number']),
            'url' => $url($i),
        ], $contacts, array_keys($contacts));
    }
}
