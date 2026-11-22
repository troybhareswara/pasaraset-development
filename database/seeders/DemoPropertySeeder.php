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
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * 8 listing contoh di Bali untuk pengembangan lokal.
 * Foto dibuat lokal dengan GD (tanpa download), jadi seeder ini jalan offline.
 */
class DemoPropertySeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            throw new RuntimeException('DemoPropertySeeder hanya boleh dijalankan di environment local.');
        }

        foreach ($this->listings() as $index => [$photos, $attributes]) {
            $property = Property::create($attributes + ['is_negotiable' => true]);

            for ($n = 1; $n <= $photos; $n++) {
                $property->addMedia($this->placeholderImage($index, $n))
                    ->usingName("{$property->title} foto {$n}")
                    ->toMediaCollection('gallery');
            }
        }
    }

    /** @return list<array{int, array<string, mixed>}> [jumlah foto, atribut] */
    private function listings(): array
    {
        return [
            [5, [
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
            [7, [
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
            [4, [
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
            [5, [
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
            [3, [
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
            [4, [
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
            [4, [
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
            [3, [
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

    /** Gambar placeholder 1600×1200 (langit, tanah, siluet bangunan) dibuat dengan GD. */
    private function placeholderImage(int $listing, int $photo): string
    {
        $width = 1600;
        $height = 1200;
        $image = imagecreatetruecolor($width, $height);

        // Variasi warna per listing & foto agar tiap gambar terlihat berbeda.
        $hue = ($listing * 47 + $photo * 13) % 360;
        [$skyR, $skyG, $skyB] = $this->hsl($hue, 0.35, 0.78);
        [$groundR, $groundG, $groundB] = $this->hsl(($hue + 90) % 360, 0.30, 0.40);

        $horizon = (int) ($height * (0.55 + ($photo % 3) * 0.05));
        for ($y = 0; $y < $horizon; $y++) {
            $shade = 1 - $y / $horizon * 0.25;
            imageline($image, 0, $y, $width, $y, imagecolorallocate($image, (int) ($skyR * $shade), (int) ($skyG * $shade), (int) ($skyB * $shade)));
        }
        imagefilledrectangle($image, 0, $horizon, $width, $height, imagecolorallocate($image, $groundR, $groundG, $groundB));

        // Siluet bangunan sederhana (atap + badan).
        $body = imagecolorallocate($image, 245, 240, 232);
        $roof = imagecolorallocate($image, 120, 72, 48);
        $x = 300 + ($photo * 137) % 700;
        imagefilledrectangle($image, $x, $horizon - 260, $x + 420, $horizon + 40, $body);
        imagefilledpolygon($image, [$x - 40, $horizon - 260, $x + 210, $horizon - 420, $x + 460, $horizon - 260], $roof);

        $text = imagecolorallocate($image, 40, 40, 40);
        imagestring($image, 5, 40, $height - 50, "PasarAset - foto contoh {$photo}", $text);

        $path = sys_get_temp_dir().'/pasaraset-'.uniqid().'.jpg';
        imagejpeg($image, $path, 85);
        imagedestroy($image);

        return $path;
    }

    /** @return array{int, int, int} */
    private function hsl(int $h, float $s, float $l): array
    {
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        [$r, $g, $b] = match (intdiv($h, 60)) {
            0 => [$c, $x, 0], 1 => [$x, $c, 0], 2 => [0, $c, $x],
            3 => [0, $x, $c], 4 => [$x, 0, $c], default => [$c, 0, $x],
        };

        return [(int) (($r + $m) * 255), (int) (($g + $m) * 255), (int) (($b + $m) * 255)];
    }
}
