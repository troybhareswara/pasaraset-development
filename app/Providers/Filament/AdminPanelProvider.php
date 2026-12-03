<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TopAssetsTable;
use App\Filament\Widgets\TopPropertiesTable;
use App\Support\Settings;
use Filament\Actions\Action;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Enums\ThemeMode;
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
    /** Palet emas resmi (PDF brand hlm. 2: #F8E9A6 → #C8A149 → #FFF0B0; lihat design-system/pasaraset/brand.md). Harus sama dengan --color-gold-* di resources/css/app.css. */
    public const GOLD = [
        50 => '#FFFBE8',
        100 => '#FFF0B0',
        200 => '#F8E9A6',
        300 => '#E6CF86',
        400 => '#D8B864',
        500 => '#C8A149',
        600 => '#A8853A',
        700 => '#87692C',
        800 => '#5F4A1F',
        900 => '#3A2D13',
        950 => '#21190A',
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
            // Logo resmi berwordmark putih → panel default gelap. Mode terang memakai monogram emas.
            ->defaultThemeMode(ThemeMode::Dark)
            ->brandLogo(fn () => Settings::url('logo') ?? asset('images/brand/logo-mark-gold.png'))
            ->darkModeBrandLogo(fn () => Settings::url('logo_dark') ?? Settings::url('logo') ?? asset('images/brand/logo-horizontal-white.webp'))
            ->brandLogoHeight('2rem')
            ->favicon(fn () => Settings::url('favicon') ?? asset('favicon.ico'))
            ->colors([
                'primary' => self::GOLD,
                'gray' => Color::Stone,
                'stone' => Color::Stone,
                'success' => Color::Emerald, // status Tersedia
                'warning' => Color::Orange,  // status Booking — dibedakan dari emas
            ])
            ->font('Montserrat')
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
                TopAssetsTable::class,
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
