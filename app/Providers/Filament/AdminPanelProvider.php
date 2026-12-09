<?php

namespace App\Providers\Filament;

use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Assets\Pages\ListAssets;
use App\Filament\Resources\Properties\Pages\ListProperties;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TopListings;
use App\Support\Settings;
use Filament\Actions\Action;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Platform;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\View\TablesRenderHook;
use Filament\View\PanelsRenderHook;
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
            ->login(Login::class)
            // Reset password hanya aktif bila SMTP sudah dikonfigurasi di .env (§7.1).
            ->passwordReset(config('mail.default') === 'smtp' ? RequestPasswordReset::class : null)
            // Akun saya: ganti nama tampilan, email, dan kata sandi di dalam layout admin (bukan halaman polos).
            ->profile(EditProfile::class, isSimple: false)
            // Branding dibaca dari Pengaturan Situs (closure → dievaluasi saat request, bukan saat boot).
            ->brandName(fn () => Settings::get('site_name'))
            // Redesign Figma: panel terang saja (konten #F2F2F2) dengan sidebar & topbar HP gelap. Logo ditaruh di latar gelap,
            // jadi memakai logo untuk latar gelap (wordmark putih). Mode gelap Filament dimatikan.
            ->darkMode(false)
            ->brandLogo(fn () => Settings::url('logo_dark') ?? Settings::url('logo') ?? asset('images/brand/logo-horizontal-white.webp'))
            ->brandLogoHeight('2.0625rem')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->sidebarWidth('16.5rem')
            ->maxContentWidth(Width::Full)
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->globalSearchFieldSuffix(fn (): string => Platform::detect() === Platform::Mac ? '⌘K' : 'Ctrl K')
            ->favicon(fn () => Settings::url('favicon') ?? asset('favicon.ico'))
            ->colors([
                'primary' => self::GOLD,
                'gray' => Color::Stone,
                'stone' => Color::Stone,
                'success' => Color::Emerald, // status Tersedia
                'warning' => Color::Orange,  // status Booking — dibedakan dari emas
            ])
            // Font dibundel lewat theme.css (@fontsource), tanpa CDN.
            ->font('Montserrat Variable', provider: LocalFontProvider::class)
            ->navigationGroups([
                NavigationGroup::make('Listing')->collapsible(false),
            ])
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn () => view('filament.admin.sidebar-footer'))
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn () => view('filament.admin.topbar-user-name'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.admin.bottom-nav'))
            ->renderHook(TablesRenderHook::TOOLBAR_SEARCH_AFTER, fn () => view('filament.admin.table.quick-filters'), scopes: [ListProperties::class, ListAssets::class])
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
                TopListings::class,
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
