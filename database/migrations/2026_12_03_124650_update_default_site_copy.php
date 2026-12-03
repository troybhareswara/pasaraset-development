<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Teks default situs versi baru (PROMPT-PENULISAN.md §3.1, Catatan Implementasi #22).
 * Hanya menimpa nilai yang MASIH sama persis dengan salah satu default lama, jadi ubahan owner
 * di Pengaturan Situs tidak tertimpa. Default lama = versi awal (live) dan versi rebrand 2026-12-02.
 */
return new class extends Migration
{
    private const OLD_DEFAULTS = [
        'hero_title' => [
            'Temukan properti pilihan di Bali',
            'Temukan Aset Bernilai. Bangun Masa Depan Anda.',
        ],
        'hero_subtitle' => [
            'Tanah, rumah, dan villa dengan informasi legalitas yang jelas. Tanya langsung ke pemilik lewat WhatsApp.',
            'Properti, kendaraan, dan aset bernilai lainnya dengan informasi dan dokumen yang jelas. Tanya langsung ke pemilik lewat WhatsApp.',
        ],
        'about_content' => [
            "PasarAset membantu Anda menemukan tanah, rumah, villa, dan properti komersial di Bali.\n\nSetiap listing kami cek langsung, termasuk status legalitasnya, sehingga Anda bisa memilih dengan tenang. Hubungi kami lewat WhatsApp untuk informasi lebih lanjut atau menjadwalkan survei lokasi.",
            "PasarAset membantu Anda menemukan aset bernilai di Bali: tanah, rumah, villa, properti komersial, hingga mobil, motor, dan aset lainnya.\n\nSetiap listing kami cek langsung, termasuk legalitas dan dokumennya, sehingga Anda bisa memilih dengan tenang. Hubungi kami lewat WhatsApp untuk informasi lebih lanjut atau menjadwalkan survei dan melihat unit.",
        ],
        'default_meta_description' => [
            'Katalog tanah, rumah, villa, dan properti komersial dijual & disewakan di Bali. Informasi lengkap, legalitas jelas, tanya langsung via WhatsApp.',
            'Katalog properti, mobil, motor, dan aset lainnya di Bali. Informasi lengkap, legalitas jelas, tanya langsung via WhatsApp.',
        ],
    ];

    public function up(): void
    {
        foreach (self::OLD_DEFAULTS as $key => $oldValues) {
            DB::table('settings')->where('key', $key)->whereIn('value', $oldValues)
                ->update(['value' => Settings::DEFAULTS[$key], 'updated_at' => now()]);
        }

        Settings::flush();
    }

    /** Teks lama tidak dikembalikan: tidak ada cara membedakan nilai hasil migration dari ubahan owner. */
    public function down(): void {}
};
