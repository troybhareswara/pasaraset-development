{{-- Dipecah agar "?>" tidak menutup blok PHP hasil kompilasi Blade. --}}
{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
@php
    // Setiap halaman tampil dalam dua bahasa (Indonesia dan English), saling menunjuk lewat xhtml:link.
    $entry = function (string $name, mixed $parameters = [], $lastmod = null): string {
        $id = localized_route($name, $parameters, true, 'id');
        $en = localized_route($name, $parameters, true, 'en');
        $xml = '';
        foreach ([$id, $en] as $loc) {
            $xml .= "    <url>\n        <loc>".e($loc)."</loc>\n"
                .'        <xhtml:link rel="alternate" hreflang="id" href="'.e($id)."\"/>\n"
                .'        <xhtml:link rel="alternate" hreflang="en" href="'.e($en)."\"/>\n"
                .($lastmod ? '        <lastmod>'.$lastmod->toAtomString()."</lastmod>\n" : '')
                ."    </url>\n";
        }

        return $xml;
    };
@endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
{!! $entry('home') !!}{!! $entry('properties.index') !!}@foreach (\App\Enums\AssetCategory::cases() as $category){!! $entry('assets.index', $category->slug()) !!}@endforeach{!! $entry('about') !!}@foreach ($properties as $property){!! $entry('properties.show', $property, $property->updated_at) !!}@endforeach
@foreach ($assets as $asset){!! $entry('assets.show', ['category' => $asset->category->slug(), 'asset' => $asset], $asset->updated_at) !!}@endforeach
</urlset>
