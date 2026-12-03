<?php

use App\Models\Setting;
use App\Support\Settings;

/** Migration data teks default (Catatan Implementasi #22): hanya menimpa nilai yang masih default lama. */
it('updates old default copy but keeps text the owner changed', function () {
    Setting::create(['key' => 'hero_title', 'value' => 'Temukan properti pilihan di Bali']); // default awal (live)
    Setting::create(['key' => 'hero_subtitle', 'value' => 'Properti, kendaraan, dan aset bernilai lainnya dengan informasi dan dokumen yang jelas. Tanya langsung ke pemilik lewat WhatsApp.']); // default rebrand
    Setting::create(['key' => 'about_content', 'value' => 'Teks Tentang yang ditulis owner sendiri.']);

    $migration = require collect(glob(database_path('migrations/*_update_default_site_copy.php')))->first();
    $migration->up();

    expect(Settings::get('hero_title'))->toBe(Settings::DEFAULTS['hero_title'])
        ->and(Settings::get('hero_subtitle'))->toBe(Settings::DEFAULTS['hero_subtitle'])
        ->and(Settings::get('about_content'))->toBe('Teks Tentang yang ditulis owner sendiri.');
});
