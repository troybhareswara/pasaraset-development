<?php

use App\Enums\BaliRegency;
use App\Enums\Certificate;
use App\Enums\ListingType;
use App\Enums\PriceUnit;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\Properties\Pages\CreateProperty;
use App\Filament\Resources\Properties\Pages\ListProperties;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TopListings;
use App\Models\Property;
use App\Models\User;
use App\Support\Settings;
use App\Support\WhatsApp;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    config(['app.admin.email' => 'owner@pasaraset.test']);
    $this->admin = User::factory()->create(['email' => 'owner@pasaraset.test']);
});

/** Data form minimal yang valid untuk listing Tanah dijual. */
function validLandForm(array $overrides = []): array
{
    return array_merge([
        'title' => 'Tanah di Canggu',
        'slug' => 'tanah-di-canggu',
        'listing_type' => ListingType::Sale->value,
        'property_type' => PropertyType::Land->value,
        'status' => PropertyStatus::Available->value,
        'price' => '950000000',
        'price_unit' => PriceUnit::PerAre->value,
        'regency' => BaliRegency::Badung->value,
        'area' => 'Canggu',
        'land_area' => 500,
        'description' => '<p>Tanah datar.</p>',
    ], $overrides);
}

it('redirects guests to the admin login', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('forbids users other than ADMIN_EMAIL', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
});

it('lets the admin open the dashboard, property list, create form and settings', function () {
    Property::factory()->create();
    $this->actingAs($this->admin);

    $this->get('/admin')->assertOk()->assertSee(['Dasbor', 'Properti', 'Pengaturan Situs']);
    Livewire::test(StatsOverview::class)->assertSee(['Listing tersedia', 'Klik WhatsApp']);
    Livewire::test(TopListings::class)->assertSee(['Properti paling banyak dilihat', 'Mobil, motor & aset lain paling dilihat']);
    $this->get('/admin/properti')->assertOk();
    $this->get('/admin/properti/create')->assertOk()->assertSee(['Publikasi', 'Bagian formulir']);
    $this->get('/admin/aset?tab=car')->assertOk();
    $this->get('/admin/aset/create?kategori=car')->assertOk();
    $this->get('/admin/pengaturan')->assertOk();
});

it('shows the redesigned login page to guests', function () {
    $this->get('/admin/login')->assertOk()->assertSee(['Masuk ke panel admin', 'Kembali ke website']);
});

it('creates a property with valid data', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateProperty::class)
        ->fillForm(validLandForm())
        ->call('create')
        ->assertHasNoFormErrors();

    $property = Property::sole();
    expect($property->code)->toBe('PA-0001')
        ->and($property->price)->toBe(950_000_000)
        ->and($property->published_at)->not->toBeNull();
});

it('rejects a price unit that does not match the listing type', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateProperty::class)
        ->fillForm(validLandForm(['price_unit' => PriceUnit::PerMonth->value]))
        ->call('create')
        ->assertHasFormErrors(['price_unit']);

    expect(Property::count())->toBe(0);
});

it('requires lease years for leasehold certificates', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateProperty::class)
        ->fillForm(validLandForm(['certificate' => Certificate::Leasehold->value, 'lease_years' => null]))
        ->call('create')
        ->assertHasFormErrors(['lease_years' => 'required']);
});

it('requires type-specific fields', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateProperty::class)
        ->fillForm(validLandForm(['property_type' => PropertyType::House->value, 'price_unit' => PriceUnit::Total->value]))
        ->call('create')
        ->assertHasFormErrors(['building_area' => 'required', 'bedrooms' => 'required', 'bathrooms' => 'required']);
});

it('saves site settings, normalizes the WhatsApp contacts and clears the cache', function () {
    $this->actingAs($this->admin);
    Settings::all(); // isi cache dulu

    Livewire::test(ManageSettings::class)
        ->fillForm(['site_name' => 'PasarAset Bali', 'whatsapp_contacts' => [['label' => 'Admin', 'number' => '0812 3456 7890']]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Settings::get('site_name'))->toBe('PasarAset Bali')
        ->and(WhatsApp::contacts())->toBe([['label' => 'Admin', 'number' => '6281234567890']]);
});

it('opens the edit form of an existing property', function () {
    $property = Property::factory()->create();

    $this->actingAs($this->admin)->get("/admin/properti/{$property->id}/edit")->assertOk();
});

it('duplicates a property as a draft without photos', function () {
    $property = Property::factory()->create(['title' => 'Villa Ubud', 'views_count' => 0]);
    $this->actingAs($this->admin);

    Livewire::test(ListProperties::class)
        ->callAction(TestAction::make('replicate')->table($property));

    $copy = Property::whereKeyNot($property->id)->sole();
    expect($copy->title)->toBe('Villa Ubud (salinan)')
        ->and($copy->status)->toBe(PropertyStatus::Draft)
        ->and($copy->code)->toBe('PA-0002')
        ->and($copy->slug)->toBe('villa-ubud-salinan');
});
