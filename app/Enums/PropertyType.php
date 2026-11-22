<?php

namespace App\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum PropertyType: string implements HasIcon, HasLabel
{
    use HasPublicSlug;

    case Land = 'land';
    case House = 'house';
    case Villa = 'villa';
    case Shophouse = 'shophouse';
    case Apartment = 'apartment';
    case Warehouse = 'warehouse';
    case Commercial = 'commercial';

    public function getLabel(): string
    {
        return match ($this) {
            self::Land => 'Tanah',
            self::House => 'Rumah',
            self::Villa => 'Villa',
            self::Shophouse => 'Ruko',
            self::Apartment => 'Apartemen',
            self::Warehouse => 'Gudang',
            self::Commercial => 'Ruang Usaha',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Land => Heroicon::OutlinedMap,
            self::House => Heroicon::OutlinedHome,
            self::Villa => Heroicon::OutlinedHomeModern,
            self::Shophouse => Heroicon::OutlinedBuildingStorefront,
            self::Apartment => Heroicon::OutlinedBuildingOffice2,
            self::Warehouse => Heroicon::OutlinedArchiveBox,
            self::Commercial => Heroicon::OutlinedBuildingOffice,
        };
    }

    /**
     * Aturan field per jenis properti (§4.4): 'required', 'optional', atau tidak ada = disembunyikan.
     * Dipakai form admin (tampil/wajib) dan halaman detail (hanya field relevan).
     */
    private const FIELD_RULES = [
        'land_area' => ['land' => 'required', 'house' => 'required', 'villa' => 'required', 'shophouse' => 'required', 'warehouse' => 'optional', 'commercial' => 'optional'],
        'building_area' => ['house' => 'required', 'villa' => 'required', 'shophouse' => 'required', 'apartment' => 'required', 'warehouse' => 'required', 'commercial' => 'required'],
        'bedrooms' => ['house' => 'required', 'villa' => 'required', 'shophouse' => 'optional', 'apartment' => 'required'],
        'bathrooms' => ['house' => 'required', 'villa' => 'required', 'shophouse' => 'optional', 'apartment' => 'required'],
        'floors' => ['house' => 'optional', 'villa' => 'optional', 'shophouse' => 'optional', 'apartment' => 'optional', 'warehouse' => 'optional', 'commercial' => 'optional'],
        'frontage' => ['land' => 'optional', 'house' => 'optional', 'villa' => 'optional', 'shophouse' => 'optional', 'warehouse' => 'optional', 'commercial' => 'optional'],
        'road_access' => ['land' => 'optional', 'house' => 'optional', 'villa' => 'optional', 'shophouse' => 'optional', 'warehouse' => 'optional', 'commercial' => 'optional'],
        'zoning' => ['land' => 'optional', 'warehouse' => 'optional', 'commercial' => 'optional'],
        'furnishing' => ['house' => 'optional', 'villa' => 'optional', 'apartment' => 'optional'],
    ];

    public function hasField(string $field): bool
    {
        return isset(self::FIELD_RULES[$field][$this->value]);
    }

    public function requiresField(string $field): bool
    {
        return (self::FIELD_RULES[$field][$this->value] ?? null) === 'required';
    }

    public function slug(): string
    {
        return match ($this) {
            self::Commercial => 'ruang-usaha',
            default => strtolower($this->getLabel()),
        };
    }
}
