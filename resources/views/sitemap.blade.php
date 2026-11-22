{{-- Dipecah agar "?>" tidak menutup blok PHP hasil kompilasi Blade. --}}
{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('home') }}</loc></url>
    <url><loc>{{ route('properties.index') }}</loc></url>
    <url><loc>{{ route('about') }}</loc></url>
@foreach ($properties as $property)
    <url>
        <loc>{{ route('properties.show', $property) }}</loc>
        <lastmod>{{ $property->updated_at->toAtomString() }}</lastmod>
    </url>
@endforeach
</urlset>
