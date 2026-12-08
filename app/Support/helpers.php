<?php

use Illuminate\Support\Facades\Route;

if (! function_exists('localized_route')) {
    /**
     * URL halaman publik menurut bahasa aktif (atau $locale): Indonesia memakai nama route asli,
     * English memakai "en.{nama}" (awalan URL /en). Route tanpa versi English (WhatsApp, sitemap) tetap sama.
     */
    function localized_route(string $name, mixed $parameters = [], bool $absolute = true, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $english = 'en.'.$name;

        return route($locale === 'en' && Route::has($english) ? $english : $name, $parameters, $absolute);
    }
}

if (! function_exists('alternate_url')) {
    /**
     * Halaman yang sedang dibuka, dalam bahasa lain: route + parameter + (opsional) query string filter. hreflang memakai tanpa query.
     * Null bila halaman ini tidak punya padanan (mis. 404).
     */
    function alternate_url(string $locale, bool $withQuery = true): ?string
    {
        $route = request()->route();
        $name = $route?->getName();
        if (! $name) {
            return null;
        }

        $base = str_starts_with($name, 'en.') ? substr($name, 3) : $name;
        $target = $locale === 'en' ? 'en.'.$base : $base;
        if (! Route::has($target)) {
            return null;
        }

        return route($target, $route->parameters() + ($withQuery ? request()->query() : []));
    }
}
