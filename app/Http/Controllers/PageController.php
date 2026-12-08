<?php

namespace App\Http\Controllers;

use App\Support\Settings;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        // Teks biasa dari Pengaturan Situs; paragraf dipisah baris kosong (di-escape di view).
        $paragraphs = preg_split('/\R{2,}/', trim((string) Settings::text('about_content')), flags: PREG_SPLIT_NO_EMPTY);

        return view('pages.about', compact('paragraphs'));
    }
}
