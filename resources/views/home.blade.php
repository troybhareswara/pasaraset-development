@extends('layouts.app')

@php
    use App\Enums\BaliRegency;
    use App\Enums\PropertyType;
    use App\Support\Settings;
    use App\Support\WhatsApp;

    $select = 'mt-1 block min-h-11 w-full rounded-lg border border-stone-300 bg-white px-3 text-base text-stone-900 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/20';
    $steps = [
        ['Pilih properti', 'Jelajahi katalog dan buka detail listing: foto, spesifikasi, legalitas, dan lokasi.'],
        ['Chat via WhatsApp', 'Tekan "Tanya via WhatsApp". Kode listing otomatis terkirim agar kami langsung tahu properti yang Anda maksud.'],
        ['Survei & proses legal', 'Jadwalkan survei lokasi, cek dokumen bersama, lalu lanjutkan proses jual-beli atau sewa di notaris.'],
    ];
@endphp

@section('seo')
    <x-seo
        :title="Settings::get('site_name').' – '.Settings::get('tagline')"
        :description="Settings::get('default_meta_description')"
        :canonical="route('home')"
        :image="Settings::url('hero_image') ?? $featured->first()?->cover()?->getUrl('og')"
        :schema="[array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => Settings::get('site_name'),
            'url' => route('home'),
            'logo' => Settings::url('logo'),
            'telephone' => Settings::get('phone') ?: (Settings::get('whatsapp_number') ? '+'.WhatsApp::normalize(Settings::get('whatsapp_number')) : null),
            'email' => Settings::get('email'),
            'address' => Settings::get('address'),
            'areaServed' => 'Bali, Indonesia',
            'sameAs' => array_values(array_filter([Settings::get('instagram_url'), Settings::get('facebook_url'), Settings::get('tiktok_url')])) ?: null,
        ])]" />
@endsection

@section('content')
    {{-- 1. Hero + kotak pencarian (pencarian adalah CTA utama) --}}
    <section class="relative isolate overflow-hidden bg-brand-950">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="" width="1600" height="1200" fetchpriority="high"
                 class="absolute inset-0 -z-10 size-full object-cover">
            {{-- Lapisan gelap agar teks putih terbaca di atas foto apa pun --}}
            <div class="absolute inset-0 -z-10 bg-stone-950/55" aria-hidden="true"></div>
        @endif

        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8 lg:py-28">
            <div class="max-w-2xl">
                <h1 class="text-3xl font-bold tracking-tight text-white sm:text-4xl lg:text-5xl">{{ Settings::get('hero_title') }}</h1>
                @if ($subtitle = Settings::get('hero_subtitle'))
                    <p class="mt-4 text-lg text-stone-100">{{ $subtitle }}</p>
                @endif
            </div>

            <form method="GET" action="{{ route('properties.index') }}" onsubmit="dropEmptyFields(this)" role="search" aria-label="Cari properti"
                  class="mt-8 grid gap-4 rounded-xl bg-white p-4 sm:grid-cols-2 sm:p-5 lg:max-w-5xl lg:grid-cols-[auto_1fr_1fr_auto] lg:items-end">
                <fieldset>
                    <legend class="text-sm font-semibold text-stone-900">Tipe</legend>
                    <div class="mt-1 grid grid-cols-2 gap-1 rounded-lg bg-stone-100 p-1">
                        @foreach (['jual' => 'Dijual', 'sewa' => 'Disewakan'] as $value => $label)
                            <label class="flex min-h-11 cursor-pointer items-center justify-center rounded-md px-4 text-sm font-medium text-stone-700 has-checked:bg-white has-checked:text-brand-700 has-checked:shadow-sm has-focus-visible:outline-2 has-focus-visible:outline-brand-600">
                                <input type="radio" name="tipe" value="{{ $value }}" class="sr-only" @checked($loop->first)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div>
                    <label for="hero-jenis" class="text-sm font-semibold text-stone-900">Jenis properti</label>
                    <select id="hero-jenis" name="jenis" class="{{ $select }}">
                        <option value="">Semua jenis</option>
                        @foreach (PropertyType::cases() as $type)
                            <option value="{{ $type->slug() }}">{{ $type->getLabel() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="hero-kabupaten" class="text-sm font-semibold text-stone-900">Lokasi</label>
                    <select id="hero-kabupaten" name="kabupaten" class="{{ $select }}">
                        <option value="">Seluruh Bali</option>
                        @foreach (BaliRegency::cases() as $regency)
                            <option value="{{ $regency->slug() }}">{{ $regency->getLabel() }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand-600 px-6 font-semibold text-white transition-colors hover:bg-brand-700">
                    <x-heroicon-o-magnifying-glass class="size-5" aria-hidden="true" />
                    Cari
                </button>
            </form>
        </div>
    </section>

    <div class="mx-auto max-w-7xl space-y-16 px-4 py-12 sm:px-6 lg:space-y-20 lg:px-8 lg:py-16">
        {{-- 2. Properti Pilihan --}}
        @if ($featured->isNotEmpty())
            <section aria-labelledby="pilihan">
                <div class="flex items-end justify-between gap-4">
                    <h2 id="pilihan" class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">Properti Pilihan</h2>
                </div>
                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($featured as $property)
                        <x-property-card :property="$property" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 3. Terbaru --}}
        @if ($latest->isNotEmpty())
            <section aria-labelledby="terbaru">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <h2 id="terbaru" class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">Terbaru</h2>
                    <a href="{{ route('properties.index') }}" class="inline-flex min-h-11 items-center gap-1 font-semibold text-brand-700 hover:text-brand-800 hover:underline">
                        Lihat semua properti <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" />
                    </a>
                </div>
                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($latest as $property)
                        <x-property-card :property="$property" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($featured->isEmpty())
            <x-empty-state title="Listing segera hadir" icon="o-home-modern">
                Kami sedang menyiapkan listing terbaru. Ceritakan properti yang Anda cari lewat WhatsApp.
            </x-empty-state>
        @endif

        {{-- 4. Jelajahi per wilayah (hanya yang punya listing aktif) --}}
        @if ($regions->isNotEmpty())
            <section aria-labelledby="wilayah">
                <h2 id="wilayah" class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">Jelajahi per wilayah</h2>
                <ul class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($regions as $region)
                        <li>
                            <a href="{{ route('properties.index', ['kabupaten' => $region['regency']->slug()]) }}"
                               class="group flex min-h-16 items-center justify-between gap-3 rounded-xl border border-stone-200 bg-white px-4 py-3 transition-colors hover:border-brand-300">
                                <span>
                                    <span class="block font-semibold text-stone-900 group-hover:text-brand-700">{{ $region['regency']->getLabel() }}</span>
                                    <span class="text-sm text-stone-600">{{ $region['total'] }} properti</span>
                                </span>
                                <x-heroicon-o-arrow-right class="size-5 text-stone-400 group-hover:text-brand-600" aria-hidden="true" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- 5. Cara membeli/menyewa (3 langkah faktual) --}}
        <section aria-labelledby="cara">
            <h2 id="cara" class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">Cara membeli atau menyewa</h2>
            <ol class="mt-6 grid gap-6 md:grid-cols-3">
                @foreach ($steps as $i => [$title, $text])
                    <li class="border-t-2 border-brand-600 pt-4">
                        <p class="text-sm font-semibold text-brand-700">Langkah {{ $i + 1 }}</p>
                        <h3 class="mt-1 text-lg font-semibold text-stone-900">{{ $title }}</h3>
                        <p class="mt-2 text-stone-600">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- 6. CTA penutup --}}
        <section class="rounded-xl bg-brand-900 px-6 py-10 text-center sm:px-10 lg:py-14" aria-labelledby="cta">
            <h2 id="cta" class="text-2xl font-bold tracking-tight text-white sm:text-3xl">Belum menemukan yang cocok?</h2>
            <p class="mx-auto mt-3 max-w-xl text-brand-100">Ceritakan kebutuhan Anda (jenis, lokasi, dan budget). Kami bantu carikan properti yang sesuai.</p>
            <a href="{{ WhatsApp::chat('Halo PasarAset, saya sedang mencari properti dengan kriteria: ') }}" target="_blank" rel="noopener"
               class="mt-6 inline-flex min-h-11 items-center gap-2 rounded-lg bg-white px-6 font-semibold text-brand-800 transition-colors hover:bg-brand-50">
                <x-heroicon-o-chat-bubble-left-right class="size-5" aria-hidden="true" />
                Ceritakan via WhatsApp
            </a>
        </section>
    </div>
@endsection
