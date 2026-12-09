<?php

namespace App\Providers;

use BladeUI\Icons\Factory as IconFactory;
use Filament\Forms\Components\Select;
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

        // Panel admin: pilihan wajib (Status, Jenis properti, Kabupaten, Satuan harga, ...) tidak punya tombol ×,
        // agar tidak bisa dikosongkan tanpa sengaja. Pilihan opsional tetap bisa dikosongkan.
        // <select> bawaan browser dikecualikan: tanpa opsi kosong, browser menampilkan opsi pertama padahal nilainya masih kosong.
        Select::configureUsing(fn (Select $select) => $select->selectablePlaceholder(
            fn (Select $component): bool => ! $component->isRequired()
                || ($component->isNative() && ! $component->isSearchable() && ! $component->isMultiple() && ! $component->isHtmlAllowed()),
        ));

        // Semua URL yang dibuat Laravel memakai https di produksi (§11).
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
