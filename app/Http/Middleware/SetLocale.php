<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bahasa dari awalan URL: /en/... = English, selainnya Indonesia (default, tanpa awalan).
 * Panel admin (/admin, /livewire) otomatis tetap Indonesia.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($request->is('en', 'en/*') ? 'en' : 'id');

        return $next($request);
    }
}
