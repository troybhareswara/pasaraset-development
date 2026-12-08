<?php

use App\Models\Asset;
use App\Models\Property;

it('fills "similar" up to 3 with the latest listings from any category', function () {
    $property = Property::factory()->create();
    $other = Property::factory()->create(['regency' => 'tabanan', 'property_type' => 'land', 'title' => 'Tanah Lain Tabanan']);
    $car = Asset::factory()->create(['title' => 'Mobil Pengisi']);
    Asset::factory()->draft()->create(['title' => 'Mobil Draf Tersembunyi']);

    $html = $this->get($property->url())->assertOk()->getContent();

    expect(substr_count($html, 'group relative flex h-full flex-col'))->toBe(2)
        ->and($html)->toContain('Mobil Pengisi')->not->toContain('Mobil Draf Tersembunyi')->not->toContain($property->title.'</h3>');
});

it('hides the similar section when there is nothing else to show', function () {
    $this->get(Property::factory()->create()->url())->assertOk()->assertDontSee('Properti serupa');
});

it('does not repeat listings already in similar and never shows the current one', function () {
    $property = Property::factory()->create();
    Property::factory()->count(3)->create();

    $html = $this->get($property->url())->getContent();
    preg_match_all('/group relative flex h-full flex-col/', $html, $m);

    expect($m[0])->toHaveCount(3);
});

it('shows a single back link to the category on phones and the full trail on larger screens', function () {
    $car = Asset::factory()->create(['brand' => 'Toyota']);

    $this->get($car->url())
        ->assertSee('sm:hidden', false)
        ->assertSee('hidden sm:flex', false)
        ->assertSeeInOrder(['Mobil', 'Toyota']);
});

it('darkens the embedded map and drops the decorative gold square from the price panel', function () {
    $html = $this->get(Property::factory()->create()->url())->getContent();

    expect($html)->toContain('map-dark')->not->toContain('size-2 bg-gold-500');
});

it('keeps home section headings without subtitle paragraphs and cards without big numerals', function () {
    Property::factory()->create();

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('text-7xl')
        ->and($html)->not->toMatch('/<h2 id="(kategori|pilihan|terbaru|wilayah)"[^>]*>[^<]*<\/h2>\s*<p/');
});

it('lists at most 3 specs on a card, in one line', function () {
    $property = Property::factory()->create(['land_area' => 200, 'building_area' => 150, 'bedrooms' => 3, 'bathrooms' => 2]);

    $html = $this->get('/properti')->getContent();
    preg_match('/<ul class="mt-auto[^"]*">(.*?)<\/ul>/s', $html, $m);

    expect($m[0])->toContain('flex-nowrap')->and(substr_count($m[1], '<li'))->toBe(3);
});
