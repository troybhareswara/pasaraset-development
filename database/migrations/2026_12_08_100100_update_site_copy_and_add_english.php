<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 1) Teks default tanpa klaim dokumen yang belum dikonfirmasi owner (hanya menimpa nilai yang masih default sebelumnya).
 * 2) Baris Pengaturan Situs versi English dengan teks default (hanya bila belum ada; owner boleh mengosongkannya).
 */
return new class extends Migration
{
    private const PREVIOUS_DEFAULTS = [
        'hero_subtitle' => 'Properti, mobil, motor, dan aset lainnya dengan foto asli dan spesifikasi lengkap. Dokumen bisa Anda periksa saat survei. Tanya harga lewat WhatsApp.',
        'about_content' => "PasarAset adalah katalog aset milik kami di Bali: tanah, rumah, villa, properti komersial, mobil, motor, dan aset lainnya.\n\nSetiap listing memuat foto asli, spesifikasi, dan kode listing. Dokumen asli bisa Anda periksa saat survei atau saat melihat unit. Hubungi kami lewat WhatsApp untuk menanyakan harga atau menjadwalkan survei.",
    ];

    public function up(): void
    {
        foreach (self::PREVIOUS_DEFAULTS as $key => $old) {
            DB::table('settings')->where('key', $key)->where('value', $old)
                ->update(['value' => Settings::DEFAULTS[$key], 'updated_at' => now()]);
        }

        foreach (Settings::TRANSLATABLE as $key) {
            DB::table('settings')->insertOrIgnore([
                'key' => $key.'_en', 'value' => Settings::DEFAULTS[$key.'_en'], 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Settings::flush();
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_map(fn ($k) => $k.'_en', Settings::TRANSLATABLE))->delete();
        Settings::flush();
    }
};
