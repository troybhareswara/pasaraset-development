@php
    use App\Support\Settings;

    $siteName = Settings::get('site_name');
    $pageTitle = trim($__env->yieldContent('title')) ?: $siteName.' – '.Settings::get('tagline');
    $pageDescription = trim($__env->yieldContent('description')) ?: Settings::get('default_meta_description');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="theme-color" content="#ffffff">
    @if ($favicon = Settings::url('favicon'))
        <link rel="icon" href="{{ $favicon }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh flex-col">
    <a href="#konten" class="sr-only z-50 rounded-lg bg-white px-4 py-3 font-semibold text-brand-700 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
        Lewati ke konten
    </a>

    <x-header />

    <main id="konten" class="flex-1">
        @yield('content')
    </main>

    <x-footer />

    {{-- Toast global: $dispatch('toast', 'pesan') --}}
    <div x-data="toast" @toast.window="show($event.detail)" aria-live="polite" class="pointer-events-none fixed inset-x-0 bottom-24 z-50 flex justify-center px-4 lg:bottom-8">
        <p x-show="visible" x-transition.opacity x-cloak x-text="message"
           class="rounded-lg bg-stone-900 px-4 py-3 text-sm font-medium text-white shadow-lg"></p>
    </div>
</body>
</html>
