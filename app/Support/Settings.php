<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Akses pengaturan situs (tabel settings) dengan cache permanen.
 * Cache dihapus setiap kali pengaturan disimpan lewat Settings::set().
 */
class Settings
{
    private const CACHE_KEY = 'settings';

    /** Nilai default (§4.5). Juga dipakai SettingSeeder. */
    public const DEFAULTS = [
        'site_name' => 'PasarAset',
        'tagline' => 'Aset pilihan di Bali',
        'logo' => null,
        'logo_dark' => null,
        'favicon' => null,
        'whatsapp_contacts' => null, // JSON: [{label, number}], 1 sampai 2 kontak
        'whatsapp_template' => 'Halo PasarAset, saya tertarik dengan {title} ({code}). {url}',
        'phone' => null,
        'email' => null,
        'address' => null,
        'instagram_url' => null,
        'facebook_url' => null,
        'tiktok_url' => null,
        'hero_title' => 'Aset pilihan di Bali. Langsung dari pemiliknya.',
        'hero_subtitle' => 'Properti, mobil, motor, dan aset lainnya dengan foto asli dan spesifikasi lengkap. Tanya harga lewat WhatsApp.',
        'hero_image' => null,
        'about_content' => "PasarAset adalah katalog aset milik kami di Bali: tanah, rumah, villa, properti komersial, mobil, motor, dan aset lainnya.\n\nSetiap listing memuat foto asli, spesifikasi, dan kode listing. Hubungi kami lewat WhatsApp untuk menanyakan harga atau menjadwalkan survei.",
        'default_meta_description' => 'Katalog properti, mobil, motor, dan aset lainnya di Bali, langsung dari pemiliknya. Foto asli, spesifikasi lengkap, tanya harga via WhatsApp.',
        // Versi English (opsional). Kosong = situs menampilkan versi Indonesia.
        'tagline_en' => 'Selected assets in Bali',
        'hero_title_en' => 'Selected assets in Bali. Direct from the owner.',
        'hero_subtitle_en' => 'Properties, cars, motorcycles, and other assets with real photos and full specifications. Ask for the price on WhatsApp.',
        'about_content_en' => "PasarAset is a catalog of our own assets in Bali: land, houses, villas, commercial property, cars, motorcycles, and other assets.\n\nEvery listing has real photos, specifications, and a listing code. Contact us on WhatsApp to ask about the price or arrange a viewing.",
        'default_meta_description_en' => 'A catalog of property, cars, motorcycles, and other assets in Bali, direct from the owner. Real photos, full specifications, ask for the price on WhatsApp.',
    ];

    /** Kunci teks yang punya versi English (`{key}_en`). */
    public const TRANSLATABLE = ['tagline', 'hero_title', 'hero_subtitle', 'about_content', 'default_meta_description'];

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default ?? self::DEFAULTS[$key] ?? null;
    }

    /** Teks sesuai bahasa aktif: versi English bila locale "en" dan terisi, selain itu Indonesia (Catatan #23). */
    public static function text(string $key): mixed
    {
        if (app()->getLocale() === 'en' && filled($english = self::all()[$key.'_en'] ?? null)) {
            return $english;
        }

        return self::get($key);
    }

    /** @return array<string, string|null> */
    public static function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => Setting::pluck('value', 'key')->all());
    }

    /** @param  array<string, mixed>  $values */
    public static function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value]);
        }

        self::flush();
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** URL publik untuk setting berupa file (logo, favicon, hero), null jika kosong. */
    public static function url(string $key): ?string
    {
        $path = self::get($key);

        return $path ? Storage::disk('public')->url($path) : null;
    }
}
