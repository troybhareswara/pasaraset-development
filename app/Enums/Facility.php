<?php

namespace App\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum Facility: string implements HasIcon, HasLabel
{
    case SwimmingPool = 'swimming_pool';
    case Garden = 'garden';
    case Carport = 'carport';
    case Garage = 'garage';
    case AirConditioning = 'air_conditioning';
    case WaterHeater = 'water_heater';
    case Kitchen = 'kitchen';
    case Security = 'security_24h';
    case Electricity = 'electricity';
    case WaterSupply = 'water_supply';
    case Internet = 'internet';
    case OceanView = 'ocean_view';
    case RiceFieldView = 'rice_field_view';
    case MountainView = 'mountain_view';
    case NearBeach = 'near_beach';
    case CarAccess = 'car_access';

    public function getLabel(): string
    {
        return match ($this) {
            self::SwimmingPool => 'Kolam renang',
            self::Garden => 'Taman',
            self::Carport => 'Carport',
            self::Garage => 'Garasi',
            self::AirConditioning => 'AC',
            self::WaterHeater => 'Water heater',
            self::Kitchen => 'Dapur',
            self::Security => 'Keamanan 24 jam',
            self::Electricity => 'Listrik PLN',
            self::WaterSupply => 'Air PDAM/sumur',
            self::Internet => 'Internet',
            self::OceanView => 'View laut',
            self::RiceFieldView => 'View sawah',
            self::MountainView => 'View gunung/hutan',
            self::NearBeach => 'Dekat pantai',
            self::CarAccess => 'Akses jalan mobil',
        };
    }

    // Heroicons tidak punya ikon spesifik properti; dipilih yang paling mendekati.
    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::SwimmingPool => Heroicon::OutlinedLifebuoy,
            self::Garden => Heroicon::OutlinedSparkles,
            self::Carport, self::CarAccess => Heroicon::OutlinedTruck,
            self::Garage => Heroicon::OutlinedHomeModern,
            self::AirConditioning => Heroicon::OutlinedCloud,
            self::WaterHeater => Heroicon::OutlinedFire,
            self::Kitchen => Heroicon::OutlinedCake,
            self::Security => Heroicon::OutlinedShieldCheck,
            self::Electricity => Heroicon::OutlinedBolt,
            self::WaterSupply => Heroicon::OutlinedBeaker,
            self::Internet => Heroicon::OutlinedWifi,
            self::OceanView => Heroicon::OutlinedGlobeAsiaAustralia,
            self::RiceFieldView => Heroicon::OutlinedSquares2x2,
            self::MountainView => Heroicon::OutlinedSun,
            self::NearBeach => Heroicon::OutlinedMapPin,
        };
    }
}
