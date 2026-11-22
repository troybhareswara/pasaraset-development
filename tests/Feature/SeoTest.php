<?php

use App\Models\Property;

it('outputs canonical, Open Graph and RealEstateListing JSON-LD on the detail page', function () {
    $property = Property::factory()->create(['title' => 'Villa </script><script>alert(1)</script>']);

    $html = $this->get("/properti/{$property->slug}")->assertOk()->getContent();

    expect($html)
        ->toContain('<link rel="canonical" href="'.route('properties.show', $property).'">')
        ->toContain('property="og:title"')
        ->toContain('"@type":"RealEstateListing"')
        ->toContain('"priceCurrency":"IDR"')
        // Judul berisi </script> tidak boleh bisa keluar dari blok JSON-LD.
        ->not->toContain('</script><script>alert(1)');
});

it('canonicalizes catalog filters and noindexes extra parameters', function () {
    $this->get('/properti?tipe=jual&jenis=tanah')
        ->assertSee('<link rel="canonical" href="'.e(route('properties.index', ['tipe' => 'jual', 'jenis' => 'tanah'])).'">', false)
        ->assertDontSee('noindex');

    $this->get('/properti?tipe=jual&urut=termurah')
        ->assertSee('<link rel="canonical" href="'.route('properties.index', ['tipe' => 'jual']).'">', false)
        ->assertSee('<meta name="robots" content="noindex, follow">', false);
});

it('adds Organization JSON-LD on the home page', function () {
    $this->get('/')->assertSee('"@type":"Organization"', false);
});

it('lists public listings in the sitemap and blocks /admin in robots.txt', function () {
    $property = Property::factory()->create();

    $this->get('/sitemap.xml')->assertSee(route('properties.show', $property), false);
    expect(file_get_contents(public_path('robots.txt')))->toContain('Disallow: /admin');
});
