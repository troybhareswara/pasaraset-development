<?php

namespace App\Http\Controllers;

// Diimplementasikan di Fase 4.
class WhatsAppRedirectController extends Controller
{
    public function __invoke(): never
    {
        abort(404);
    }
}
