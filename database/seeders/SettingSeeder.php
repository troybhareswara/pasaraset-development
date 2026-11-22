<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Support\Settings;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /** Mengisi pengaturan default. Aman dijalankan ulang: nilai yang sudah diubah owner tidak ditimpa. */
    public function run(): void
    {
        foreach (Settings::DEFAULTS as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }

        Settings::flush();
    }
}
