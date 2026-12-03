<?php

namespace Database\Seeders;

use App\Enums\BaliRegency;
use App\Enums\Certificate;
use App\Enums\Facility;
use App\Enums\Furnishing;
use App\Enums\ListingType;
use App\Enums\PriceUnit;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\Zoning;
use App\Models\Property;
use Database\Seeders\Concerns\DownloadsDemoPhotos;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * 8 listing contoh di Bali untuk pengembangan lokal.
 * Foto diunduh dari Unsplash (lisensi Unsplash: bebas dipakai, tanpa atribusi wajib) agar katalog terlihat nyata.
 * Tanpa internet, seeder memakai gambar placeholder buatan GD, jadi tetap bisa jalan offline.
 * Foto stok ini HANYA untuk demo lokal — listing produksi wajib memakai foto asli properti.
 */
class DemoPropertySeeder extends Seeder
{
    use DownloadsDemoPhotos;

    public function run(): void
    {
        if (! app()->isLocal()) {
            throw new RuntimeException('DemoPropertySeeder hanya boleh dijalankan di environment local.');
        }

        foreach ($this->listings() as $index => [$photos, $attributes]) {
            $property = Property::create($attributes + ['is_negotiable' => true]);

            foreach ($photos as $i => $photoId) {
                $n = $i + 1;
                $property->addMedia($this->downloadPhoto($photoId) ?? $this->placeholderImage($index, $n))
                    ->usingName("{$property->title} foto {$n}")
                    ->toMediaCollection('gallery');
            }
        }
    }

    /** @return list<array{list<string>, array<string, mixed>}> [ID foto Unsplash, atribut] */
    private function listings(): array
    {
        return [
            [['1544644181-af0e1e14916f', '1546845776-dcdf70fd09e3', '1559628233-100c798642d4', '1586984456747-d78bd259c534', '1724568835094-44437e96db5e'], [
                'title' => 'Tanah Kavling View Sawah di Canggu',
                'listing_type' => ListingType::Sale, 'property_type' => PropertyType::Land,
                'status' => PropertyStatus::Available, 'is_featured' => true,
                'price' => 950_000_000, 'price_unit' => PriceUnit::PerAre,
                'land_area' => 500, 'frontage' => 20, 'road_access' => 6,
                'certificate' => Certificate::Shm, 'zoning' => Zoning::Tourism,
                'facilities' => [Facility::RiceFieldView->value, Facility::Electricity->value, Facility::CarAccess->value],
                'regency' => BaliRegency::Badung, 'area' => 'Canggu', 'address' => 'Jl. Pantai Batu Bolong',
                'show_exact_location' => true, 'latitude' => -8.6478, 'longitude' => 115.1385,
                'description' => '<p>Tanah datar seluas 5 are dengan pemandangan sawah terbuka, 5 menit ke Pantai Batu Bolong. Cocok untuk villa atau rumah tinggal.</p><h3>Keunggulan</h3><ul><li>Akses jalan mobil 6 meter</li><li>Listrik PLN sudah tersedia di depan lokasi</li><li>Zonasi pariwisata</li></ul>',
            ]],
            [['1743439895141-20db90962997', '1627357059324-0346e7f7fb7e', '1760067538612-c0ecd3bc3d3a', '1760067537116-de1f76fe8f95', '1613409466919-04694cb788b9', '1774280954999-9758f11f3d41', '1559628233-eb1b1a45564b'], [
                'title' => 'Villa 3 Kamar dengan Kolam Renang di Ubud',
                'listing_type' => ListingType::Sale, 'property_type' => PropertyType::Villa,
                'status' => PropertyStatus::Available, 'is_featured' => true,
                'price' => 6_500_000_000, 'price_unit' => PriceUnit::Total,
                'land_area' => 400, 'building_area' => 250, 'bedrooms' => 3, 'bathrooms' => 3, 'floors' => 2,
                'certificate' => Certificate::Leasehold, 'lease_years' => 25, 'furnishing' => Furnishing::Full,
                'facilities' => [Facility::SwimmingPool->value, Facility::Garden->value, Facility::AirConditioning->value, Facility::WaterHeater->value, Facility::Kitchen->value, Facility::Internet->value, Facility::RiceFieldView->value],
                'regency' => BaliRegency::Gianyar, 'area' => 'Ubud',
                'description' => '<p>Villa dua lantai bergaya tropis modern di tengah suasana tenang Ubud. Dilengkapi kolam renang pribadi dan taman yang menghadap sawah.</p><p>Dijual lengkap dengan furnitur, siap dihuni atau disewakan kembali.</p>',
            ]],
            [['1759372945658-1e9f56e751bd', '1706808849780-7a04fbac83ef', '1720161263981-84281892ee4b', '1668277155756-0ebb2801f6b4', '1700512825920-22c85553fc0c'], [
                'title' => 'Villa Tebing 2 Kamar View Laut di Uluwatu',
                'listing_type' => ListingType::Rent, 'property_type' => PropertyType::Villa,
                'status' => PropertyStatus::Available, 'is_featured' => true,
                'price' => 450_000_000, 'price_unit' => PriceUnit::PerYear,
                'land_area' => 300, 'building_area' => 180, 'bedrooms' => 2, 'bathrooms' => 2, 'floors' => 1,
                'certificate' => Certificate::Shm, 'furnishing' => Furnishing::Full,
                'facilities' => [Facility::SwimmingPool->value, Facility::OceanView->value, Facility::AirConditioning->value, Facility::Internet->value, Facility::Security->value],
                'regency' => BaliRegency::Badung, 'area' => 'Uluwatu',
                'description' => '<p>Villa di atas tebing dengan pemandangan laut lepas. Disewakan tahunan, minimal kontrak 1 tahun.</p>',
            ]],
            [['1623298317883-6b70254edf31', '1580587771525-78b9dba3b914', '1619989652700-9984844cb0ea', '1665153515938-97aac6893f2c', '1613553474179-e1eda3ea5734'], [
                'title' => 'Rumah Keluarga 3 Kamar Dekat Pantai Sanur',
                'listing_type' => ListingType::Sale, 'property_type' => PropertyType::House,
                'status' => PropertyStatus::Reserved,
                'price' => 2_150_000_000, 'price_unit' => PriceUnit::Total,
                'land_area' => 200, 'building_area' => 160, 'bedrooms' => 3, 'bathrooms' => 2, 'floors' => 2,
                'frontage' => 10, 'road_access' => 5,
                'certificate' => Certificate::Shm, 'furnishing' => Furnishing::Semi,
                'facilities' => [Facility::Carport->value, Facility::Garden->value, Facility::WaterSupply->value, Facility::NearBeach->value],
                'regency' => BaliRegency::Denpasar, 'area' => 'Sanur',
                'description' => '<p>Rumah dua lantai di lingkungan perumahan yang tenang, sekitar 1 km dari Pantai Sanur. Dekat sekolah internasional dan pusat perbelanjaan.</p>',
            ]],
            [['1593578351841-36ba2265172b', '1665340823691-102e674b5e28', '1610016799660-9186ac63b50f'], [
                'title' => 'Ruko 3 Lantai Pinggir Jalan Utama Teuku Umar',
                'listing_type' => ListingType::Sale, 'property_type' => PropertyType::Shophouse,
                'status' => PropertyStatus::Sold,
                'price' => 3_800_000_000, 'price_unit' => PriceUnit::Total,
                'land_area' => 120, 'building_area' => 300, 'floors' => 3, 'bathrooms' => 2,
                'frontage' => 6, 'road_access' => 12,
                'certificate' => Certificate::Hgb,
                'facilities' => [Facility::Carport->value, Facility::Electricity->value],
                'regency' => BaliRegency::Denpasar, 'area' => 'Teuku Umar',
                'description' => '<p>Ruko strategis di jalan utama dengan arus lalu lintas tinggi. Cocok untuk kantor, klinik, atau toko.</p>',
            ]],
            [['1562968270-8d9dd71cb251', '1608335715837-1994a535d5c3', '1616484173745-07f25fd0547f', '1611161356639-697ae33b8ba3'], [
                'title' => 'Tanah Sewa Jangka Panjang Dekat Pantai Kedungu',
                'listing_type' => ListingType::Rent, 'property_type' => PropertyType::Land,
                'status' => PropertyStatus::Available,
                'price' => 12_000_000, 'price_unit' => PriceUnit::PerArePerYear,
                'land_area' => 1500, 'frontage' => 30, 'road_access' => 4,
                'certificate' => Certificate::Shm, 'zoning' => Zoning::Tourism,
                'facilities' => [Facility::NearBeach->value, Facility::RiceFieldView->value, Facility::Electricity->value],
                'regency' => BaliRegency::Tabanan, 'area' => 'Kedungu',
                'description' => '<p>Tanah 15 are untuk disewa jangka panjang (minimal 20 tahun), 300 meter dari Pantai Kedungu. Cocok untuk resort kecil atau villa.</p>',
            ]],
            [['1702014857653-dcea938d51f0', '1702014860012-e0139aae6f69', '1702014862053-946a122b920d', '1652882860902-7c6b0f88ef23'], [
                'title' => 'Apartemen Studio Furnished di Kuta',
                'listing_type' => ListingType::Rent, 'property_type' => PropertyType::Apartment,
                'status' => PropertyStatus::Available,
                'price' => 15_000_000, 'price_unit' => PriceUnit::PerMonth,
                'building_area' => 45, 'bedrooms' => 1, 'bathrooms' => 1, 'floors' => 3,
                'certificate' => Certificate::Strata, 'furnishing' => Furnishing::Full,
                'facilities' => [Facility::SwimmingPool->value, Facility::AirConditioning->value, Facility::Internet->value, Facility::Security->value],
                'regency' => BaliRegency::Badung, 'area' => 'Kuta',
                'description' => '<p>Unit studio di lantai 3 dengan kolam renang bersama dan keamanan 24 jam. Jalan kaki 10 menit ke Pantai Kuta.</p>',
            ]],
            [['1759299710361-6a92c9e7696f', '1791540133579-af633981d5ff', '1760432451856-0bd8d6b165c6'], [
                'title' => 'Ruang Usaha Pinggir Jalan di Lovina',
                'listing_type' => ListingType::Rent, 'property_type' => PropertyType::Commercial,
                'status' => PropertyStatus::Rented,
                'price' => 90_000_000, 'price_unit' => PriceUnit::PerYear,
                'land_area' => 250, 'building_area' => 150, 'floors' => 1, 'frontage' => 12, 'road_access' => 8,
                'certificate' => Certificate::Shm, 'zoning' => Zoning::Commercial,
                'facilities' => [Facility::Electricity->value, Facility::WaterSupply->value, Facility::CarAccess->value],
                'regency' => BaliRegency::Buleleng, 'area' => 'Lovina',
                'description' => '<p>Bangunan usaha di jalur utama kawasan wisata Lovina, cocok untuk restoran atau kafe.</p>',
            ]],
        ];
    }
}
