<?php

namespace App\Http\Controllers;

use App\Enums\BaliRegency;
use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Support\Settings;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $base = fn () => Property::public()->with('media');

        // Pilihan: listing unggulan; jika kosong, listing terbaru (§6.2).
        $featured = $base()->where('is_featured', true)->latest('published_at')->take(6)->get();
        if ($featured->isEmpty()) {
            $featured = $base()->latest('published_at')->take(6)->get();
        }

        // Terbaru: tanpa mengulang listing yang sudah tampil di Pilihan.
        $latest = $base()->whereKeyNot($featured->modelKeys())->latest('published_at')->take(6)->get();

        // Wilayah: hanya kabupaten yang punya listing aktif (tersedia/booking).
        $regions = Property::whereIn('status', [PropertyStatus::Available, PropertyStatus::Reserved])
            ->toBase()->selectRaw('regency, count(*) as total')->groupBy('regency')->orderByDesc('total')
            ->pluck('total', 'regency')
            ->mapWithKeys(fn ($total, $regency) => [$regency => ['regency' => BaliRegency::from($regency), 'total' => $total]]);

        $heroImage = Settings::url('hero_image') ?? $featured->first()?->cover()?->getUrl('large');

        return view('home', compact('featured', 'latest', 'regions', 'heroImage'));
    }
}
