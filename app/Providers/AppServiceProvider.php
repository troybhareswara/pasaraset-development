<?php

namespace App\Providers;

use BladeUI\Icons\Factory as IconFactory;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Ikon kendaraan (Tabler Icons, MIT) di resources/svg → @svg('pa-car'), dipakai juga oleh Filament.
        $this->callAfterResolving(IconFactory::class, fn (IconFactory $icons) => $icons->add('pasaraset', [
            'path' => resource_path('svg'),
            'prefix' => 'pa',
        ]));

        // Semua URL yang dibuat Laravel memakai https di produksi (§11).
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
