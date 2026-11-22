<?php

namespace Database\Factories;

use App\Enums\BaliRegency;
use App\Enums\Certificate;
use App\Enums\ListingType;
use App\Enums\PriceUnit;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Property> */
class PropertyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'Rumah '.fake()->unique()->numberBetween(1, 99999).' di Sanur',
            'listing_type' => ListingType::Sale,
            'property_type' => PropertyType::House,
            'status' => PropertyStatus::Available,
            'price' => 2_000_000_000,
            'price_unit' => PriceUnit::Total,
            'land_area' => 200,
            'building_area' => 150,
            'bedrooms' => 3,
            'bathrooms' => 2,
            'certificate' => Certificate::Shm,
            'regency' => BaliRegency::Denpasar,
            'area' => 'Sanur',
            'description' => '<p>Rumah nyaman dekat pantai.</p>',
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => PropertyStatus::Draft]);
    }
}
