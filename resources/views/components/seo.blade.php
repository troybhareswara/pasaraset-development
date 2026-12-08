@props([
    'title',
    'description',
    'canonical' => null,
    'image' => null,
    'type' => 'website',
    'noindex' => false,
    'schema' => [],
])
@php
    use App\Support\Settings;
    $siteName = Settings::get('site_name');
    $image ??= Settings::url('hero_image') ?? asset('images/brand/og-default.jpg');
@endphp
<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ $canonical ?? url()->current() }}">
@if ($noindex)
    <meta name="robots" content="noindex, follow">
@endif

<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:locale" content="{{ app()->getLocale() === 'en' ? 'en_US' : 'id_ID' }}">
<meta property="og:locale:alternate" content="{{ app()->getLocale() === 'en' ? 'id_ID' : 'en_US' }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical ?? url()->current() }}">
@if ($image)
    <meta property="og:image" content="{{ $image }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
@endif
<meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">
@if ($image)
    <meta name="twitter:image" content="{{ $image }}">
@endif

@foreach ($schema as $data)
    {{-- @json meng-escape <, >, &, ' sehingga data listing tidak bisa menutup tag script. --}}
    <script type="application/ld+json">@json($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
@endforeach
