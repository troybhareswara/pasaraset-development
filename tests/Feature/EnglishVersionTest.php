<?php

use App\Models\Asset;
use App\Models\Property;
use App\Support\Settings;

it('serves every public page under /en with lang="en"', function () {
    $property = Property::factory()->create();
    $car = Asset::factory()->create();

    foreach (['/en', '/en/properti', "/en/properti/{$property->slug}", '/en/mobil', "/en/mobil/{$car->slug}", '/en/tentang'] as $path) {
        $this->get($path)->assertOk()->assertSee('<html lang="en"', false);
    }
    $this->get('/')->assertOk()->assertSee('<html lang="id"', false);
});

it('renders English interface text and keeps Indonesian text on the default URL', function () {
    $this->get('/en/properti')->assertSee(['Properties', 'Sort by'])->assertDontSee('Urutkan');
    $this->get('/properti')->assertSee('Urutkan')->assertDontSee('Sort by');
});

it('links the language switch to the same page with the query kept', function () {
    $this->get('/properti?jenis=villa&urut=termurah')
        ->assertSee('href="'.url('/en/properti').'?jenis=villa&amp;urut=termurah"', false);

    $this->get('/en/properti?jenis=villa')
        ->assertSee('href="'.url('/properti').'?jenis=villa"', false)
        ->assertSee('aria-current="true"', false);
});

it('emits hreflang alternates without the query string', function () {
    $property = Property::factory()->create();

    $this->get("/properti/{$property->slug}?x=1")
        ->assertSee('<link rel="alternate" hreflang="id" href="'.url("/properti/{$property->slug}").'">', false)
        ->assertSee('<link rel="alternate" hreflang="en" href="'.url("/en/properti/{$property->slug}").'">', false)
        ->assertSee('<link rel="alternate" hreflang="x-default" href="'.url("/properti/{$property->slug}").'">', false);
});

it('lists both language versions in the sitemap', function () {
    $property = Property::factory()->create();

    $this->get('/sitemap.xml')->assertOk()
        ->assertSee([url('/'), url('/en'), url('/en/tentang'), url("/properti/{$property->slug}"), url("/en/properti/{$property->slug}")], false);
});

it('shows the English title and description only when filled, otherwise Indonesian', function () {
    $translated = Property::factory()->create(['title' => 'Villa Tepi Tebing', 'title_en' => 'Cliffside Villa', 'description' => '<p>Deskripsi lama.</p>', 'description_en' => '<p>English text.</p><script>alert(1)</script>']);
    $plain = Property::factory()->create(['title' => 'Tanah Kosong Ubud']);

    $this->get("/en/properti/{$translated->slug}")->assertSee(['Cliffside Villa', 'English text.'], false)->assertDontSee('Villa Tepi Tebing')->assertDontSee('<script>alert(1)', false);
    $this->get("/properti/{$translated->slug}")->assertSee('Villa Tepi Tebing')->assertDontSee('Cliffside Villa');
    $this->get("/en/properti/{$plain->slug}")->assertSee('Tanah Kosong Ubud');
    expect($translated->hasEnglish())->toBeTrue()->and($plain->hasEnglish())->toBeFalse();
});

it('uses the English SEO fields on the English detail page', function () {
    $car = Asset::factory()->create(['meta_title' => 'Judul SEO', 'meta_title_en' => 'English SEO title']);

    $this->get("/en/mobil/{$car->slug}")->assertSee('<title>English SEO title</title>', false);
    $this->get("/mobil/{$car->slug}")->assertSee('<title>Judul SEO</title>', false);
});

it('falls back to the Indonesian site texts when the English version is blank', function () {
    Settings::set(['tagline' => 'Aset pilihan', 'tagline_en' => 'Selected assets']);
    app()->setLocale('en');
    expect(Settings::text('tagline'))->toBe('Selected assets');

    Settings::set(['tagline_en' => '']);
    expect(Settings::text('tagline'))->toBe('Aset pilihan');

    app()->setLocale('id');
    expect(Settings::text('tagline'))->toBe('Aset pilihan');
});

it('keeps WhatsApp messages Indonesian and marks English visitors with (EN)', function () {
    Settings::set(['whatsapp_contacts' => [['label' => 'Admin', 'number' => '081234567890']]]);
    $property = Property::factory()->create();

    $this->get("/en/properti/{$property->slug}")->assertSee('bahasa=en', false);

    $this->get(route('properties.whatsapp', [$property, 'bahasa' => 'en']))
        ->assertRedirectContains(rawurlencode("({$property->code}). ").'')
        ->assertRedirectContains(rawurlencode(' (EN)'));
    $this->get(route('properties.whatsapp', $property))->assertRedirectContains('wa.me/')->assertRedirectContains(rawurlencode($property->code));
    expect($this->get(route('properties.whatsapp', $property))->headers->get('Location'))->not->toContain(rawurlencode('(EN)'));
});

it('shows the are note only on the English property page', function () {
    $land = Property::factory()->create();

    $this->get("/en/properti/{$land->slug}")->assertSee('1 are = 100 m²');
    $this->get("/properti/{$land->slug}")->assertDontSee('1 are = 100 m²');
});
