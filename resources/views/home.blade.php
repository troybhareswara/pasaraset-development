@extends('layouts.app')

@php
    use App\Enums\AssetCategory;
    use App\Enums\BaliRegency;
    use App\Enums\CarBodyType;
    use App\Enums\MotorcycleType;
    use App\Enums\PropertyType;
    use App\Support\Settings;
    use App\Support\WhatsApp;

    use App\Models\Property;
    use App\Support\Money;

    // Segmen bar pencarian: <select> menutupi seluruh segmen (klik di mana saja membuka pilihan), label melayang di atas nilai.
    $segmentSelect = 'absolute inset-0 size-full cursor-pointer appearance-none bg-transparent pt-7 pr-10 pb-2 pl-5 text-base font-medium text-offwhite transition-colors hover:bg-white/5 focus-visible:outline-offset-[-2px] lg:pl-6';
    $segmentLabel = 'kicker pointer-events-none absolute top-3 left-5 text-gold-300 lg:left-6';
    $segmentInput = 'absolute inset-0 size-full bg-transparent pt-7 pr-4 pb-2 pl-5 text-base font-medium text-offwhite placeholder:text-stone-400 transition-colors hover:bg-white/5 focus-visible:outline-offset-[-2px] lg:pl-6';
    $activeTotal = $categories->sum('total');

    // Tab pencarian hero: satu form per kategori (action & parameter berbeda). Tanpa JS hanya form Properti yang tampil.
    $enumOptions = fn (array $cases) => collect($cases)->mapWithKeys(fn ($c) => [$c->slug() => $c->getLabel()])->all();
    $priceOptions = fn (array $steps) => ['' => 'Berapa saja'] + collect($steps)->mapWithKeys(fn ($v) => [$v => 's/d '.Money::short($v)])->all();
    $searchTabs = [
        'properti' => ['Properti', route('properties.index'), 'Cari Properti', 'lg:grid-cols-[0.8fr_1.1fr_1fr_1fr_auto]', [
            ['tipe', 'Tipe', ['' => 'Jual & sewa', 'jual' => 'Dijual', 'sewa' => 'Disewakan']],
            ['kabupaten', 'Lokasi', ['' => 'Seluruh Bali'] + $enumOptions(BaliRegency::cases())],
            ['jenis', 'Jenis properti', ['' => 'Semua jenis'] + $enumOptions(PropertyType::cases())],
            ['harga_max', 'Harga maksimum', $priceOptions(Property::PRICE_STEPS)],
        ]],
        'mobil' => ['Mobil', route('assets.index', 'mobil'), 'Cari Mobil', 'lg:grid-cols-[1fr_1fr_1fr_auto]', [
            ['merek', 'Merek', ['' => 'Semua merek'] + collect($brands['car'] ?? [])->mapWithKeys(fn ($b) => [$b => $b])->all()],
            ['bodi', 'Tipe bodi', ['' => 'Semua tipe'] + $enumOptions(CarBodyType::cases())],
            ['harga_max', 'Harga maksimum', $priceOptions(AssetCategory::Car->priceSteps())],
        ]],
        'motor' => ['Motor', route('assets.index', 'motor'), 'Cari Motor', 'lg:grid-cols-[1fr_1fr_1fr_auto]', [
            ['merek', 'Merek', ['' => 'Semua merek'] + collect($brands['motorcycle'] ?? [])->mapWithKeys(fn ($b) => [$b => $b])->all()],
            ['tipe', 'Tipe motor', ['' => 'Semua tipe'] + $enumOptions(MotorcycleType::cases())],
            ['harga_max', 'Harga maksimum', $priceOptions(AssetCategory::Motorcycle->priceSteps())],
        ]],
        'lainnya' => ['Lainnya', route('assets.index', 'aset-lainnya'), 'Cari Aset', 'lg:grid-cols-[2fr_1fr_auto]', [
            ['q', 'Kata kunci', 'mis. speedboat, jam tangan, genset'],
            ['harga_max', 'Harga maksimum', $priceOptions(AssetCategory::Other->priceSteps())],
        ]],
    ];

    // Judul hero dua warna (mockup PDF: "Discover Valuable Assets." putih + "Build Your Future." emas):
    // kalimat pertama putih, sisanya emas. Diatur dari Pengaturan Situs → judul hero.
    [$heroLead, $heroAccent] = array_pad(preg_split('/(?<=[.!?])\s+/u', trim((string) Settings::get('hero_title')), 2), 2, null);
    $ctaImage = $latest->first()?->cover()?->getUrl('large') ?? $heroImage;
    $steps = [
        ['Pilih aset', 'Jelajahi katalog properti, mobil, motor, dan aset lainnya. Buka detail listing: foto, spesifikasi, dan dokumen.'],
        ['Chat via WhatsApp', 'Tekan "Tanya via WhatsApp". Kode listing otomatis terkirim agar kami langsung tahu aset yang Anda maksud.'],
        ['Lihat langsung & proses', 'Jadwalkan survei atau lihat unit, cek dokumen bersama, lalu lanjutkan proses jual-beli atau sewa.'],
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
    {{-- 1. Hero — mockup PDF hlm. 6: foto malam penuh, judul serif dua warna, header transparan di atasnya. --}}
    <section class="relative isolate -mt-16 flex min-h-[100svh] flex-col justify-end overflow-hidden bg-charcoal-950 lg:-mt-20 lg:min-h-[56rem]">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="" width="1600" height="1200" fetchpriority="high"
                 class="absolute inset-0 -z-10 size-full animate-settle object-cover">
            <div class="absolute inset-0 -z-10 bg-linear-to-t from-charcoal-950 via-charcoal-950/60 to-charcoal-950/30" aria-hidden="true"></div>
            <div class="absolute inset-0 -z-10 hidden bg-linear-to-r from-charcoal-950/80 via-charcoal-950/30 to-transparent sm:block" aria-hidden="true"></div>
        @else
            <div class="absolute inset-0 -z-10 bg-[radial-gradient(70rem_40rem_at_80%_10%,var(--color-charcoal-800),transparent)]" aria-hidden="true"></div>
        @endif

        <div class="mx-auto w-full max-w-7xl px-4 pt-36 pb-12 sm:px-6 sm:pb-16 lg:px-8 lg:pb-20">
            <div class="max-w-3xl animate-rise">
                <h1 class="heading text-[clamp(2.75rem,1.4rem+5.4vw,5.75rem)] leading-[1.02] font-medium">
                    {{ $heroLead }}
                    @if ($heroAccent)
                        <span class="block text-gold-300">{{ $heroAccent }}</span>
                    @endif
                </h1>
                @if ($subtitle = Settings::get('hero_subtitle'))
                    <p class="mt-6 max-w-xl text-base/relaxed text-stone-300 sm:text-lg/relaxed">{{ $subtitle }}</p>
                @endif
            </div>

            {{-- Pencarian: tab kategori + bar gelap bergaris emas tipis. Tetap CTA utama (pola marketplace). --}}
            <div x-data="{ tab: 'properti' }" class="mt-12 animate-rise [animation-delay:150ms] lg:max-w-5xl">
                <div class="-mx-4 flex overflow-x-auto px-4 [scrollbar-width:none] sm:mx-0 sm:px-0 [&::-webkit-scrollbar]:hidden" role="group" aria-label="Kategori pencarian">
                    @foreach ($searchTabs as $key => [$label])
                        <button type="button" @click="tab = @js($key)" :aria-pressed="tab === @js($key)" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                :class="tab === @js($key) ? 'border-gold-500 text-gold-200' : 'border-transparent text-stone-300 hover:text-offwhite'"
                                class="kicker flex min-h-11 shrink-0 items-center border-b-2 px-5 transition-colors {{ $loop->first ? 'border-gold-500 text-gold-200' : 'border-transparent text-stone-300' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                @foreach ($searchTabs as $key => [$label, $action, $submit, $cols, $fields])
                    <form method="GET" action="{{ $action }}" onsubmit="dropEmptyFields(this)" role="search" aria-label="Cari {{ strtolower($label) }}"
                          x-show="tab === @js($key)" @unless ($loop->first) x-cloak @endunless
                          class="overflow-hidden rounded-md bg-charcoal-950/85 ring-1 ring-gold-500/30 shadow-2xl shadow-black/60 lg:grid {{ $cols }} lg:items-center lg:p-2">
                        @foreach ($fields as [$name, $fieldLabel, $options])
                            @php $id = "hero-{$key}-{$name}"; @endphp
                            <div @class(['relative h-16', 'border-t border-white/10 lg:border-t-0 lg:border-l' => ! $loop->first])>
                                <label for="{{ $id }}" class="{{ $segmentLabel }}">{{ $fieldLabel }}</label>
                                @if (is_array($options))
                                    <select id="{{ $id }}" name="{{ $name }}" class="{{ $segmentSelect }}">
                                        @foreach ($options as $value => $text)
                                            <option value="{{ $value }}">{{ $text }}</option>
                                        @endforeach
                                    </select>
                                    <x-heroicon-o-chevron-down class="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-gold-400" aria-hidden="true" />
                                @else
                                    <input id="{{ $id }}" type="search" name="{{ $name }}" placeholder="{{ $options }}" class="{{ $segmentInput }}">
                                @endif
                            </div>
                        @endforeach
                        <div class="border-t border-white/10 p-3 lg:border-t-0 lg:p-0 lg:pl-2">
                            <button type="submit" class="btn-primary h-14 w-full lg:w-auto lg:px-8">
                                <x-heroicon-o-magnifying-glass class="size-5 shrink-0" aria-hidden="true" />
                                {{ $submit }}
                            </button>
                        </div>
                    </form>
                @endforeach
            </div>

            @if ($activeTotal)
                <p class="mt-6 flex items-center gap-3 text-sm text-stone-300">
                    <span class="h-px w-10 bg-gold-500" aria-hidden="true"></span>
                    {{ $activeTotal }} listing aktif di seluruh Bali
                </p>
            @endif
        </div>
    </section>

    {{-- 2. Kategori aset: pintu masuk utama "Pasar Aset" — ubin foto besar per kategori dengan jumlah listing. --}}
    @if ($categories->isNotEmpty())
        <section aria-labelledby="kategori" class="border-b border-white/10">
            <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
                <h2 id="kategori" class="heading text-4xl sm:text-5xl">Jelajahi aset</h2>
                <p class="mt-3 max-w-xl text-stone-400">Properti, kendaraan, hingga aset bernilai lainnya — semua dalam satu katalog.</p>
                <ul @class([
                    'mt-10 grid grid-cols-2 gap-3 sm:gap-4',
                    'lg:grid-cols-4' => $categories->count() >= 4,
                    'lg:grid-cols-3' => $categories->count() === 3,
                ])>
                    @foreach ($categories as $category)
                        <li>
                            <a href="{{ $category['url'] }}"
                               class="group relative isolate flex aspect-[4/5] flex-col justify-end overflow-hidden rounded-md bg-charcoal-900 p-5 ring-1 ring-white/[0.06] transition duration-500 hover:ring-gold-500/50 sm:aspect-[3/4] sm:p-6">
                                @if ($category['image'])
                                    <img src="{{ $category['image'] }}" alt="" width="1600" height="1200" loading="lazy" decoding="async"
                                         class="absolute inset-0 -z-10 size-full object-cover transition-transform duration-1000 ease-out-quint group-hover:scale-105 motion-reduce:group-hover:scale-100">
                                @endif
                                <div class="absolute inset-0 -z-10 bg-linear-to-t from-charcoal-950 via-charcoal-950/45 to-charcoal-950/10" aria-hidden="true"></div>
                                <span class="absolute top-5 left-5 inline-flex size-11 items-center justify-center rounded-sm bg-charcoal-950/70 text-gold-300 ring-1 ring-gold-500/30 sm:top-6 sm:left-6" aria-hidden="true">
                                    @svg($category['icon'], 'size-6')
                                </span>
                                <span class="heading text-3xl sm:text-4xl">{{ $category['label'] }}</span>
                                <span class="mt-1 flex items-center justify-between gap-2 text-sm text-stone-300">
                                    <span class="tabular-nums">{{ $category['total'] }} listing</span>
                                    <x-heroicon-o-arrow-up-right class="size-5 shrink-0 text-gold-300 transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:translate-x-0.5" aria-hidden="true" />
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- 3. Pilihan (semua kategori) — mockup PDF hlm. 7: kartu tinggi foto penuh, judul serif, angka besar, panah bulat + penghitung. --}}
    @if ($featured->isNotEmpty())
        <section aria-labelledby="pilihan" class="py-20 lg:py-28"
                 x-data="{ i: 0, n: {{ $featured->count() }}, max: 0, left: 0,
                    {{-- Status tombol & penghitung dibaca dari posisi gulir nyata (bukan indeks tebakan), agar benar di semua lebar layar. --}}
                    step() { const c = $refs.track.children[0]; return c ? c.offsetWidth + parseFloat(getComputedStyle($refs.track).columnGap || 0) : 1 },
                    go(d) { $refs.track.scrollBy({ left: d * this.step(), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }) },
                    sync() { const t = $refs.track; this.max = t.scrollWidth - t.clientWidth; this.left = t.scrollLeft;
                        this.i = this.left >= this.max - 2 ? this.n - 1 : Math.round(this.left / this.step()) } }"
                 x-init="$nextTick(() => sync())" @resize.window.debounce.150ms="sync()">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-4">
                    <div>
                        <h2 id="pilihan" class="heading text-4xl sm:text-5xl">Pilihan Kami</h2>
                        <p class="mt-3 max-w-xl text-stone-400">Aset yang kami rekomendasikan: legalitas jelas, kondisi terjaga, nilainya teruji.</p>
                    </div>
                    <a href="{{ route('properties.index') }}" class="group inline-flex min-h-11 items-center gap-3 text-sm font-semibold tracking-[0.14em] uppercase text-gold-300 hover:text-gold-200">
                        Lihat semua
                        <span class="btn-round size-9 bg-gold-500 text-charcoal-950 group-hover:bg-gold-400"><x-heroicon-o-arrow-right class="size-4" aria-hidden="true" /></span>
                    </a>
                </div>

                <ul x-ref="track" @scroll.debounce.80ms="sync()"
                    class="-mx-4 mt-12 flex snap-x snap-mandatory scroll-px-4 gap-5 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:-mx-6 sm:scroll-px-6 sm:px-6 lg:mx-0 lg:scroll-px-0 lg:px-0 [&::-webkit-scrollbar]:hidden">
                    @foreach ($featured as $listing)
                        @php $cover = $listing->cover(); @endphp
                        <li class="w-[82%] shrink-0 snap-start sm:w-[46%] lg:w-[38%]">
                            <a href="{{ $listing->url() }}"
                               class="group relative isolate flex aspect-[3/4] flex-col justify-end overflow-hidden rounded-md bg-charcoal-900 p-6 lg:aspect-[4/5] lg:p-8 ring-1 ring-white/[0.06] transition duration-500 hover:ring-gold-500/50">
                                @if ($cover)
                                    <img src="{{ $cover->getUrl('large') }}" srcset="{{ $cover->getUrl('thumb') }} 640w, {{ $cover->getUrl('large') }} 1600w"
                                         sizes="(min-width: 1024px) 400px, 82vw" width="1600" height="1200" loading="lazy" decoding="async" alt="{{ $listing->title }}"
                                         class="absolute inset-0 -z-10 size-full object-cover transition duration-1000 ease-out-quint group-hover:scale-[1.05] motion-reduce:group-hover:scale-100">
                                @endif
                                <div class="absolute inset-0 -z-10 bg-linear-to-t from-charcoal-950 via-charcoal-950/50 to-charcoal-950/10" aria-hidden="true"></div>
                                {{-- Gradien atas agar label tetap terbaca di atas langit/foto terang. --}}
                                <div class="absolute inset-x-0 top-0 -z-10 h-28 bg-linear-to-b from-charcoal-950/80 to-transparent" aria-hidden="true"></div>

                                <div class="absolute inset-x-6 top-6 flex items-start justify-between gap-2">
                                    <span class="kicker text-stone-200">{{ implode(' · ', $listing->badges()) }}</span>
                                    @if ($listing->isClosed())
                                        <x-badge tone="dark">{{ $listing->status->getLabel() }}</x-badge>
                                    @elseif ($listing->status === \App\Enums\PropertyStatus::Reserved)
                                        <x-badge tone="booking" class="bg-charcoal-950/80">Booking</x-badge>
                                    @else
                                        <span class="kicker text-gold-300">Pilihan</span>
                                    @endif
                                </div>

                                <h3 class="heading text-3xl leading-tight">{{ $listing->title }}</h3>
                                <p class="mt-2 text-sm text-stone-300">{{ $listing->location() }}</p>
                                <div class="mt-5 flex items-end justify-between gap-4 border-t border-white/15 pt-4">
                                    <div>
                                        <p class="font-display lining-nums text-2xl font-semibold tabular-nums text-gold-200">{{ $listing->formattedPrice() }}</p>
                                        <p class="kicker mt-2 flex items-center gap-2 text-stone-300">Lihat detail
                                            <span class="inline-flex size-5 items-center justify-center rounded-full bg-gold-500 text-charcoal-950 transition-transform duration-300 group-hover:translate-x-1"><x-heroicon-o-arrow-right class="size-3" aria-hidden="true" /></span>
                                        </p>
                                    </div>
                                    <span class="font-display lining-nums text-7xl leading-none font-medium text-offwhite/80 tabular-nums" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($featured->count() > 1)
                    {{-- Kontrol hanya tampil dengan JS; tanpa JS daftar tetap bisa digeser. --}}
                    <div x-cloak x-show="max > 2" class="mt-8 flex items-center justify-between gap-4">
                        <p class="text-sm tabular-nums tracking-[0.2em] text-stone-400" aria-live="polite">
                            <span class="text-gold-300" x-text="String(i + 1).padStart(2, '0')">01</span> / {{ str_pad($featured->count(), 2, '0', STR_PAD_LEFT) }}
                        </p>
                        <div class="flex gap-3">
                            <button type="button" @click="go(-1)" :disabled="left <= 2" class="btn-round text-gold-300 ring-1 ring-gold-500/60 hover:bg-gold-500/10" aria-label="Pilihan sebelumnya">
                                <x-heroicon-o-arrow-left class="size-5" aria-hidden="true" />
                            </button>
                            <button type="button" @click="go(1)" :disabled="left >= max - 2" class="btn-round bg-gold-500 text-charcoal-950 hover:bg-gold-400" aria-label="Pilihan berikutnya">
                                <x-heroicon-o-arrow-right class="size-5" aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- 4. Baru ditambahkan --}}
    @if ($latest->isNotEmpty())
        <section aria-labelledby="terbaru" class="border-t border-white/10 bg-charcoal-900/40">
            <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
                <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-4">
                    <div>
                        <h2 id="terbaru" class="heading text-4xl sm:text-5xl">Baru ditambahkan</h2>
                        <p class="mt-3 max-w-xl text-stone-400">Properti, kendaraan, dan aset terbaru dari seluruh Bali.</p>
                    </div>
                    <a href="{{ route('properties.index') }}" class="btn-outline">
                        Lihat semua properti
                        <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" />
                    </a>
                </div>
                <ul class="-mx-4 mt-12 flex snap-x snap-mandatory scroll-px-4 gap-5 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-2 sm:gap-6 sm:overflow-visible sm:px-0 sm:pb-0 lg:grid-cols-3 [&::-webkit-scrollbar]:hidden">
                    @foreach ($latest as $listing)
                        <li class="w-[82%] shrink-0 snap-start sm:w-auto">
                            <x-listing-card :listing="$listing" />
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($featured->isEmpty())
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <x-empty-state title="Listing segera hadir" icon="o-home-modern">
                Kami sedang menyiapkan listing terbaru. Ceritakan properti yang Anda cari lewat WhatsApp.
            </x-empty-state>
        </div>
    @endif

    {{-- 5. Wilayah: ubin foto (foto listing terbaru di wilayah itu) --}}
    @if ($regions->isNotEmpty())
        <section aria-labelledby="wilayah" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
            <h2 id="wilayah" class="heading text-4xl sm:text-5xl">Properti per wilayah</h2>
            <p class="mt-3 max-w-xl text-stone-400">Dari tebing Uluwatu sampai sawah Ubud. Pilih kabupaten untuk melihat semua listing di sana.</p>
            @php
                // Ubin pertama selebar 2 kolom; ubin terakhir melebar mengisi sisa baris agar grid tidak berlubang.
                $n = $regions->count();
                $lastLg = $n === 1 ? 'lg:col-span-4' : match (($n + 1) % 4) { 1 => 'lg:col-span-4', 2 => 'lg:col-span-3', 3 => 'lg:col-span-2', default => '' };
                $lastSm = $n > 1 && ($n - 1) % 2 === 1 ? 'col-span-2' : '';
            @endphp
            <ul class="mt-12 grid auto-rows-[12rem] grid-cols-2 gap-3 sm:auto-rows-[15rem] sm:gap-4 lg:grid-cols-4">
                @foreach ($regions as $region)
                    <li class="{{ trim(($loop->first ? 'col-span-2 ' : '').($loop->last && ! $loop->first ? $lastSm.' ' : '').($loop->last ? $lastLg : '')) }}">
                        <a href="{{ route('properties.index', ['kabupaten' => $region['regency']->slug()]) }}"
                           class="group relative isolate flex size-full flex-col justify-end overflow-hidden rounded-md bg-charcoal-900 p-5 ring-1 ring-white/[0.06] transition duration-500 hover:ring-gold-500/50 sm:p-6">
                            @if ($region['image'])
                                <img src="{{ $region['image'] }}" alt="" width="640" height="480" loading="lazy" decoding="async"
                                     class="absolute inset-0 -z-10 size-full object-cover transition-transform duration-1000 ease-out-quint group-hover:scale-105 motion-reduce:group-hover:scale-100">
                            @endif
                            <div class="absolute inset-0 -z-10 bg-linear-to-t from-charcoal-950/95 via-charcoal-950/30 to-transparent" aria-hidden="true"></div>
                            <span @class(['heading', 'text-4xl' => $loop->first, 'text-2xl' => ! $loop->first])>{{ $region['regency']->getLabel() }}</span>
                            <span class="mt-1 flex items-center justify-between gap-2 text-sm text-stone-300">
                                <span class="tabular-nums">{{ $region['total'] }} properti</span>
                                <x-heroicon-o-arrow-up-right class="size-5 shrink-0 text-gold-300 transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:translate-x-0.5" aria-hidden="true" />
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- 6. Cara membeli/menyewa — angka serif besar (mockup PDF hlm. 7), garis tipis. --}}
    <section aria-labelledby="cara" class="border-y border-white/10 bg-charcoal-900/40">
        <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
            <div class="max-w-2xl">
                <h2 id="cara" class="heading text-4xl sm:text-5xl">Cara membeli atau menyewa</h2>
                <p class="mt-3 text-stone-400">Tiga langkah, tanpa perlu daftar akun. Semua komunikasi langsung dengan kami lewat WhatsApp.</p>
            </div>
            <ol class="mt-14 grid gap-10 md:grid-cols-3 md:gap-8">
                @foreach ($steps as $i => [$title, $text])
                    <li class="border-t border-white/15 pt-6">
                        <span class="font-display lining-nums text-6xl leading-none font-medium text-gold-300 tabular-nums" aria-hidden="true">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="heading mt-5 text-2xl"><span class="sr-only">Langkah {{ $i + 1 }}: </span>{{ $title }}</h3>
                        <p class="mt-2 max-w-sm text-stone-400">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 7. CTA penutup: pita foto gelap dengan judul serif + dua tombol (mockup hlm. 6). --}}
    <section aria-labelledby="cta" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
        <div class="cut-corner relative isolate overflow-hidden rounded-md bg-charcoal-900 px-6 py-16 ring-1 ring-gold-500/25 [--cut:3rem] sm:px-12 lg:py-24">
            @if ($ctaImage)
                <img src="{{ $ctaImage }}" alt="" width="1600" height="1200" loading="lazy" decoding="async" class="absolute inset-0 -z-10 size-full object-cover opacity-40">
                <div class="absolute inset-0 -z-10 bg-linear-to-r from-charcoal-950 via-charcoal-950/85 to-charcoal-950/30" aria-hidden="true"></div>
            @endif
            <div class="max-w-xl">
                <h2 id="cta" class="heading text-4xl sm:text-5xl">Belum menemukan <span class="text-gold-300">yang cocok?</span></h2>
                <p class="mt-5 text-lg/relaxed text-stone-300">Ceritakan kebutuhan Anda (jenis, lokasi, dan budget). Kami bantu carikan properti yang sesuai.</p>
                <div class="mt-10 flex flex-wrap gap-3">
                    <a href="{{ WhatsApp::chat('Halo PasarAset, saya sedang mencari properti dengan kriteria: ') }}" target="_blank" rel="noopener" class="btn-primary min-h-12 px-7">
                        <x-icon.whatsapp class="size-5" />
                        Ceritakan via WhatsApp
                    </a>
                    <a href="{{ route('properties.index') }}" class="btn-outline min-h-12 px-7">Jelajahi katalog</a>
                </div>
            </div>
        </div>
    </section>
@endsection
