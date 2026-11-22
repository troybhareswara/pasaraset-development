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
        'tagline' => 'Properti pilihan di Bali',
        'logo' => null,
        'logo_dark' => null,
        'favicon' => null,
        'whatsapp_number' => null,
        'whatsapp_template' => 'Halo PasarAset, saya tertarik dengan {title} ({code}). {url}',
        'phone' => null,
        'email' => null,
        'address' => null,
        'instagram_url' => null,
        'facebook_url' => null,
        'tiktok_url' => null,
        'hero_title' => 'Temukan properti pilihan di Bali',
        'hero_subtitle' => 'Tanah, rumah, dan villa dengan informasi legalitas yang jelas. Tanya langsung ke pemilik lewat WhatsApp.',
        'hero_image' => null,
        'about_content' => "PasarAset membantu Anda menemukan tanah, rumah, villa, dan properti komersial di Bali.\n\nSetiap listing kami cek langsung, termasuk status legalitasnya, sehingga Anda bisa memilih dengan tenang. Hubungi kami lewat WhatsApp untuk informasi lebih lanjut atau menjadwalkan survei lokasi.",
        'default_meta_description' => 'Katalog tanah, rumah, villa, dan properti komersial dijual & disewakan di Bali. Informasi lengkap, legalitas jelas, tanya langsung via WhatsApp.',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default ?? self::DEFAULTS[$key] ?? null;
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
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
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
