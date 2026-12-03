@props(['variant' => 'horizontal'])
@php
    use App\Support\Settings;
    // Logo resmi (design-system/pasaraset/brand.md). Wordmark-nya putih → hanya untuk latar gelap.
    // Jika owner mengunggah logo di Pengaturan Situs, versi "latar gelap"-nya yang dipakai.
    $custom = Settings::url('logo_dark') ?? Settings::url('logo');
    [$src, $w, $h] = match ($variant) {
        'stacked' => [asset('images/brand/logo-stacked-white.png'), 659, 220],
        default => [asset('images/brand/logo-horizontal-white.webp'), 856, 186],
    };
@endphp
@if ($custom)
    <img src="{{ $custom }}" alt="{{ Settings::get('site_name') }}" {{ $attributes->merge(['class' => 'h-9 w-auto']) }}>
@else
    <img src="{{ $src }}" width="{{ $w }}" height="{{ $h }}" alt="{{ Settings::get('site_name') }}" {{ $attributes->merge(['class' => 'h-8 w-auto']) }}>
@endif
