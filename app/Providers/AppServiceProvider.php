<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Semua URL yang dibuat Laravel memakai https di produksi (§11).
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
