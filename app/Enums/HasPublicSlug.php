<?php

namespace App\Enums;

/**
 * Enum yang punya slug Indonesia untuk URL filter publik (mis. ?jenis=ruang-usaha).
 */
trait HasPublicSlug
{
    abstract public function slug(): string;

    public static function fromSlug(?string $slug): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->slug() === $slug) {
                return $case;
            }
        }

        return null;
    }
}
