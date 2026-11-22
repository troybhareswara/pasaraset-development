<?php

namespace App\Http\Controllers;

use App\Models\Property;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $properties = Property::public()->get(['slug', 'updated_at']);

        return response()
            ->view('sitemap', compact('properties'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
