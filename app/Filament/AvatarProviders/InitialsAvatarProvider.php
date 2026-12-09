<?php

namespace App\Filament\AvatarProviders;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Avatar inisial (mis. "OP") sebagai SVG data URI: lingkaran charcoal, huruf emas (redesign Figma).
 * Menggantikan ui-avatars.com bawaan Filament agar panel tidak memanggil layanan luar.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model $record): string
    {
        $name = Filament::getNameForDefaultAvatar($record);

        return self::url(self::initials($name));
    }

    public static function initials(string $name): string
    {
        return Str::of($name)
            ->trim()
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))
            ->implode('') ?: 'PA';
    }

    public static function url(string $initials): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 36">'
            .'<circle cx="18" cy="18" r="17.5" fill="#110D03" stroke="#C8A149" stroke-opacity=".6"/>'
            .'<text x="18" y="22.2" text-anchor="middle" font-family="Montserrat, Arial, sans-serif" font-size="12" font-weight="600" fill="#F8E9A6">'
            .e($initials).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
