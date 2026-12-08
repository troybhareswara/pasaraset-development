<?php

use App\Filament\Pages\ManageSettings;
use App\Models\Property;
use App\Models\Setting;
use App\Models\User;
use App\Support\Settings;
use App\Support\WhatsApp;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function twoContacts(): void
{
    Settings::set(['whatsapp_contacts' => [['label' => 'Bli Made · Owner', 'number' => '081234567890'], ['label' => 'Admin', 'number' => '+62 811-9999-000']]]);
}

it('redirects to the contact chosen by index and counts the click', function () {
    twoContacts();
    $property = Property::factory()->create();

    $this->get($property->whatsappUrl())->assertRedirectContains('wa.me/6281234567890?text=');
    $this->get($property->whatsappUrl(1))->assertRedirectContains('wa.me/628119999000?text=')->assertRedirectContains(rawurlencode($property->code));
    expect($property->fresh()->whatsapp_clicks)->toBe(2);
});

it('falls back to the first contact when the index is invalid', function (string $query) {
    twoContacts();
    $property = Property::factory()->create();

    $this->get(route('properties.whatsapp', $property).$query)->assertRedirectContains('wa.me/6281234567890?text=');
})->with(['?kontak=9', '?kontak=-1', '?kontak=abc', '?kontak[]=1']);

it('keeps the contact and the English marker together', function () {
    twoContacts();
    $property = Property::factory()->create();

    $this->get(route('properties.whatsapp', [$property, 'kontak' => 1, 'bahasa' => 'en']))
        ->assertRedirectContains('wa.me/628119999000')->assertRedirectContains(rawurlencode(' (EN)'));
});

it('opens the contact picker only when there are two contacts', function () {
    twoContacts();
    $property = Property::factory()->create();

    $this->get($property->url())->assertSee(['Pilih kontak WhatsApp', 'Bli Made · Owner', '+62 812 ••••• 890', '+62 811 •••• 000'], false);

    Settings::set(['whatsapp_contacts' => [['label' => 'Admin', 'number' => '081234567890']]]);
    $this->get($property->url())->assertDontSee('Pilih kontak WhatsApp')->assertSee($property->whatsappUrl(), false);
});

it('works with no contact configured', function () {
    $property = Property::factory()->create();

    expect(WhatsApp::contacts())->toBe([]);
    $this->get($property->url())->assertOk();
    $this->get('/')->assertOk();
});

it('lists every contact in the footer and on the about page', function () {
    twoContacts();

    $this->get('/tentang')->assertSee(['Bli Made · Owner +6281234567890', 'Admin +628119999000']);
});

it('moves the old single number to the first contact named Admin', function () {
    Setting::create(['key' => 'whatsapp_number', 'value' => '6281234567890']);

    (require collect(glob(database_path('migrations/*_convert_whatsapp_number_to_contacts.php')))->first())->up();

    expect(WhatsApp::contacts())->toBe([['label' => 'Admin', 'number' => '6281234567890']])
        ->and(DB::table('settings')->where('key', 'whatsapp_number')->exists())->toBeFalse();
});

describe('admin', function () {
    beforeEach(function () {
        config(['app.admin.email' => 'owner@pasaraset.test']);
        $this->actingAs(User::factory()->create(['email' => 'owner@pasaraset.test']));
    });

    it('requires at least one contact and accepts up to two', function () {
        Livewire::test(ManageSettings::class)
            ->fillForm(['whatsapp_contacts' => []])
            ->call('save')
            ->assertHasFormErrors(['whatsapp_contacts']);

        Livewire::test(ManageSettings::class)
            ->fillForm(['whatsapp_contacts' => [['label' => 'Admin', 'number' => '081234567890'], ['label' => 'Owner', 'number' => '081311112222']]])
            ->call('save')
            ->assertHasNoFormErrors();
        expect(WhatsApp::contacts())->toHaveCount(2);

        Livewire::test(ManageSettings::class)
            ->fillForm(['whatsapp_contacts' => [
                ['label' => 'A', 'number' => '081234567890'], ['label' => 'B', 'number' => '081311112222'], ['label' => 'C', 'number' => '081322223333'],
            ]])
            ->call('save')
            ->assertHasFormErrors(['whatsapp_contacts']);
    });

    it('validates label and number of each contact', function () {
        Livewire::test(ManageSettings::class)
            ->fillForm(['whatsapp_contacts' => [['label' => '', 'number' => '12345']]])
            ->call('save')
            ->assertHasFormErrors(['whatsapp_contacts.0.label' => 'required', 'whatsapp_contacts.0.number' => 'regex']);
    });
});
