<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Property;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $properties = Property::public()->get(['slug', 'updated_at']);
        $assets = Asset::public()->get(['slug', 'category', 'updated_at']);

        return response()
            ->view('sitemap', compact('properties', 'assets'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
