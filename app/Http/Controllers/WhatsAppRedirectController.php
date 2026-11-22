<?php

namespace App\Http\Controllers;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;

class WhatsAppRedirectController extends Controller
{
    /** Hitung klik WhatsApp lalu arahkan ke wa.me dengan pesan otomatis (§5). */
    public function __invoke(Property $property): RedirectResponse
    {
        abort_if($property->status === PropertyStatus::Draft, 404);

        // increment() langsung di DB, tidak menyentuh updated_at atau model event.
        Property::whereKey($property->id)->increment('whatsapp_clicks');

        return redirect()->away(WhatsApp::link($property))->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
