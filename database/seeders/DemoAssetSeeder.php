<?php

namespace Database\Seeders;

use App\Enums\AssetCategory;
use App\Enums\AssetCondition;
use App\Enums\BaliRegency;
use App\Enums\CarBodyType;
use App\Enums\FuelType;
use App\Enums\MotorcycleType;
use App\Enums\PropertyStatus;
use App\Enums\Transmission;
use App\Models\Asset;
use Database\Seeders\Concerns\DownloadsDemoPhotos;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Mobil, motor, dan aset lainnya contoh untuk pengembangan lokal (foto Unsplash, fallback GD saat offline).
 * Foto stok ini HANYA untuk demo lokal — listing produksi wajib memakai foto asli.
 */
class DemoAssetSeeder extends Seeder
{
    use DownloadsDemoPhotos;

    public function run(): void
    {
        if (! app()->isLocal()) {
            throw new RuntimeException('DemoAssetSeeder hanya boleh dijalankan di environment local.');
        }

        foreach ($this->assets() as $index => [$photos, $attributes]) {
            $asset = Asset::create($attributes + ['is_negotiable' => true, 'status' => PropertyStatus::Available]);

            foreach ($photos as $i => $photoId) {
                $asset->addMedia($this->downloadPhoto($photoId) ?? $this->placeholderImage($index + 20, $i + 1))
                    ->usingName("{$asset->title} foto ".($i + 1))
                    ->toMediaCollection('gallery');
            }
        }
    }

    /** @return list<array{list<string>, array<string, mixed>}> [ID foto Unsplash, atribut] */
    private function assets(): array
    {
        $car = ['category' => AssetCategory::Car, 'condition' => AssetCondition::Used, 'fuel' => FuelType::Gasoline, 'has_bpkb' => true, 'bpkb_own_name' => true, 'stnk_active' => true, 'plate_region' => 'DK – Bali'];
        $motor = ['category' => AssetCategory::Motorcycle, 'condition' => AssetCondition::Used, 'fuel' => FuelType::Gasoline, 'has_bpkb' => true, 'bpkb_own_name' => true, 'stnk_active' => true, 'plate_region' => 'DK – Bali'];

        return [
            [['1619767886645-0ae16581bf6b'], $car + [
                'title' => 'Toyota Fortuner 2.5 G Diesel Hitam, Tangguh Segala Medan',
                'is_featured' => true, 'price' => 245_000_000, 'fuel' => FuelType::Diesel,
                'brand' => 'Toyota', 'model' => 'Fortuner', 'variant' => '2.5 G VNT Turbo', 'year' => 2015, 'color' => 'Hitam',
                'car_body' => CarBodyType::Suv, 'transmission' => Transmission::Manual, 'engine_cc' => 2494, 'mileage_km' => 112_000, 'seats' => 7,
                'tax_valid_until' => now()->addMonths(9), 'has_spare_key' => true,
                'owner_number' => 2, 'has_service_book' => true,
                'features' => ['ac', 'power_steering', 'power_window', 'central_lock', 'airbag', 'abs', 'head_unit', 'third_row', 'alloy_wheels'],
                'condition_notes' => "Mesin diesel halus, kaki-kaki baru diganti.\nAda baret kecil di pintu belakang kiri.",
                'regency' => BaliRegency::Badung, 'area' => 'Kerobokan',
                'description' => '<p>Fortuner diesel manual yang tangguh untuk jalan pegunungan maupun pantai di Bali. Pemakaian pribadi, perawatan rutin.</p>',
            ]],
            [['1601929862217-f1bf94503333', '1671572123703-9ba651605729'], $car + [
                'title' => 'Porsche Panamera 4S Low KM, Siap Pakai',
                'is_featured' => true, 'price' => 3_250_000_000,
                'brand' => 'Porsche', 'model' => 'Panamera', 'variant' => '4S 2.9 V6', 'year' => 2019, 'color' => 'Jet Black',
                'car_body' => CarBodyType::Sedan, 'transmission' => Transmission::Automatic, 'engine_cc' => 2894, 'mileage_km' => 32_000, 'seats' => 4,
                'tax_valid_until' => now()->addMonths(4), 'has_spare_key' => true, 'owner_number' => 2, 'official_service' => true,
                'features' => ['ac', 'power_steering', 'power_window', 'central_lock', 'airbag', 'abs', 'reverse_camera', 'parking_sensor', 'head_unit', 'keyless', 'cruise_control', 'leather_seats', 'alloy_wheels'],
                'regency' => BaliRegency::Denpasar, 'area' => 'Renon',
                'description' => '<p>Panamera 4S dengan jarak tempuh rendah. Ban baru diganti, siap perjalanan jauh.</p>',
            ]],
            [['1615887110697-0819ec23465f', '1742697167580-af91e3ead35e'], $car + [
                'title' => 'Toyota RAV4 2.5 Hybrid Putih, Irit dan Senyap',
                'price' => 585_000_000, 'fuel' => FuelType::Hybrid,
                'brand' => 'Toyota', 'model' => 'RAV4', 'variant' => '2.5 Hybrid AWD', 'year' => 2020, 'color' => 'Putih',
                'car_body' => CarBodyType::Suv, 'transmission' => Transmission::Cvt, 'engine_cc' => 2487, 'mileage_km' => 41_000, 'seats' => 5,
                'tax_valid_until' => now()->addMonths(11), 'has_invoice' => true, 'owner_number' => 1, 'official_service' => true, 'has_service_book' => true,
                'features' => ['ac', 'power_steering', 'power_window', 'central_lock', 'airbag', 'abs', 'reverse_camera', 'parking_sensor', 'head_unit', 'keyless', 'cruise_control', 'alloy_wheels'],
                'regency' => BaliRegency::Gianyar, 'area' => 'Ubud',
                'description' => '<p>SUV hybrid yang irit untuk harian di Bali, kabin senyap dan nyaman. Servis rutin di dealer resmi Toyota.</p>',
            ]],
            [['1519750292352-c9fc17322ed7', '1478340168842-7e6b25ed6510'], $motor + [
                'title' => 'Vespa Primavera 150 Merah, Mulus Seperti Baru',
                'is_featured' => true, 'price' => 42_000_000,
                'brand' => 'Vespa', 'model' => 'Primavera', 'variant' => '150 i-get ABS', 'year' => 2022, 'color' => 'Rosso Dragon',
                'motorcycle_type' => MotorcycleType::Scooter, 'transmission' => Transmission::Matic, 'engine_cc' => 150, 'mileage_km' => 6_200,
                'tax_valid_until' => now()->addMonths(7), 'has_spare_key' => true, 'owner_number' => 1, 'official_service' => true,
                'features' => ['abs', 'led_lights', 'usb_charger', 'digital_panel'],
                'regency' => BaliRegency::Badung, 'area' => 'Canggu',
                'description' => '<p>Vespa Primavera jarang dipakai, selalu garasi. Servis rutin di dealer resmi.</p>',
            ]],
            [['1613738636082-91df18819891', '1615487972627-35cac29d9350'], $motor + [
                'title' => 'Harley-Davidson Fat Boy 114, Big Bike Terawat',
                'price' => 650_000_000,
                'brand' => 'Harley-Davidson', 'model' => 'Fat Boy', 'variant' => '114', 'year' => 2020, 'color' => 'Vivid Black',
                'motorcycle_type' => MotorcycleType::BigBike, 'transmission' => Transmission::Clutch, 'engine_cc' => 1868, 'mileage_km' => 14_000,
                'tax_valid_until' => now()->addMonths(3), 'has_invoice' => true, 'owner_number' => 2, 'has_service_book' => true,
                'features' => ['abs', 'keyless', 'disc_brake', 'led_lights', 'alloy_wheels'],
                'regency' => BaliRegency::Denpasar, 'area' => 'Sanur',
                'description' => '<p>Fat Boy 114 dengan knalpot standar, dokumen lengkap. Cocok untuk touring keliling Bali.</p>',
            ]],
            [['1578552135865-25123ccd1fd4', '1595761348446-008530f3d45e'], $motor + [
                'title' => 'Royal Enfield Continental GT 650 Cafe Racer',
                'price' => 135_000_000, 'status' => PropertyStatus::Sold,
                'brand' => 'Royal Enfield', 'model' => 'Continental GT', 'variant' => '650', 'year' => 2021, 'color' => 'British Racing Green',
                'motorcycle_type' => MotorcycleType::Classic, 'transmission' => Transmission::Clutch, 'engine_cc' => 648, 'mileage_km' => 9_800,
                'owner_number' => 1, 'features' => ['abs', 'disc_brake'],
                'regency' => BaliRegency::Tabanan, 'area' => 'Kediri',
                'description' => '<p>Cafe racer klasik dengan mesin twin 650 cc. Sudah terjual.</p>',
            ]],
            [['1552160757-52790c6f4faf', '1568476612160-787b6a1d5fb1'], [
                'category' => AssetCategory::Other, 'subcategory' => 'Kapal & Speedboat',
                'title' => 'Speedboat 28 Kaki Mesin Ganda, Siap Operasi Wisata',
                'is_featured' => true, 'price' => 1_150_000_000, 'condition' => AssetCondition::Used,
                'brand' => 'Custom Fiberglass', 'year' => 2019,
                'specs' => ['Panjang' => '28 kaki (8,5 m)', 'Mesin' => '2 × Yamaha 250 HP', 'Kapasitas' => '14 penumpang', 'Bahan lambung' => 'Fiberglass'],
                'completeness' => "Surat ukur & pas kapal lengkap.\nTrailer, life jacket 14 buah, GPS & fish finder.",
                'regency' => BaliRegency::Badung, 'area' => 'Benoa',
                'description' => '<p>Speedboat untuk antar-jemput wisata ke Nusa Penida dan Lembongan. Perawatan rutin, mesin halus.</p>',
            ]],
            [['1730757679771-b53e798846cf', '1767009951316-c3d2b63179ef'], [
                'category' => AssetCategory::Other, 'subcategory' => 'Jam Tangan',
                'title' => 'Rolex Submariner Date Two-Tone, Fullset',
                'price' => 285_000_000, 'condition' => AssetCondition::LikeNew,
                'brand' => 'Rolex', 'year' => 2021,
                'specs' => ['Referensi' => '126613LB', 'Diameter' => '41 mm', 'Material' => 'Oystersteel & emas kuning 18K', 'Mesin' => 'Otomatis, kaliber 3235'],
                'completeness' => 'Fullset: box, kartu garansi, buku manual, tag.',
                'regency' => BaliRegency::Denpasar, 'area' => 'Denpasar Barat',
                'description' => '<p>Submariner Date two-tone dial biru, kondisi seperti baru, jarang dipakai.</p>',
            ]],
        ];
    }
}
