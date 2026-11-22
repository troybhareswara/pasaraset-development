<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\WhatsAppRedirectController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/properti', [PropertyController::class, 'index'])->name('properties.index');
Route::get('/properti/{property:slug}', [PropertyController::class, 'show'])->name('properties.show');
Route::get('/properti/{property:slug}/whatsapp', WhatsAppRedirectController::class)
    ->middleware('throttle:30,1')
    ->name('properties.whatsapp');
Route::get('/tentang', [PageController::class, 'about'])->name('about');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
