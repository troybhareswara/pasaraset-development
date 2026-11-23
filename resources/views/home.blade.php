@extends('layouts.app')

@php
    use App\Enums\BaliRegency;
    use App\Enums\PropertyType;
    use App\Support\Settings;
    use App\Support\WhatsApp;

    use App\Models\Property;
    use App\Support\Money;

    // Segmen kapsul pencarian: <select> menutupi seluruh segmen (klik di mana saja membuka pilihan), label melayang di atas nilai.
    $segmentSelect = 'peer absolute inset-0 size-full cursor-pointer appearance-none bg-transparent pt-7 pr-10 pb-2 pl-5 text-base font-medium text-stone-700 transition-colors hover:bg-stone-100 focus-visible:outline-offset-[-2px] lg:rounded-full lg:pl-7';
    $segmentLabel = 'pointer-events-none absolute top-2.5 left-5 text-sm font-semibold text-stone-900 lg:left-7';
    $activeTotal = $regions->sum('total');
    $spotlight = $featured->first();
    $restFeatured = $featured->slice(1)->values();
    $ctaImage = $latest->first()?->cover()?->getUrl('large') ?? $heroImage;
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
    {{-- 1. Hero: foto penuh, konten di bawah, pencarian = CTA utama --}}
    <section class="relative isolate flex min-h-[36rem] flex-col justify-end overflow-hidden bg-brand-950 lg:min-h-[44rem]">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="" width="1600" height="1200" fetchpriority="high"
                 class="absolute inset-0 -z-10 size-full animate-settle object-cover">
            {{-- Gelap dari bawah (area teks & form) dan kiri; bagian atas-kanan foto tetap hidup. --}}
            <div class="absolute inset-0 -z-10 bg-linear-to-t from-stone-950/90 via-stone-950/50 to-stone-950/10" aria-hidden="true"></div>
            <div class="absolute inset-0 -z-10 hidden bg-linear-to-r from-stone-950/50 to-transparent sm:block" aria-hidden="true"></div>
        @else
            <div class="absolute inset-0 -z-10 bg-[radial-gradient(60rem_30rem_at_85%_0%,var(--color-brand-700),transparent)]" aria-hidden="true"></div>
        @endif

        <div class="mx-auto w-full max-w-7xl px-4 pt-28 pb-10 sm:px-6 sm:pb-14 lg:px-8 lg:pb-16">
            <div class="max-w-3xl animate-rise">
                @if ($activeTotal)
                    <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-sm font-medium text-white ring-1 ring-white/20">
                        <span class="size-2 rounded-full bg-brand-400" aria-hidden="true"></span>
                        {{ $activeTotal }} listing aktif di Bali
                    </p>
                @endif
                <h1 class="mt-5 text-[clamp(2.25rem,1.2rem+4.2vw,4.5rem)] font-extrabold leading-[1.04] tracking-tight text-white">{{ Settings::get('hero_title') }}</h1>
                @if ($subtitle = Settings::get('hero_subtitle'))
                    <p class="mt-5 max-w-xl text-lg/relaxed text-stone-100 sm:text-xl/relaxed">{{ $subtitle }}</p>
                @endif
            </div>

            {{-- Pencarian ala marketplace: tab niat (Dijual/Disewakan) di atas kapsul tersegmentasi (Lokasi | Jenis | Harga | Cari).
                 Desktop: satu kapsul horizontal. Mobile: kartu dengan baris-baris bergaris pemisah. --}}
            <form method="GET" action="{{ route('properties.index') }}" onsubmit="dropEmptyFields(this)" role="search" aria-label="Cari properti"
                  class="mt-10 animate-rise [animation-delay:120ms] lg:max-w-4xl">
                <fieldset>
                    <legend class="sr-only">Tipe listing</legend>
                    <div class="inline-flex gap-1 rounded-full bg-stone-950/45 p-1 ring-1 ring-white/20">
                        @foreach (['jual' => 'Dijual', 'sewa' => 'Disewakan'] as $value => $label)
                            <label class="flex min-h-11 cursor-pointer items-center rounded-full px-5 text-sm font-semibold text-white transition-colors hover:bg-white/10 has-checked:bg-white has-checked:text-stone-900 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-white">
                                <input type="radio" name="tipe" value="{{ $value }}" class="sr-only" @checked($loop->first)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="mt-3 overflow-hidden rounded-2xl bg-white shadow-2xl shadow-stone-950/40 lg:grid lg:grid-cols-[1.25fr_1fr_1fr_auto] lg:items-center lg:overflow-visible lg:rounded-full lg:p-2">
                    <div class="relative h-16 lg:h-14">
                        <label for="hero-kabupaten" class="{{ $segmentLabel }}">Lokasi</label>
                        <select id="hero-kabupaten" name="kabupaten" class="{{ $segmentSelect }}">
                            <option value="">Seluruh Bali</option>
                            @foreach (BaliRegency::cases() as $regency)
                                <option value="{{ $regency->slug() }}">{{ $regency->getLabel() }}</option>
                            @endforeach
                        </select>
                        <x-heroicon-o-chevron-down class="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-stone-500" aria-hidden="true" />
                    </div>
                    <div class="relative h-16 border-t border-stone-200 lg:h-14 lg:border-t-0 lg:border-l">
                        <label for="hero-jenis" class="{{ $segmentLabel }}">Jenis properti</label>
                        <select id="hero-jenis" name="jenis" class="{{ $segmentSelect }}">
                            <option value="">Semua jenis</option>
                            @foreach (PropertyType::cases() as $type)
                                <option value="{{ $type->slug() }}">{{ $type->getLabel() }}</option>
                            @endforeach
                        </select>
                        <x-heroicon-o-chevron-down class="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-stone-500" aria-hidden="true" />
                    </div>
                    <div class="relative h-16 border-t border-stone-200 lg:h-14 lg:border-t-0 lg:border-l">
                        <label for="hero-harga" class="{{ $segmentLabel }}">Harga maksimum</label>
                        <select id="hero-harga" name="harga_max" class="{{ $segmentSelect }}">
                            <option value="">Berapa saja</option>
                            @foreach (Property::PRICE_STEPS as $step)
                                <option value="{{ $step }}">s/d {{ Money::short($step) }}</option>
                            @endforeach
                        </select>
                        <x-heroicon-o-chevron-down class="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-stone-500" aria-hidden="true" />
                    </div>
                    <div class="border-t border-stone-200 p-3 lg:border-t-0 lg:p-0 lg:pl-2">
                        <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-6 font-semibold text-white transition duration-200 hover:bg-brand-700 active:scale-[0.97] lg:size-14 lg:rounded-full lg:px-0 xl:w-auto xl:px-7">
                            <x-heroicon-o-magnifying-glass class="size-5 shrink-0" aria-hidden="true" />
                            <span class="lg:sr-only xl:not-sr-only">Cari</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    {{-- 2. Kategori: jenis properti dengan jumlah listing --}}
    @if ($types->isNotEmpty())
        <section aria-labelledby="jenis" class="border-b border-stone-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <h2 id="jenis" class="text-sm font-semibold text-stone-600">Cari berdasarkan jenis</h2>
                <ul class="-mx-4 mt-3 flex gap-3 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0 [&::-webkit-scrollbar]:hidden">
                    @foreach ($types as $row)
                        <li class="shrink-0">
                            <a href="{{ route('properties.index', ['jenis' => $row['type']->slug()]) }}"
                               class="group flex min-h-14 items-center gap-3 rounded-xl border border-stone-200 bg-stone-50 py-2 pr-5 pl-2 transition duration-200 hover:border-brand-300 hover:bg-brand-50 active:scale-[0.98]">
                                <span class="flex size-10 items-center justify-center rounded-lg bg-white text-brand-700 shadow-sm ring-1 ring-stone-200 transition-colors group-hover:bg-brand-600 group-hover:text-white group-hover:ring-brand-600" aria-hidden="true">
                                    @svg('heroicon-'.$row['type']->getIcon()->value, 'size-5')
                                </span>
                                <span>
                                    <span class="block font-semibold leading-tight text-stone-900">{{ $row['type']->getLabel() }}</span>
                                    <span class="text-sm tabular-nums text-stone-600">{{ $row['total'] }} listing</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- 3. Properti Pilihan: bento — 1 sorotan besar + kartu biasa --}}
    @if ($spotlight)
        <section aria-labelledby="pilihan" class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8 lg:pt-20">
            <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
                <div>
                    <h2 id="pilihan" class="text-3xl font-bold tracking-tight text-stone-900 sm:text-4xl">Properti Pilihan</h2>
                    <p class="mt-2 max-w-2xl text-stone-600">Listing yang kami rekomendasikan minggu ini.</p>
                </div>
            </div>

            <div class="mt-8 grid gap-6 lg:grid-cols-3 lg:grid-rows-[auto_auto]">
                {{-- Sorotan --}}
                @php $cover = $spotlight->cover(); @endphp
                <a href="{{ route('properties.show', $spotlight) }}"
                   class="group relative isolate flex min-h-[26rem] flex-col justify-end overflow-hidden rounded-2xl bg-stone-900 p-5 text-white sm:min-h-[30rem] sm:p-8 lg:col-span-2 lg:row-span-2">
                    @if ($cover)
                        <img src="{{ $cover->getUrl('large') }}" srcset="{{ $cover->getUrl('thumb') }} 640w, {{ $cover->getUrl('large') }} 1600w"
                             sizes="(min-width: 1024px) 66vw, 100vw" width="1600" height="1200" loading="lazy" decoding="async" alt="{{ $spotlight->title }}"
                             class="absolute inset-0 -z-10 size-full object-cover transition-transform duration-700 ease-out-quint group-hover:scale-[1.03] motion-reduce:group-hover:scale-100">
                    @endif
                    <div class="absolute inset-0 -z-10 bg-linear-to-t from-stone-950/90 via-stone-950/35 to-transparent" aria-hidden="true"></div>
                    <div class="absolute left-5 top-5 flex flex-wrap gap-1.5 sm:left-8 sm:top-8">
                        <x-badge tone="white">{{ $spotlight->listing_type->getLabel() }}</x-badge>
                        <x-badge tone="white">{{ $spotlight->property_type->getLabel() }}</x-badge>
                        @if ($spotlight->isClosed())
                            <x-badge tone="dark">{{ $spotlight->status->getLabel() }}</x-badge>
                        @elseif ($spotlight->status === \App\Enums\PropertyStatus::Reserved)
                            <x-badge tone="amber">Booking</x-badge>
                        @endif
                    </div>

                    <p class="text-sm font-medium text-brand-200">Sorotan</p>
                    <h3 class="mt-1 max-w-xl text-2xl font-bold tracking-tight sm:text-3xl">{{ $spotlight->title }}</h3>
                    <p class="mt-2 flex items-center gap-1.5 text-stone-200">
                        <x-heroicon-o-map-pin class="size-5 shrink-0" aria-hidden="true" />
                        {{ $spotlight->location() }}
                    </p>
                    <div class="mt-5 flex flex-wrap items-end justify-between gap-4 border-t border-white/20 pt-5">
                        <div>
                            <p class="text-2xl font-bold tabular-nums tracking-tight sm:text-3xl">{{ $spotlight->formattedPrice() }}</p>
                            @if ($specs = $spotlight->cardSpecs())
                                <p class="mt-1 text-sm tabular-nums text-stone-200">
                                    {{ collect($specs)->map(fn ($s) => $s['short'].' '.$s['card'])->join(' · ') }}
                                </p>
                            @endif
                        </div>
                        <span class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-white px-5 font-semibold text-stone-900 transition-colors group-hover:bg-brand-50">
                            Lihat detail
                            <x-heroicon-o-arrow-right class="size-4 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                        </span>
                    </div>
                </a>

                {{-- Sisa pilihan: mobile geser horizontal, desktop mengisi grid --}}
                @if ($restFeatured->isNotEmpty())
                    <ul class="-mx-4 flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-2 sm:gap-6 sm:overflow-visible sm:px-0 sm:pb-0 lg:contents [&::-webkit-scrollbar]:hidden">
                        @foreach ($restFeatured as $property)
                            <li class="w-[85%] shrink-0 snap-start sm:w-auto">
                                <x-property-card :property="$property" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endif

    {{-- 4. Baru ditambahkan: pita putih agar ritme halaman berganti --}}
    @if ($latest->isNotEmpty())
        <section aria-labelledby="terbaru" class="mt-14 border-y border-stone-200 bg-white lg:mt-20">
            <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
                <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
                    <div>
                        <h2 id="terbaru" class="text-3xl font-bold tracking-tight text-stone-900 sm:text-4xl">Baru ditambahkan</h2>
                        <p class="mt-2 max-w-2xl text-stone-600">Listing terbaru dari seluruh Bali.</p>
                    </div>
                    <a href="{{ route('properties.index') }}" class="group inline-flex min-h-11 items-center gap-1.5 font-semibold text-brand-700 hover:text-brand-800">
                        Lihat semua properti
                        <x-heroicon-o-arrow-right class="size-4 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                    </a>
                </div>
                <ul class="-mx-4 mt-8 flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-2 sm:gap-6 sm:overflow-visible sm:px-0 sm:pb-0 lg:grid-cols-3 [&::-webkit-scrollbar]:hidden">
                    @foreach ($latest as $property)
                        <li class="w-[85%] shrink-0 snap-start sm:w-auto">
                            <x-property-card :property="$property" />
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if (! $spotlight)
        <div class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
            <x-empty-state title="Listing segera hadir" icon="o-home-modern">
                Kami sedang menyiapkan listing terbaru. Ceritakan properti yang Anda cari lewat WhatsApp.
            </x-empty-state>
        </div>
    @endif

    {{-- 5. Wilayah: ubin foto (foto dari listing terbaru di wilayah itu); wilayah teratas lebih besar --}}
    @if ($regions->isNotEmpty())
        <section aria-labelledby="wilayah" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
            <h2 id="wilayah" class="text-3xl font-bold tracking-tight text-stone-900 sm:text-4xl">Jelajahi per wilayah</h2>
            <p class="mt-2 max-w-2xl text-stone-600">Dari tebing Uluwatu sampai sawah Ubud. Pilih kabupaten untuk melihat semua listing di sana.</p>
            @php
                // Ubin pertama selebar 2 kolom; ubin terakhir melebar mengisi sisa baris agar grid tidak berlubang.
                $n = $regions->count();
                $lastLg = $n === 1 ? 'lg:col-span-4' : match (($n + 1) % 4) { 1 => 'lg:col-span-4', 2 => 'lg:col-span-3', 3 => 'lg:col-span-2', default => '' };
                $lastSm = $n > 1 && ($n - 1) % 2 === 1 ? 'col-span-2' : '';
            @endphp
            <ul class="mt-8 grid auto-rows-[11rem] grid-cols-2 gap-3 sm:auto-rows-[13rem] sm:gap-4 lg:grid-cols-4">
                @foreach ($regions as $region)
                    <li class="{{ trim(($loop->first ? 'col-span-2 ' : '').($loop->last && ! $loop->first ? $lastSm.' ' : '').($loop->last ? $lastLg : '')) }}">
                        <a href="{{ route('properties.index', ['kabupaten' => $region['regency']->slug()]) }}"
                           class="group relative isolate flex size-full flex-col justify-end overflow-hidden rounded-2xl bg-brand-800 p-4 text-white sm:p-5">
                            @if ($region['image'])
                                <img src="{{ $region['image'] }}" alt="" width="640" height="480" loading="lazy" decoding="async"
                                     class="absolute inset-0 -z-10 size-full object-cover transition-transform duration-700 ease-out-quint group-hover:scale-105 motion-reduce:group-hover:scale-100">
                            @endif
                            <div class="absolute inset-0 -z-10 bg-linear-to-t from-stone-950/85 via-stone-950/30 to-transparent" aria-hidden="true"></div>
                            <span @class(['font-bold tracking-tight', 'text-2xl sm:text-3xl' => $loop->first, 'text-lg sm:text-xl' => ! $loop->first])>{{ $region['regency']->getLabel() }}</span>
                            <span class="mt-0.5 flex items-center justify-between gap-2 text-sm text-stone-200">
                                <span class="tabular-nums">{{ $region['total'] }} properti</span>
                                <x-heroicon-o-arrow-up-right class="size-5 shrink-0 transition-transform duration-200 group-hover:-translate-y-0.5 group-hover:translate-x-0.5" aria-hidden="true" />
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- 6. Cara membeli/menyewa: pita gelap brand, langkah berurutan dengan garis penghubung --}}
    <section aria-labelledby="cara" class="bg-brand-950 text-white">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
            <div class="grid gap-10 lg:grid-cols-[2fr_3fr] lg:gap-16">
                <div>
                    <h2 id="cara" class="text-3xl font-bold tracking-tight sm:text-4xl">Cara membeli atau menyewa</h2>
                    <p class="mt-3 max-w-md text-lg/relaxed text-brand-100">Tiga langkah, tanpa perlu daftar akun. Semua komunikasi langsung dengan kami lewat WhatsApp.</p>
                </div>
                <ol class="relative space-y-8">
                    {{-- Garis vertikal penghubung antarlangkah --}}
                    <span class="absolute top-6 bottom-6 left-[1.375rem] w-px bg-white/15" aria-hidden="true"></span>
                    @foreach ($steps as $i => [$title, $text])
                        <li class="relative flex gap-5">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-brand-500 text-lg font-bold tabular-nums text-white ring-8 ring-brand-950" aria-hidden="true">{{ $i + 1 }}</span>
                            <div class="pt-1.5">
                                <h3 class="text-xl font-semibold"><span class="sr-only">Langkah {{ $i + 1 }}: </span>{{ $title }}</h3>
                                <p class="mt-2 max-w-lg text-brand-100">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- 7. CTA penutup: panel terbelah — teks di kiri, foto di kanan --}}
    <section aria-labelledby="cta" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
        <div class="grid overflow-hidden rounded-2xl border border-brand-200 bg-brand-50 lg:grid-cols-2">
            <div class="px-6 py-10 sm:px-10 lg:py-16">
                <h2 id="cta" class="text-3xl font-bold tracking-tight text-stone-900 sm:text-4xl">Belum menemukan yang cocok?</h2>
                <p class="mt-4 max-w-md text-lg/relaxed text-stone-700">Ceritakan kebutuhan Anda (jenis, lokasi, dan budget). Kami bantu carikan properti yang sesuai.</p>
                <a href="{{ WhatsApp::chat('Halo PasarAset, saya sedang mencari properti dengan kriteria: ') }}" target="_blank" rel="noopener"
                   class="mt-8 inline-flex min-h-12 items-center gap-2 rounded-lg bg-brand-600 px-6 font-semibold text-white transition-colors hover:bg-brand-700 active:bg-brand-800">
                    <x-icon.whatsapp class="size-5" />
                    Ceritakan via WhatsApp
                </a>
            </div>
            @if ($ctaImage)
                <div class="relative hidden min-h-72 lg:block">
                    <img src="{{ $ctaImage }}" alt="" width="1600" height="1200" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover">
                </div>
            @endif
        </div>
    </section>
@endsection
