<?php

namespace App\Http\Controllers;

// Diimplementasikan di Fase 4.
class PageController extends Controller
{
    public function about(): never
    {
        abort(404);
    }
}
