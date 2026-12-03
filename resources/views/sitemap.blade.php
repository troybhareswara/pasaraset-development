{{-- Dipecah agar "?>" tidak menutup blok PHP hasil kompilasi Blade. --}}
{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('home') }}</loc></url>
    <url><loc>{{ route('properties.index') }}</loc></url>
    @foreach (\App\Enums\AssetCategory::cases() as $category)
    <url><loc>{{ route('assets.index', $category->slug()) }}</loc></url>
    @endforeach
    <url><loc>{{ route('about') }}</loc></url>
@foreach ($properties as $property)
    <url>
        <loc>{{ route('properties.show', $property) }}</loc>
        <lastmod>{{ $property->updated_at->toAtomString() }}</lastmod>
    </url>
@endforeach
@foreach ($assets as $asset)
    <url>
        <loc>{{ $asset->url() }}</loc>
        <lastmod>{{ $asset->updated_at->toAtomString() }}</lastmod>
    </url>
@endforeach
</urlset>
