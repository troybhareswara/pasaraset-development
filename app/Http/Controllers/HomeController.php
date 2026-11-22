<?php

namespace App\Http\Controllers;

// Diimplementasikan di Fase 4.
class HomeController extends Controller
{
    public function __invoke(): never
    {
        abort(404);
    }
}
