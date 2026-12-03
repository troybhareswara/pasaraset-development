<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([AdminUserSeeder::class, SettingSeeder::class]);

        // Listing contoh hanya untuk pengembangan lokal, jangan pernah di produksi.
        if (app()->isLocal()) {
            $this->call([DemoPropertySeeder::class, DemoAssetSeeder::class]);
        }
    }
}
