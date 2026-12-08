<?php

use App\Enums\AssetCategory;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\WhatsAppRedirectController;
use Illuminate\Support\Facades\Route;

// Halaman publik didaftarkan dua kali: tanpa awalan (Indonesia, nama asli) dan dengan awalan /en (nama "en.*").
// Slug sama untuk kedua bahasa. Route WhatsApp, sitemap, dan /admin tidak digandakan. Lihat localized_route().
$assetCategories = implode('|', array_map(fn (AssetCategory $c) => $c->slug(), AssetCategory::cases()));

$publicRoutes = function () use ($assetCategories): void {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/properti', [PropertyController::class, 'index'])->name('properties.index');
    Route::get('/properti/{property:slug}', [PropertyController::class, 'show'])->name('properties.show');
    Route::get('/tentang', [PageController::class, 'about'])->name('about');

    // Aset non-properti: /mobil, /motor, /aset-lainnya. Pola dibatasi agar tidak menelan rute lain.
    Route::get('/{category}', [AssetController::class, 'index'])->where('category', $assetCategories)->name('assets.index');
    Route::get('/{category}/{asset:slug}', [AssetController::class, 'show'])->where('category', $assetCategories)->name('assets.show');
};

Route::group([], $publicRoutes);
Route::prefix('en')->name('en.')->group($publicRoutes);

Route::get('/properti/{property:slug}/whatsapp', WhatsAppRedirectController::class)
    ->middleware('throttle:30,1')
    ->name('properties.whatsapp');
Route::get('/{category}/{asset:slug}/whatsapp', [WhatsAppRedirectController::class, 'asset'])
    ->where('category', $assetCategories)
    ->middleware('throttle:30,1')
    ->name('assets.whatsapp');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
