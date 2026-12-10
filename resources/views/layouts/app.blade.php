@php
    use App\Support\Settings;

@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Halaman bisa menimpa blok "seo" dengan <x-seo ... /> sendiri. --}}
    @section('seo')
        <x-seo :title="Settings::get('site_name').' – '.Settings::text('tagline')" :description="Settings::text('default_meta_description')" />
    @show
    @php($altId = alternate_url('id', false))
    @if ($altId && ($altEn = alternate_url('en', false)))
        <link rel="alternate" hreflang="id" href="{{ $altId }}">
        <link rel="alternate" hreflang="en" href="{{ $altEn }}">
        <link rel="alternate" hreflang="x-default" href="{{ $altId }}">
    @endif
    <meta name="theme-color" content="#110d03">
    @if ($favicon = Settings::url('favicon'))
        <link rel="icon" href="{{ $favicon }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
        <link rel="icon" href="{{ asset('images/brand/icon-192.png') }}" type="image/png" sizes="192x192">
    @endif
    <link rel="apple-touch-icon" href="{{ asset('images/brand/icon-180.png') }}">
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh flex-col">
    <a href="#konten" class="sr-only z-50 rounded-md bg-gold-500 px-4 py-3 font-semibold text-charcoal-950 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
        {{ __('site.skip_to_content') }}
    </a>

    <x-header />

    <main id="konten" class="flex-1">
        @yield('content')
    </main>

    <x-footer />

    {{-- Toast global: $dispatch('toast', 'pesan') --}}
    <div x-data="toast" @toast.window="show($event.detail)" aria-live="polite" class="pointer-events-none fixed inset-x-0 bottom-24 z-50 flex justify-center px-4 lg:bottom-8">
        <p x-show="visible" x-cloak x-text="message"
           x-transition:enter="transition duration-300 ease-out-quint"
           x-transition:enter-start="opacity-0 translate-y-2"
           x-transition:enter-end="opacity-100 translate-y-0"
           x-transition:leave="transition duration-200 ease-in"
           x-transition:leave-start="opacity-100 translate-y-0"
           x-transition:leave-end="opacity-0 translate-y-2"
           class="rounded-md bg-offwhite px-4 py-3 text-sm font-medium text-charcoal-950 shadow-lg shadow-black/40"></p>
    </div>
</body>
</html>
