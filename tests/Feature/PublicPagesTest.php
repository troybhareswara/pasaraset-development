<?php

use App\Enums\BaliRegency;
use App\Enums\ListingType;
use App\Enums\PriceUnit;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Models\Asset;
use App\Models\Property;
use App\Support\Settings;

it('renders all public pages', function () {
    $property = Property::factory()->create();

    $this->get('/')->assertOk()->assertSee($property->title);
    $this->get('/properti')->assertOk()->assertSee($property->title);
    $this->get("/properti/{$property->slug}")->assertOk()->assertSee([$property->title, $property->code]);
    $this->get('/tentang')->assertOk();
    $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
});

it('shows home category tiles and regions only for active listings', function () {
    Property::factory()->create(['property_type' => PropertyType::Villa, 'regency' => BaliRegency::Gianyar, 'status' => PropertyStatus::Available]);
    Property::factory()->create(['property_type' => PropertyType::Warehouse, 'regency' => BaliRegency::Buleleng, 'status' => PropertyStatus::Sold]);
    Asset::factory()->create(['status' => PropertyStatus::Available]); // 1 mobil aktif
    Asset::factory()->motorcycle()->create(['status' => PropertyStatus::Sold]); // motor: tidak aktif

    $this->get('/')->assertOk()
        ->assertSee(['Jelajahi aset', 'Properti', 'Mobil', '1 listing', 'Gianyar'])
        ->assertSee([route('assets.index', 'mobil').'"', 'name="tipe"', 'name="kabupaten"', 'name="jenis"', 'name="harga_max"', 'name="merek"'], false)
        ->assertDontSee(['kabupaten=buleleng', 'href="'.route('assets.index', 'motor').'"\n'], false);
});

it('keeps sold and rented listings off the home feeds but in the catalog', function () {
    Property::factory()->create(['title' => 'Villa Sorotan Laku', 'is_featured' => true, 'status' => PropertyStatus::Sold]);
    Property::factory()->create(['title' => 'Rumah Masih Dijual', 'status' => PropertyStatus::Available]);

    $this->get('/')->assertOk()->assertSee('Rumah Masih Dijual')->assertDontSee('Villa Sorotan Laku');
    $this->get('/properti')->assertOk()->assertSee('Villa Sorotan Laku');
});

it('renders the branded 404 page', function () {
    $this->get('/properti/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ada');
});

it('hides draft and deleted listings everywhere', function () {
    $draft = Property::factory()->draft()->create(['title' => 'Listing Draf Rahasia']);
    $deleted = Property::factory()->create(['title' => 'Listing Terhapus']);
    $deleted->delete();

    $this->get("/properti/{$draft->slug}")->assertNotFound();
    $this->get("/properti/{$draft->slug}/whatsapp")->assertNotFound();
    $this->get("/properti/{$deleted->slug}")->assertNotFound();

    foreach (['/', '/properti', '/sitemap.xml'] as $url) {
        $this->get($url)->assertDontSee('Listing Draf Rahasia')->assertDontSee($draft->slug)->assertDontSee('Listing Terhapus');
    }
});

it('filters the catalog by type, kind and regency', function () {
    Property::factory()->create(['title' => 'Tanah Badung', 'property_type' => PropertyType::Land, 'regency' => BaliRegency::Badung, 'price_unit' => PriceUnit::Total]);
    Property::factory()->create(['title' => 'Rumah Badung', 'regency' => BaliRegency::Badung]);
    Property::factory()->create(['title' => 'Villa Sewa Gianyar', 'listing_type' => ListingType::Rent, 'property_type' => PropertyType::Villa, 'regency' => BaliRegency::Gianyar, 'price_unit' => PriceUnit::PerYear]);

    $this->get('/properti?tipe=jual&jenis=tanah&kabupaten=badung')
        ->assertSee(['Tanah dijual di Badung', 'Tanah Badung'])
        ->assertDontSee(['Rumah Badung', 'Villa Sewa Gianyar']);

    $this->get('/properti?tipe=sewa')->assertSee('Villa Sewa Gianyar')->assertDontSee('Rumah Badung');
    $this->get('/properti?jenis=ruang-usaha')->assertSee('Belum ada properti yang cocok');
});

it('filters and sorts by effective price (per are counts the total land price)', function () {
    // 950 jt/are × 5 are = 4,75 M efektif
    Property::factory()->create(['title' => 'Tanah Per Are', 'property_type' => PropertyType::Land, 'price' => 950_000_000, 'price_unit' => PriceUnit::PerAre, 'land_area' => 500]);
    Property::factory()->create(['title' => 'Rumah Dua Miliar', 'price' => 2_000_000_000]);
    Property::factory()->create(['title' => 'Rumah Enam Miliar', 'price' => 6_000_000_000]);

    $this->get('/properti?harga_max=2000000000')->assertSee('Rumah Dua Miliar')->assertDontSee(['Tanah Per Are', 'Rumah Enam Miliar']);
    $this->get('/properti?harga_min=4000000000&harga_max=5000000000')->assertSee('Tanah Per Are')->assertDontSee('Rumah Dua Miliar');
    $this->get('/properti?urut=termurah')->assertSeeInOrder(['Rumah Dua Miliar', 'Tanah Per Are', 'Rumah Enam Miliar']);
    $this->get('/properti?urut=termahal')->assertSeeInOrder(['Rumah Enam Miliar', 'Tanah Per Are', 'Rumah Dua Miliar']);
});

it('searches by keyword and lists sold listings last', function () {
    Property::factory()->create(['title' => 'Rumah Terjual', 'status' => PropertyStatus::Sold, 'area' => 'Sanur']);
    Property::factory()->create(['title' => 'Rumah Tersedia', 'area' => 'Sanur']);
    Property::factory()->create(['title' => 'Villa Ubud', 'area' => 'Ubud']);

    $this->get('/properti?q=sanur')->assertSeeInOrder(['Rumah Tersedia', 'Rumah Terjual'])->assertDontSee('Villa Ubud');
});

it('counts WhatsApp clicks and redirects to wa.me with the listing code', function () {
    Settings::set(['whatsapp_contacts' => [['label' => 'Admin', 'number' => '6281234567890']]]);
    $property = Property::factory()->create();

    $response = $this->get("/properti/{$property->slug}/whatsapp");

    $response->assertRedirect()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($response->headers->get('Location'))
        ->toStartWith('https://wa.me/6281234567890?text=')
        ->toContain(rawurlencode($property->code))
        ->and($property->fresh()->whatsapp_clicks)->toBe(1);
});

it('counts a view once per session and ignores bots', function () {
    $property = Property::factory()->create();

    $this->get("/properti/{$property->slug}");
    $this->get("/properti/{$property->slug}");
    expect($property->fresh()->views_count)->toBe(1);

    $this->flushSession();
    $this->withHeader('User-Agent', 'Googlebot/2.1')->get("/properti/{$property->slug}");
    expect($property->fresh()->views_count)->toBe(1);
});

it('sanitizes the description on the detail page', function () {
    $property = Property::factory()->create(['description' => '<p>Aman</p><script>alert("x")</script><img src=x onerror=alert(1)>']);

    $this->get("/properti/{$property->slug}")
        ->assertSee('<p>Aman</p>', false)
        ->assertDontSee('alert("x")', false)
        ->assertDontSee('onerror', false);
});

it('shows only type-relevant specs', function () {
    $land = Property::factory()->create(['property_type' => PropertyType::Land, 'bedrooms' => 9, 'land_area' => 500]);

    $this->get("/properti/{$land->slug}")->assertSee('500 m² (5 are)')->assertDontSee('Kamar tidur');
});
