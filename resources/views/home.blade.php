@extends('layouts.app')

@php
    use App\Enums\AssetCategory;
    use App\Enums\BaliRegency;
    use App\Enums\CarBodyType;
    use App\Enums\ListingType;
    use App\Enums\MotorcycleType;
    use App\Enums\PropertyType;
    use App\Support\Settings;
    use App\Support\WhatsApp;

    use App\Models\Property;
    use App\Support\Money;

    // Segmen bar pencarian: <select> menutupi seluruh segmen (klik di mana saja membuka pilihan), label melayang di atas nilai.
    // Redesign Figma: panel pencarian putih, label kecil redup di atas nilai tebal berwarna tinta.
    $segmentSelect = 'absolute inset-0 size-full cursor-pointer appearance-none bg-transparent pt-7 pr-10 pb-2 pl-5 text-base font-semibold text-charcoal-950 transition-colors hover:bg-charcoal-950/[0.03] focus-visible:outline-offset-[-2px] lg:pl-6';
    $segmentLabel = 'pointer-events-none absolute top-3 left-5 text-[0.8125rem] font-medium text-muted lg:left-6';
    $segmentInput = 'absolute inset-0 size-full bg-transparent pt-7 pr-4 pb-2 pl-5 text-base font-semibold text-charcoal-950 placeholder:font-normal placeholder:text-muted transition-colors hover:bg-charcoal-950/[0.03] focus-visible:outline-offset-[-2px] lg:pl-6';
    $activeTotal = $categories->sum('total');

    // Tab pencarian hero: satu form per kategori (action & parameter berbeda). Tanpa JS hanya form Properti yang tampil.
    $enumOptions = fn (array $cases) => collect($cases)->mapWithKeys(fn ($c) => [$c->slug() => $c->getLabel()])->all();
    $priceOptions = fn (array $steps) => ['' => __('site.search.any_price')] + collect($steps)->mapWithKeys(fn ($v) => [$v => __('site.search.up_to', ['price' => Money::short($v)])])->all();
    $brandOptions = fn (string $category) => ['' => __('site.search.any_brand')] + collect($brands[$category] ?? [])->mapWithKeys(fn ($b) => [$b => $b])->all();
    $tab = fn (string $key) => [__('site.search.tabs.'.$key), __('site.search.submit.'.$key)];
    $searchTabs = [
        'properti' => [...$tab('properti'), localized_route('properties.index'), 'lg:grid-cols-[0.8fr_1.1fr_1fr_1fr_auto]', [
            ['tipe', __('site.search.type'), ['' => __('site.search.type_any'), 'jual' => ListingType::Sale->getLabel(), 'sewa' => ListingType::Rent->getLabel()]],
            ['kabupaten', __('site.search.location'), ['' => __('site.search.all_bali')] + $enumOptions(BaliRegency::cases())],
            ['jenis', __('site.search.property_type'), ['' => __('site.search.any_type')] + $enumOptions(PropertyType::cases())],
            ['harga_max', __('site.search.max_price'), $priceOptions(Property::PRICE_STEPS)],
        ]],
        'mobil' => [...$tab('mobil'), localized_route('assets.index', 'mobil'), 'lg:grid-cols-[1fr_1fr_1fr_auto]', [
            ['merek', __('site.search.brand'), $brandOptions('car')],
            ['bodi', __('site.search.car_body'), ['' => __('site.search.any_kind')] + $enumOptions(CarBodyType::cases())],
            ['harga_max', __('site.search.max_price'), $priceOptions(AssetCategory::Car->priceSteps())],
        ]],
        'motor' => [...$tab('motor'), localized_route('assets.index', 'motor'), 'lg:grid-cols-[1fr_1fr_1fr_auto]', [
            ['merek', __('site.search.brand'), $brandOptions('motorcycle')],
            ['tipe', __('site.search.motorcycle_type'), ['' => __('site.search.any_kind')] + $enumOptions(MotorcycleType::cases())],
            ['harga_max', __('site.search.max_price'), $priceOptions(AssetCategory::Motorcycle->priceSteps())],
        ]],
        'lainnya' => [...$tab('lainnya'), localized_route('assets.index', 'aset-lainnya'), 'lg:grid-cols-[2fr_1fr_auto]', [
            ['q', __('site.search.keyword'), __('site.search.keyword_other')],
            ['harga_max', __('site.search.max_price'), $priceOptions(AssetCategory::Other->priceSteps())],
        ]],
    ];

    // Judul hero dua klausa (§2): kalimat pertama putih, sisanya aksen italic emas. Diatur dari Pengaturan Situs → judul hero.
    [$heroLead, $heroAccent] = array_pad(preg_split('/(?<=[.!?])\s+/u', trim((string) Settings::text('hero_title')), 2), 2, null);
    $ctaImage = $latest->first()?->cover()?->getUrl('large') ?? $heroImage;
    $steps = __('site.home.steps');
    $contactLinks = WhatsApp::chatLinks(__('site.whatsapp.general'));
    // Pill "Baru ditambahkan": kunci kategori per listing (properti atau slug kategori aset).
    $categoryKey = fn ($listing) => $listing instanceof Property ? 'properti' : $listing->category->slug();
    $latestPills = $latest->mapWithKeys(fn ($listing) => [$categoryKey($listing) => $listing instanceof Property ? __('site.nav.properties') : $listing->category->getLabel()]);
@endphp

@section('seo')
    <x-seo
        :title="Settings::get('site_name').' – '.Settings::text('tagline')"
        :description="Settings::text('default_meta_description')"
        :canonical="localized_route('home')"
        :image="Settings::url('hero_image') ?? $featured->first()?->cover()?->getUrl('og')"
        :schema="[array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => Settings::get('site_name'),
            'url' => localized_route('home'),
            'logo' => Settings::url('logo'),
            'telephone' => Settings::get('phone') ?: (WhatsApp::contacts() ? '+'.WhatsApp::contact()['number'] : null),
            'email' => Settings::get('email'),
            'address' => Settings::get('address'),
            'areaServed' => 'Bali, Indonesia',
            'sameAs' => array_values(array_filter([Settings::get('instagram_url'), Settings::get('facebook_url'), Settings::get('tiktok_url')])) ?: null,
        ])]" />
@endsection

@section('content')
    {{-- 1. Hero (redesign Figma): foto penuh, judul serif, dua tombol, panel pencarian putih bertab kategori. Header transparan di atasnya. --}}
    <section class="relative isolate -mt-16 flex min-h-[100svh] flex-col justify-end overflow-hidden bg-charcoal-950 lg:-mt-20 lg:min-h-[58rem]">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="" width="1600" height="1200" fetchpriority="high"
                 class="absolute inset-0 -z-10 size-full animate-settle object-cover">
            <div class="absolute inset-0 -z-10 bg-linear-to-t from-charcoal-950 via-charcoal-950/55 to-charcoal-950/40" aria-hidden="true"></div>
            <div class="absolute inset-0 -z-10 hidden bg-linear-to-r from-charcoal-950/90 via-charcoal-950/50 to-transparent sm:block" aria-hidden="true"></div>
        @else
            <div class="absolute inset-0 -z-10 bg-[radial-gradient(70rem_40rem_at_80%_10%,var(--color-charcoal-800),transparent)]" aria-hidden="true"></div>
        @endif

        <div class="mx-auto w-full max-w-7xl px-4 pt-36 pb-12 sm:px-6 sm:pb-16 lg:px-8 lg:pb-20">
            <div class="max-w-3xl animate-rise">
                @if ($activeTotal)
                    <p class="mb-6 flex items-center gap-3.5 text-sm font-medium text-gold-200">
                        <span class="h-px w-10 bg-gold-500" aria-hidden="true"></span>
                        {{ __('site.home.active_listings', ['count' => $activeTotal]) }}
                    </p>
                @endif
                <h1 class="heading text-[clamp(2.75rem,1.4rem+5vw,5rem)] leading-[1.04]">
                    {{ $heroLead }}
                    @if ($heroAccent)
                        <span class="block italic text-gold-200">{{ $heroAccent }}</span>
                    @endif
                </h1>
                @if ($subtitle = Settings::text('hero_subtitle'))
                    <p class="mt-6 max-w-xl text-base/relaxed text-mist sm:text-lg/relaxed">{{ $subtitle }}</p>
                @endif
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="#kategori" class="btn-primary px-7">{{ __('site.home.pick_category') }}</a>
                    <x-whatsapp-button :links="$contactLinks" base="btn-outline" icon="size-[1.125rem]" class="px-6" />
                </div>
            </div>

            {{-- Pencarian: panel putih, tab kategori di atas, segmen bergaris tipis, tombol tinta. Tetap CTA utama (pola marketplace). --}}
            <div x-data="{ tab: 'properti' }" class="surface-white mt-14 animate-rise rounded-sm shadow-[0_24px_60px_-20px] shadow-black/60 [animation-delay:150ms]">
                <div class="flex gap-6 overflow-x-auto border-b border-charcoal-950/10 px-5 [scrollbar-width:none] lg:gap-8 lg:px-7 [&::-webkit-scrollbar]:hidden" role="group" aria-label="{{ __('site.home.search_tabs') }}">
                    @foreach ($searchTabs as $key => [$label])
                        <button type="button" @click="tab = @js($key)" :aria-pressed="tab === @js($key)" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                class="-mb-px flex min-h-12 shrink-0 items-center border-b-2 border-transparent text-sm font-medium text-muted transition-colors hover:text-charcoal-950 aria-pressed:border-gold-500 aria-pressed:text-charcoal-950">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                {{-- Semua form ditumpuk di satu sel grid dan yang tidak aktif hanya disembunyikan (invisible), bukan dihapus dari tata letak:
                     tinggi panel selalu mengikuti form tertinggi, jadi foto latar tidak membesar/menggeser saat ganti tab. --}}
                <div class="grid">
                @foreach ($searchTabs as $key => [$label, $submit, $action, $cols, $fields])
                    <form method="GET" action="{{ $action }}" onsubmit="dropEmptyFields(this)" role="search" aria-label="{{ __('site.home.search_label', ['what' => strtolower($label)]) }}"
                          @unless ($loop->first) x-cloak @endunless
                          :class="{ 'invisible': tab !== @js($key) }"
                          class="col-start-1 row-start-1 self-start lg:grid {{ $cols }} lg:items-center lg:py-3 lg:pr-3">
                        @foreach ($fields as [$name, $fieldLabel, $options])
                            @php $id = "hero-{$key}-{$name}"; @endphp
                            <div @class(['relative h-16', 'border-t border-charcoal-950/10 lg:border-t-0 lg:border-l' => ! $loop->first])>
                                <label for="{{ $id }}" class="{{ $segmentLabel }}">{{ $fieldLabel }}</label>
                                @if (is_array($options))
                                    <select id="{{ $id }}" name="{{ $name }}" class="{{ $segmentSelect }}">
                                        @foreach ($options as $value => $text)
                                            <option value="{{ $value }}">{{ $text }}</option>
                                        @endforeach
                                    </select>
                                    <x-heroicon-o-chevron-down class="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                                @else
                                    <input id="{{ $id }}" type="search" name="{{ $name }}" placeholder="{{ $options }}" class="{{ $segmentInput }}">
                                @endif
                            </div>
                        @endforeach
                        <div class="border-t border-charcoal-950/10 p-3 lg:border-t-0 lg:p-0 lg:pl-3">
                            <button type="submit" class="btn-ink h-14 w-full lg:w-auto lg:px-8">
                                <x-heroicon-o-magnifying-glass class="size-5 shrink-0" aria-hidden="true" />
                                {{ $submit }}
                            </button>
                        </div>
                    </form>
                @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Kategori aset: pintu masuk utama "Pasar Aset": ubin foto potret per kategori dengan jumlah listing. --}}
    @if ($categories->isNotEmpty())
        <section aria-labelledby="kategori" class="scroll-mt-20">
            <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
                <h2 id="kategori" class="heading text-4xl sm:text-5xl">{{ __('site.home.categories_title') }}</h2>
                <ul @class([
                    'mt-12 grid grid-cols-2 gap-3 sm:gap-5',
                    'lg:grid-cols-4' => $categories->count() >= 4,
                    'lg:grid-cols-3' => $categories->count() === 3,
                ])>
                    @foreach ($categories as $category)
                        <li>
                            <a href="{{ $category['url'] }}"
                               class="group relative isolate flex aspect-[3/4] flex-col justify-end overflow-hidden rounded-sm bg-charcoal-900 p-4 sm:p-6">
                                @if ($category['image'])
                                    <img src="{{ $category['image'] }}" alt="" width="1600" height="1200" loading="lazy" decoding="async"
                                         class="absolute inset-0 -z-10 size-full object-cover transition-transform duration-1000 ease-out-quint group-hover:scale-105 motion-reduce:group-hover:scale-100">
                                @else
                                    <span class="absolute inset-0 -z-10 flex items-center justify-center text-gold-200/60" aria-hidden="true">@svg($category['icon'], 'size-16')</span>
                                @endif
                                <div class="absolute inset-0 -z-10 bg-linear-to-b from-transparent from-35% to-charcoal-950/95" aria-hidden="true"></div>
                                <span class="flex items-end justify-between gap-3">
                                    <span>
                                        <span class="heading block text-[1.75rem] leading-tight sm:text-4xl">{{ $category['label'] }}</span>
                                        <span class="mt-1 block text-[0.8125rem] tabular-nums text-mist">{{ __('site.home.listings', ['count' => $category['total']]) }}</span>
                                    </span>
                                    <x-heroicon-o-arrow-up-right class="mb-1 size-5 shrink-0 text-gold-200 transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:translate-x-0.5" aria-hidden="true" />
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- 3–4. Pilihan & Baru ditambahkan: satu pita terang (redesign Figma). --}}
    @if ($featured->isNotEmpty() || $latest->isNotEmpty())
    <div class="surface-light">
    @if ($featured->isNotEmpty())
        <section aria-labelledby="pilihan" class="pt-20 lg:pt-28"
                 x-data="{ i: 0, n: {{ $featured->count() }}, max: 0, left: 0,
                    {{-- Status tombol & penghitung dibaca dari posisi gulir nyata (bukan indeks tebakan), agar benar di semua lebar layar. --}}
                    step() { const c = $refs.track.children[0]; return c ? c.offsetWidth + parseFloat(getComputedStyle($refs.track).columnGap || 0) : 1 },
                    go(d) { $refs.track.scrollBy({ left: d * this.step(), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }) },
                    sync() { const t = $refs.track; this.max = t.scrollWidth - t.clientWidth; this.left = t.scrollLeft;
                        this.i = this.left >= this.max - 2 ? this.n - 1 : Math.round(this.left / this.step()) } }"
                 x-init="$nextTick(() => sync())" @resize.window.debounce.150ms="sync()">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-4">
                    <h2 id="pilihan" class="heading text-4xl sm:text-5xl">{{ __('site.home.featured_title') }}</h2>
                    <a href="#kategori" aria-label="{{ __('site.home.pick_category_label') }}" class="btn-line min-h-11 px-5 text-sm">
                        {{ __('site.home.pick_category') }}
                        <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" />
                    </a>
                </div>

                <ul x-ref="track" @scroll.debounce.80ms="sync()"
                    class="-mx-4 mt-12 flex snap-x snap-mandatory scroll-px-4 gap-5 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:-mx-6 sm:scroll-px-6 sm:px-6 lg:mx-0 lg:scroll-px-0 lg:px-0 [&::-webkit-scrollbar]:hidden">
                    @foreach ($featured as $listing)
                        @php $cover = $listing->cover(); @endphp
                        <li class="w-[82%] shrink-0 snap-start sm:w-[46%] lg:w-[38%]">
                            <a href="{{ $listing->url() }}"
                               class="group relative isolate flex aspect-[3/4] flex-col justify-end overflow-hidden rounded-sm bg-charcoal-900 p-6 text-offwhite lg:aspect-[4/5] lg:p-8">
                                @if ($cover)
                                    <img src="{{ $cover->getUrl('large') }}" srcset="{{ $cover->getUrl('thumb') }} 640w, {{ $cover->getUrl('large') }} 1600w"
                                         sizes="(min-width: 1024px) 400px, 82vw" width="1600" height="1200" loading="lazy" decoding="async" alt="{{ $listing->displayTitle() }}"
                                         class="absolute inset-0 -z-10 size-full object-cover transition duration-1000 ease-out-quint group-hover:scale-[1.04] motion-reduce:group-hover:scale-100">
                                @endif
                                <div class="absolute inset-0 -z-10 bg-linear-to-t from-charcoal-950 via-charcoal-950/45 to-transparent" aria-hidden="true"></div>
                                {{-- Gradien atas agar label tetap terbaca di atas langit/foto terang. --}}
                                <div class="absolute inset-x-0 top-0 -z-10 h-28 bg-linear-to-b from-charcoal-950/70 to-transparent" aria-hidden="true"></div>

                                {{-- Chip kecil di atas foto: jenis listing, video, dan status (hanya bila bukan "tersedia"). --}}
                                <div class="absolute inset-x-6 top-6 flex flex-wrap items-start gap-1.5 lg:inset-x-8 lg:top-8">
                                    @foreach ($listing->badges() as $badge)
                                        <x-badge tone="white">{{ $badge }}</x-badge>
                                    @endforeach
                                    @if ($listing->hasVideo())
                                        <span class="chip">
                                            <x-heroicon-s-play class="size-3 text-gold-200" aria-hidden="true" />
                                            {{ __('site.gallery.video') }}
                                        </span>
                                    @endif
                                    @if ($listing->isClosed())
                                        <x-badge tone="dark">{{ $listing->status->getLabel() }}</x-badge>
                                    @elseif ($listing->status === \App\Enums\PropertyStatus::Reserved)
                                        <x-badge tone="gold">{{ __('site.listing.booking') }}</x-badge>
                                    @endif
                                </div>

                                <p class="flex items-center gap-1.5 text-[0.8125rem] font-medium text-mist">
                                    <x-heroicon-o-map-pin class="size-4 shrink-0" aria-hidden="true" />
                                    {{ $listing->location() }}
                                </p>
                                <h3 class="heading mt-2 text-3xl leading-tight text-pretty">{{ $listing->displayTitle() }}</h3>
                                <div class="mt-5 flex items-center justify-between gap-4 border-t border-white/15 pt-4">
                                    <p class="text-xl font-semibold tabular-nums">{{ $listing->formattedPrice() }}</p>
                                    {{-- Satu tindakan per kartu: panah bulat emas (seluruh kartu adalah satu tautan). --}}
                                    <span class="btn-round size-11 shrink-0 bg-gold-sheen text-charcoal-950 transition-transform duration-300 group-hover:translate-x-1 motion-reduce:group-hover:translate-x-0" aria-hidden="true">
                                        <x-heroicon-o-arrow-right class="size-5" />
                                    </span>
                                    <span class="sr-only">{{ __('site.home.view_detail') }}</span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($featured->count() > 1)
                    {{-- Kontrol hanya tampil dengan JS; tanpa JS daftar tetap bisa digeser. --}}
                    <div x-cloak x-show="max > 2" class="mt-8 flex items-center justify-between gap-4">
                        <p class="text-sm tabular-nums tracking-[0.2em] text-muted" aria-live="polite">
                            <span class="font-semibold text-charcoal-950" x-text="String(i + 1).padStart(2, '0')">01</span> / {{ str_pad($featured->count(), 2, '0', STR_PAD_LEFT) }}
                        </p>
                        <div class="flex gap-3">
                            <button type="button" @click="go(-1)" :disabled="left <= 2" class="btn-round ring-1 ring-charcoal-950/30 hover:bg-charcoal-950/5" aria-label="{{ __('site.home.previous') }}">
                                <x-heroicon-o-arrow-left class="size-5" aria-hidden="true" />
                            </button>
                            <button type="button" @click="go(1)" :disabled="left >= max - 2" class="btn-round bg-charcoal-950 text-gold-200 hover:bg-charcoal-900" aria-label="{{ __('site.home.next') }}">
                                <x-heroicon-o-arrow-right class="size-5" aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- 4. Baru ditambahkan: pill kategori menyaring kartu di tempat (butuh JS; tanpa JS semua kartu tampil). --}}
    @if ($latest->isNotEmpty())
        <section aria-labelledby="terbaru" x-data="{ pick: 'all' }" class="pt-20 pb-24 lg:pt-28 lg:pb-32">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-5">
                    <h2 id="terbaru" class="heading text-4xl sm:text-5xl">{{ __('site.home.latest_title') }}</h2>
                    @if ($latestPills->count() > 1)
                        <div x-cloak role="group" aria-label="{{ __('site.home.search_tabs') }}" class="-mx-4 flex gap-2 overflow-x-auto px-4 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0 [&::-webkit-scrollbar]:hidden">
                            @foreach (['all' => __('site.catalog.all')] + $latestPills->all() as $key => $pillLabel)
                                <button type="button" @click="pick = @js($key)" :aria-pressed="pick === @js($key)"
                                        class="inline-flex min-h-11 shrink-0 items-center rounded-full border border-charcoal-950/15 px-4 text-[0.8125rem] font-medium transition-colors hover:border-charcoal-950 aria-pressed:border-charcoal-950 aria-pressed:bg-charcoal-950 aria-pressed:text-offwhite">
                                    {{ $pillLabel }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
                <ul class="-mx-4 mt-10 flex snap-x snap-mandatory scroll-px-4 gap-5 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-2 sm:gap-6 sm:overflow-visible sm:px-0 sm:pb-0 lg:grid-cols-3 [&::-webkit-scrollbar]:hidden">
                    @foreach ($latest as $listing)
                        <li x-show="pick === 'all' || pick === @js($categoryKey($listing))" class="w-[82%] shrink-0 snap-start sm:w-auto">
                            <x-listing-card :listing="$listing" />
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
    </div>
    @endif

    @if ($featured->isEmpty())
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <x-empty-state :title="__('site.home.empty_title')" icon="o-home-modern">
                {{ __('site.home.empty_text') }}
            </x-empty-state>
        </div>
    @endif

    {{-- 5. Wilayah: baris utilitas yang rapat (judul kiri, chip kabupaten kanan) di pita putih. --}}
    @if ($regions->isNotEmpty())
        <section aria-labelledby="wilayah" class="surface-white border-t border-charcoal-950/10">
            <div class="mx-auto grid max-w-7xl gap-8 px-4 py-16 sm:px-6 lg:grid-cols-[2fr_3fr] lg:items-center lg:gap-16 lg:px-8 lg:py-20">
                <div>
                    <h2 id="wilayah" class="heading text-4xl">{{ __('site.home.regions_title') }}</h2>
                </div>
                <ul class="flex flex-wrap gap-3">
                    @foreach ($regions as $region)
                        <li>
                            <a href="{{ localized_route('properties.index', ['kabupaten' => $region['regency']->slug()]) }}"
                               class="group flex min-h-12 items-center gap-3 rounded-sm px-4 py-2 ring-1 ring-charcoal-950/15 transition duration-300 hover:ring-charcoal-950">
                                <span class="font-semibold">{{ $region['regency']->getLabel() }}</span>
                                <span class="text-sm tabular-nums text-muted">{{ __('site.home.regions_count', ['count' => $region['total']]) }}</span>
                                <x-heroicon-o-arrow-up-right class="size-4 shrink-0 text-gold-700 transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:translate-x-0.5" aria-hidden="true" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- 6. Cara membeli/menyewa: judul di kiri, tiga langkah berurutan di kanan (angka serif emas). --}}
    <section aria-labelledby="cara">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-20 sm:px-6 lg:grid-cols-[2fr_3fr] lg:gap-16 lg:px-8 lg:py-28">
            <div class="lg:sticky lg:top-28 lg:self-start">
                <h2 id="cara" class="heading text-4xl sm:text-5xl">{{ __('site.home.steps_title') }}</h2>
                <p class="mt-4 max-w-md text-mist">{{ __('site.home.steps_text') }}</p>
            </div>
            <ol class="divide-y divide-white/10 border-y border-white/10">
                @foreach ($steps as $i => [$title, $text])
                    <li class="flex gap-6 py-7 sm:gap-8">
                        <span class="w-12 shrink-0 font-display lining-nums text-5xl leading-none font-medium text-gold-500 tabular-nums" aria-hidden="true">{{ $i + 1 }}</span>
                        <div>
                            <h3 class="text-lg font-semibold"><span class="sr-only">{{ __('site.home.step', ['number' => $i + 1]) }}: </span>{{ $title }}</h3>
                            <p class="mt-2 max-w-md text-mist">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 7. Penutup (redesign Figma "Tanya langsung ke pemiliknya"): foto kiri, judul + daftar kontak WhatsApp kanan. --}}
    <section aria-labelledby="cta" class="border-t border-white/10">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-20 sm:px-6 lg:grid-cols-[0.9fr_1fr] lg:gap-24 lg:px-8 lg:py-28">
            @if ($ctaImage)
                <div class="aspect-[16/10] overflow-hidden rounded-sm lg:aspect-[7/8]">
                    <img src="{{ $ctaImage }}" alt="" width="1600" height="1200" loading="lazy" decoding="async" class="size-full object-cover">
                </div>
            @endif
            <div @class(['lg:col-span-2 lg:max-w-2xl' => ! $ctaImage])>
                <h2 id="cta" class="heading text-4xl sm:text-5xl">{{ __('site.home.cta_lead') }} <span class="italic text-gold-200">{{ __('site.home.cta_accent') }}</span></h2>
                <p class="mt-5 text-lg/relaxed text-mist">{{ __('site.home.cta_text') }}</p>
                <ul class="mt-8 space-y-3">
                    @foreach (WhatsApp::chatLinks(__('site.whatsapp.criteria')) as $link)
                        <li>
                            <a href="{{ $link['url'] }}" target="_blank" rel="noopener nofollow"
                               class="group flex min-h-18 items-center gap-4 rounded-sm bg-charcoal-900/60 px-5 py-3 ring-1 ring-white/12 transition-colors hover:ring-gold-500/70">
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-full ring-1 ring-gold-500/60 text-gold-200">
                                    <x-icon.whatsapp class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold">{{ $link['label'] ?: 'WhatsApp' }}</span>
                                    <span class="block text-sm tabular-nums text-mist">{{ $link['masked'] }}</span>
                                </span>
                                <span class="hidden text-sm font-semibold text-gold-200 sm:inline">{{ __('site.whatsapp.tell_us') }}</span>
                                <x-heroicon-o-arrow-up-right class="size-5 shrink-0 text-gold-200 transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:translate-x-0.5" aria-hidden="true" />
                            </a>
                        </li>
                    @endforeach
                </ul>
                <a href="#kategori" class="mt-6 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-gold-200 hover:text-gold-100">
                    {{ __('site.home.pick_category') }}
                    <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" />
                </a>
            </div>
        </div>
    </section>
@endsection
