<?php

namespace App\Http\Controllers;

use App\Enums\AssetCategory;
use App\Enums\BaliRegency;
use App\Enums\PropertyStatus;
use App\Models\Asset;
use App\Models\Property;
use App\Support\Settings;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const ACTIVE = [PropertyStatus::Available, PropertyStatus::Reserved];

    public function __invoke(): View
    {
        // Beranda hanya memajang listing yang masih ditawarkan: terjual/tersewa tetap ada di katalog,
        // tetapi tidak di sini (PRODUCT.md: jangan menyiratkan riwayat penjualan).
        $closed = [PropertyStatus::Sold, PropertyStatus::Rented];
        $properties = fn () => Property::public()->whereNotIn('status', $closed)->with('media');
        $assets = fn () => Asset::public()->whereNotIn('status', $closed)->with('media');

        // Pilihan & Terbaru mencampur properti dan aset, diurutkan dari yang terbaru tayang.
        // ponytail: ambil 6 dari tiap tabel lalu gabung di PHP — cukup untuk katalog satu owner.
        $mix = fn (Collection $a, Collection $b) => $a->concat($b)->sortByDesc('published_at')->values();

        $featured = $mix(
            $properties()->where('is_featured', true)->latest('published_at')->take(6)->get(),
            $assets()->where('is_featured', true)->latest('published_at')->take(6)->get(),
        )->take(6);
        if ($featured->isEmpty()) {
            $featured = $mix($properties()->latest('published_at')->take(6)->get(), $assets()->latest('published_at')->take(6)->get())->take(6);
        }

        // Terbaru: tanpa mengulang yang sudah tampil di Pilihan.
        $shown = $featured->map(fn ($listing) => $listing::class.':'.$listing->getKey());
        $latest = $mix($properties()->latest('published_at')->take(12)->get(), $assets()->latest('published_at')->take(12)->get())
            ->reject(fn ($listing) => $shown->contains($listing::class.':'.$listing->getKey()))
            ->take(6)->values();

        // Hero: foto pilihan owner; jika kosong, properti unggulan (identitas utama Pasar Aset), baru listing lain.
        $heroImage = Settings::url('hero_image')
            ?? ($featured->first(fn ($listing) => $listing instanceof Property) ?? $featured->first())?->cover()?->getUrl('large');

        return view('home', [
            'featured' => $featured,
            'latest' => $latest,
            'categories' => $this->categories(),
            'regions' => $this->regions(),
            'heroImage' => $heroImage,
            'brands' => $this->brands(),
        ]);
    }

    /**
     * Ubin kategori beranda (hanya yang punya listing aktif): properti + kategori aset.
     *
     * @return Collection<int, array{label: string, url: string, icon: string, total: int, image: ?string}>
     */
    private function categories(): Collection
    {
        $cover = fn ($query) => $query->public()->with('media')->whereHas('media')->latest('published_at')->first()?->cover()?->getUrl('large');
        $assetTotals = Asset::whereIn('status', self::ACTIVE)->toBase()->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category');

        return collect([[
            'label' => 'Properti',
            'url' => localized_route('properties.index'),
            'icon' => 'heroicon-o-home-modern',
            'total' => Property::whereIn('status', self::ACTIVE)->count(),
            'image' => $cover(Property::query()),
        ]])->concat(collect(AssetCategory::cases())->map(fn (AssetCategory $category) => [
            'label' => $category->getLabel(),
            'url' => localized_route('assets.index', $category->slug()),
            'icon' => $category->getIcon(),
            'total' => (int) ($assetTotals[$category->value] ?? 0),
            'image' => $cover(Asset::where('category', $category)),
        ]))->filter(fn ($row) => $row['total'] > 0)->values();
    }

    /** Wilayah properti untuk deretan chip: hanya kabupaten yang punya listing aktif. */
    private function regions(): Collection
    {
        return Property::whereIn('status', self::ACTIVE)->toBase()
            ->selectRaw('regency, count(*) as total')->groupBy('regency')->orderByDesc('total')
            ->pluck('total', 'regency')
            ->map(fn ($total, $regency) => ['regency' => BaliRegency::from($regency), 'total' => $total])
            ->values();
    }

    /**
     * Merek kendaraan yang sedang tampil, untuk tab pencarian Mobil/Motor di hero.
     *
     * @return array<string, list<string>>
     */
    private function brands(): array
    {
        return Asset::where('status', '!=', PropertyStatus::Draft)->whereNotNull('brand')
            ->whereIn('category', [AssetCategory::Car, AssetCategory::Motorcycle])
            ->toBase()->distinct()->orderBy('brand')->get(['category', 'brand'])
            ->groupBy('category')->map(fn ($rows) => $rows->pluck('brand')->all())->all();
    }
}
