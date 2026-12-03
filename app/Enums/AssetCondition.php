<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AssetCondition: string implements HasLabel
{
    use HasPublicSlug;

    case New = 'new';
    case LikeNew = 'like_new';
    case Used = 'used';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Baru',
            self::LikeNew => 'Bekas seperti baru',
            self::Used => 'Bekas',
        };
    }

    public function slug(): string
    {
        return match ($this) {
            self::New => 'baru',
            self::LikeNew => 'seperti-baru',
            self::Used => 'bekas',
        };
    }

    /** Kendaraan hanya Baru/Bekas; "seperti baru" untuk aset lainnya. */
    public static function forCategory(AssetCategory $category): array
    {
        return $category->isVehicle() ? [self::New, self::Used] : self::cases();
    }
}
