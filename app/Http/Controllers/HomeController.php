<?php

namespace App\Http\Controllers;

use App\Enums\BaliRegency;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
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

        // Wilayah & jenis: hanya yang punya listing aktif (tersedia/booking).
        $active = fn () => Property::whereIn('status', [PropertyStatus::Available, PropertyStatus::Reserved])->toBase();

        $regions = $active()->selectRaw('regency, count(*) as total')->groupBy('regency')->orderByDesc('total')
            ->pluck('total', 'regency')
            ->map(fn ($total, $regency) => [
                'regency' => BaliRegency::from($regency),
                'total' => $total,
                // Foto sampul wilayah = foto listing terbaru di sana. ponytail: 1 query per wilayah (maks. 9).
                'image' => $base()->where('regency', $regency)->whereHas('media')->latest('published_at')->first()?->cover()?->getUrl('thumb'),
            ])->values();

        $typeCounts = $active()->selectRaw('property_type, count(*) as total')->groupBy('property_type')->pluck('total', 'property_type');
        $types = collect(PropertyType::cases())
            ->map(fn (PropertyType $type) => ['type' => $type, 'total' => (int) ($typeCounts[$type->value] ?? 0)])
            ->filter(fn ($row) => $row['total'] > 0)->values();

        $heroImage = Settings::url('hero_image') ?? $featured->first()?->cover()?->getUrl('large');

        return view('home', compact('featured', 'latest', 'regions', 'types', 'heroImage'));
    }
}
