<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TopPropertiesTable;
use App\Support\Settings;
use Filament\Actions\Action;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /** Palet hijau brand (§9.2). Harus sama dengan --color-brand-* di resources/css/app.css. */
    public const BRAND = [
        50 => '#F1F8F3',
        100 => '#DCEFE2',
        200 => '#BBDFC8',
        300 => '#8EC8A6',
        400 => '#5CAA7F',
        500 => '#3A8E62',
        600 => '#2A734E',
        700 => '#235C40',
        800 => '#1E4A35',
        900 => '#1A3D2D',
        950 => '#0D2219',
    ];

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            // Reset password hanya aktif bila SMTP sudah dikonfigurasi di .env (§7.1).
            ->passwordReset(config('mail.default') === 'smtp' ? RequestPasswordReset::class : null)
            // Branding dibaca dari Pengaturan Situs (closure → dievaluasi saat request, bukan saat boot).
            ->brandName(fn () => Settings::get('site_name'))
            ->brandLogo(fn () => Settings::url('logo'))
            ->darkModeBrandLogo(fn () => Settings::url('logo_dark') ?? Settings::url('logo'))
            ->brandLogoHeight('2.25rem')
            ->favicon(fn () => Settings::url('favicon'))
            ->colors([
                'primary' => self::BRAND,
                'gray' => Color::Stone,
                'stone' => Color::Stone,
            ])
            ->font('Plus Jakarta Sans')
            ->userMenuItems([
                Action::make('website')
                    ->label('Lihat Website')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->url(fn () => route('home'))
                    ->openUrlInNewTab(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->widgets([
                StatsOverview::class,
                TopPropertiesTable::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
