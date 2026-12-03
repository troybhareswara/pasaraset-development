<?php

namespace Database\Factories;

use App\Enums\AssetCategory;
use App\Enums\AssetCondition;
use App\Enums\BaliRegency;
use App\Enums\CarBodyType;
use App\Enums\FuelType;
use App\Enums\MotorcycleType;
use App\Enums\PropertyStatus;
use App\Enums\Transmission;
use App\Models\Asset;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Asset> Default: mobil. */
class AssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category' => AssetCategory::Car,
            'title' => 'Toyota Avanza '.fake()->unique()->numberBetween(1, 99999),
            'status' => PropertyStatus::Available,
            'price' => 185_000_000,
            'brand' => 'Toyota',
            'model' => 'Avanza',
            'variant' => '1.5 G',
            'year' => 2021,
            'color' => 'Putih',
            'condition' => AssetCondition::Used,
            'car_body' => CarBodyType::Mpv,
            'transmission' => Transmission::Cvt,
            'fuel' => FuelType::Gasoline,
            'engine_cc' => 1496,
            'mileage_km' => 42_000,
            'seats' => 7,
            'has_bpkb' => true,
            'stnk_active' => true,
            'plate_region' => 'DK – Bali',
            'features' => ['ac', 'power_window'],
            'regency' => BaliRegency::Denpasar,
            'area' => 'Renon',
            'description' => '<p>Mobil keluarga terawat, pemakaian pribadi.</p>',
        ];
    }

    public function motorcycle(): static
    {
        return $this->state([
            'category' => AssetCategory::Motorcycle,
            'title' => 'Honda Vario '.fake()->unique()->numberBetween(1, 99999),
            'price' => 21_000_000,
            'brand' => 'Honda', 'model' => 'Vario 160', 'variant' => 'ABS',
            'car_body' => null, 'motorcycle_type' => MotorcycleType::Scooter,
            'transmission' => Transmission::Matic, 'engine_cc' => 160, 'mileage_km' => 8_000, 'seats' => null,
        ]);
    }

    public function other(): static
    {
        return $this->state([
            'category' => AssetCategory::Other,
            'title' => 'Genset Diesel '.fake()->unique()->numberBetween(1, 99999),
            'price' => 35_000_000,
            'subcategory' => 'Peralatan usaha',
            'brand' => 'Yanmar', 'model' => null, 'variant' => null, 'year' => 2020, 'color' => null,
            'car_body' => null, 'transmission' => null, 'fuel' => null, 'engine_cc' => null, 'mileage_km' => null, 'seats' => null,
            'has_bpkb' => false, 'stnk_active' => false, 'plate_region' => null, 'features' => null,
            'specs' => ['Daya' => '10 kVA', 'Bahan bakar' => 'Solar'],
        ]);
    }

    public function draft(): static
    {
        return $this->state(['status' => PropertyStatus::Draft]);
    }
}
