<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

trait CountsViews
{
    /** views_count++ maks. sekali per sesi per listing, bot tidak dihitung (§5). */
    private function countView(Request $request, Model $listing): void
    {
        if (Str::contains(strtolower((string) $request->userAgent()), ['bot', 'crawl', 'spider', 'slurp', 'facebookexternalhit', 'whatsapp', 'preview'])) {
            return;
        }

        $key = 'viewed_'.$listing->getTable();
        $viewed = $request->session()->get($key, []);
        if (in_array($listing->getKey(), $viewed, true)) {
            return;
        }

        $listing->increment('views_count');
        $request->session()->put($key, [...$viewed, $listing->getKey()]);
    }
}
