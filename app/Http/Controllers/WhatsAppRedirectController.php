<?php

namespace App\Http\Controllers;

use App\Contracts\Listing;
use App\Enums\AssetCategory;
use App\Enums\PropertyStatus;
use App\Models\Asset;
use App\Models\Property;
use App\Support\WhatsApp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

class WhatsAppRedirectController extends Controller
{
    /** Properti: hitung klik WhatsApp lalu arahkan ke wa.me dengan pesan otomatis (§5). */
    public function __invoke(Property $property): RedirectResponse
    {
        return $this->redirect($property);
    }

    /** Aset (/mobil/{slug}/whatsapp, dst.) — kategori di URL harus cocok. */
    public function asset(string $category, Asset $asset): RedirectResponse
    {
        abort_unless($asset->category === AssetCategory::fromSlug($category), 404);

        return $this->redirect($asset);
    }

    private function redirect(Listing&Model $listing): RedirectResponse
    {
        abort_if($listing->status === PropertyStatus::Draft, 404);

        // increment() langsung di DB, tidak menyentuh updated_at atau model event.
        $listing::whereKey($listing->getKey())->increment('whatsapp_clicks');

        return redirect()->away(WhatsApp::link($listing, is_numeric($contact = request()->query('kontak')) ? (int) $contact : 0))->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
