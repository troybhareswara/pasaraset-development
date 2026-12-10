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
    // "Lihat semua" di Baru ditambahkan mengikuti pill yang aktif.
    $pillUrls = ['all' => localized_route('properties.index'), 'properti' => localized_route('properties.index')]
        + collect(AssetCategory::cases())->mapWithKeys(fn ($c) => [$c->slug() => localized_route('assets.index', $c->slug())])->all();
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
            <div class="absolute inset-0 -z-10 bg-linear-to-t from-charcoal-950 via-charcoal-950/80 to-charcoal-950/70 sm:via-charcoal-950/55 sm:to-charcoal-950/40" aria-hidden="true"></div>
            <div class="absolute inset-0 -z-10 hidden bg-linear-to-r from-charcoal-950/90 via-charcoal-950/50 to-transparent sm:block" aria-hidden="true"></div>
        @else
            <div class="absolute inset-0 -z-10 bg-[radial-gradient(70rem_40rem_at_80%_10%,var(--color-charcoal-800),transparent)]" aria-hidden="true"></div>
        @endif

        <div class="mx-auto w-full max-w-7xl px-4 pt-36 pb-12 sm:px-6 sm:pb-16 lg:px-8 lg:pb-20">
            <div class="max-w-3xl">
                @if ($activeTotal)
                    <p class="mb-6 flex animate-rise items-center gap-3.5 text-sm font-medium text-gold-200">
                        <span class="h-px w-10 origin-left animate-line-draw bg-gold-500" aria-hidden="true"></span>
                        {{ __('site.home.active_listings', ['count' => $activeTotal]) }}
                    </p>
                @endif
                <h1 class="heading animate-rise text-[clamp(2.75rem,1.4rem+5vw,5rem)] leading-[1.04] [animation-delay:60ms]">
                    {{ $heroLead }}
                    @if ($heroAccent)
                        <span class="block italic text-gold-200">{{ $heroAccent }}</span>
                    @endif
                </h1>
                @if ($subtitle = Settings::text('hero_subtitle'))
                    <p class="mt-6 max-w-xl animate-rise text-base/relaxed text-mist [animation-delay:120ms] sm:text-lg/relaxed">{{ $subtitle }}</p>
                @endif
                <div class="mt-8 flex animate-rise flex-wrap gap-3 [animation-delay:170ms]">
                    <a href="#kategori" class="btn-primary px-7">{{ __('site.home.pick_category') }}</a>
                    <x-whatsapp-button :links="$contactLinks" base="btn-outline" icon="size-[1.125rem]" class="px-6" />
                </div>
            </div>

            {{-- Pencarian: panel putih, tab kategori di atas, segmen bergaris tipis, tombol tinta. Tetap CTA utama (pola marketplace). --}}
            <div x-data="{ tab: 'properti' }" class="surface-white mt-14 animate-rise rounded-sm shadow-[0_24px_60px_-20px] shadow-black/60 [animation-delay:220ms]">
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
                          :class="tab === @js($key) ? 'opacity-100 translate-y-0' : 'invisible pointer-events-none opacity-0 translate-y-1.5'"
                          class="col-start-1 row-start-1 self-start transition-[opacity,transform,visibility] duration-300 ease-out-quint lg:grid {{ $cols }} lg:items-center lg:py-3 lg:pr-3">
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

    {{-- 2. Kategori aset: pintu masuk utama "Pasar Aset": ubin foto per kategori dengan jumlah listing.
         Rasio 4:3 sama dengan foto listing (konversi "large"), jadi foto tampil utuh tanpa terpotong; label di bawah foto. --}}
    @if ($categories->isNotEmpty())
        <section aria-labelledby="kategori" class="scroll-mt-20">
            <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
                <h2 id="kategori" data-reveal class="heading text-4xl sm:text-5xl">{{ __('site.home.categories_title') }}</h2>
                <ul @class([
                    'mt-12 grid grid-cols-2 gap-x-3 gap-y-6 sm:gap-x-5 sm:gap-y-8',
                    'lg:grid-cols-4' => $categories->count() >= 4,
                    'lg:grid-cols-3' => $categories->count() === 3,
                ])>
                    @foreach ($categories as $category)
                        <li data-reveal data-reveal-delay="{{ ($loop->index % 4) * 70 }}">
                            <a href="{{ $category['url'] }}" class="group block">
                                <span class="relative block aspect-[4/3] overflow-hidden rounded-sm bg-charcoal-900 ring-1 ring-white/10 transition-colors duration-500 group-hover:ring-gold-500/45">
                                    @if ($category['image'])
                                        <img src="{{ $category['image'] }}" alt="" width="1600" height="1200" loading="lazy" decoding="async"
                                             class="size-full object-cover transition-transform duration-1000 ease-out-quint group-hover:scale-105 motion-reduce:group-hover:scale-100">
                                    @else
                                        <span class="flex size-full items-center justify-center text-gold-200/60" aria-hidden="true">@svg($category['icon'], 'size-16')</span>
                                    @endif
                                </span>
                                {{-- Label di bawah foto (bukan di atasnya): foto tampil bersih dan teks selalu terbaca, apa pun warna fotonya. --}}
                                <span class="mt-3 flex items-end justify-between gap-3 sm:mt-4">
                                    <span class="min-w-0">
                                        <span class="heading block text-xl leading-tight transition-colors group-hover:text-gold-200 sm:text-3xl">{{ $category['label'] }}</span>
                                        <span class="mt-0.5 block text-xs tabular-nums text-mist sm:mt-1 sm:text-[0.8125rem]">{{ __('site.home.listings', ['count' => $category['total']]) }}</span>
                                    </span>
                                    <x-heroicon-o-arrow-up-right class="mb-1 size-4 shrink-0 text-gold-200 transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:translate-x-0.5 sm:size-5" aria-hidden="true" />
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
        {{-- Pilihan minggu ini (redesign Figma): satu kartu besar, foto kiri dan ringkasan kanan. Listing pilihan lain bergantian lewat tombol panah. --}}
        <section aria-labelledby="pilihan" class="pt-20 lg:pt-28"
                 x-data="{ i: 0, n: {{ $featured->count() }}, go(d) { this.i = (this.i + d + this.n) % this.n } }">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div data-reveal class="flex flex-wrap items-end justify-between gap-x-8 gap-y-4">
                    <h2 id="pilihan" class="heading text-4xl sm:text-5xl">{{ __('site.home.featured_title') }}</h2>
                    <a href="{{ localized_route('properties.index') }}" class="btn-line min-h-11 px-5 text-sm">{{ __('site.home.open_catalog') }}</a>
                </div>

                <div data-reveal="fade" data-reveal-delay="80" class="mt-10 grid lg:mt-12">
                    @foreach ($featured as $listing)
                        @php
                            $cover = $listing->cover();
                            $isProperty = $listing instanceof Property;
                            $specs = collect($listing->cardSpecs())->take(3)
                                ->map(fn ($spec) => [$spec['label'], preg_replace('/\s*\(.*\)$/u', '', $spec['value'] ?? $spec['card'])]);
                        @endphp
                        <article x-show="i === {{ $loop->index }}" @unless ($loop->first) x-cloak @endunless
                                 x-transition:enter="transition duration-500 ease-out-quint"
                                 x-transition:enter-start="opacity-0 translate-y-1.5"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 class="col-start-1 row-start-1 grid overflow-hidden rounded-sm bg-white text-charcoal-950 ring-1 ring-charcoal-950/10 lg:grid-cols-[1.25fr_1fr]">
                            <a href="{{ $listing->url() }}" tabindex="-1" aria-hidden="true" class="group relative block aspect-[4/3] overflow-hidden bg-charcoal-900 lg:aspect-auto lg:min-h-[30rem]">
                                @if ($cover)
                                    <img src="{{ $cover->getUrl('large') }}" srcset="{{ $cover->getUrl('thumb') }} 640w, {{ $cover->getUrl('large') }} 1600w"
                                         sizes="(min-width: 1024px) 720px, 100vw" width="1600" height="1200" loading="lazy" decoding="async" alt=""
                                         class="absolute inset-0 size-full object-cover transition duration-1000 ease-out-quint group-hover:scale-[1.03] motion-reduce:group-hover:scale-100">
                                @endif
                                @if ($listing->hasVideo())
                                    <span class="chip absolute bottom-4 left-4">
                                        <x-heroicon-s-play class="size-3 text-gold-200" aria-hidden="true" />
                                        {{ __('site.gallery.video') }}
                                    </span>
                                @endif
                            </a>

                            <div class="flex flex-col justify-center p-6 sm:p-10 lg:p-12">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                                    <x-badge tone="gold">{{ __('site.home.featured_badge') }}</x-badge>
                                    @if ($listing->status === \App\Enums\PropertyStatus::Reserved)
                                        <x-badge tone="booking">{{ __('site.listing.booking') }}</x-badge>
                                    @endif
                                    <span class="text-[0.8125rem] text-muted">{{ implode(' · ', $listing->badges()) }}</span>
                                </div>
                                <h3 class="heading mt-4 text-3xl leading-tight text-pretty sm:text-4xl">
                                    <a href="{{ $listing->url() }}" class="hover:text-gold-800">{{ $listing->displayTitle() }}</a>
                                </h3>
                                <p class="mt-3 flex items-center gap-1.5 text-[0.8125rem] font-medium text-muted">
                                    <x-heroicon-o-map-pin class="size-4 shrink-0" aria-hidden="true" />
                                    {{ $listing->location() }}
                                </p>
                                <p class="mt-6 flex flex-wrap items-baseline gap-x-2">
                                    <span class="text-3xl font-semibold tabular-nums">{{ $isProperty ? Money::short($listing->price) : $listing->formattedPrice() }}</span>
                                    <span class="text-sm text-muted">{{ collect([$isProperty ? ltrim($listing->price_unit->suffix(), '/') : null, $listing->is_negotiable ? strtolower(__('site.listing.nego')) : null])->filter()->implode(' · ') }}</span>
                                </p>
                                @if ($specs->isNotEmpty())
                                    <dl class="mt-6 grid grid-cols-3 gap-4 border-t border-charcoal-950/10 pt-5">
                                        @foreach ($specs as [$specLabel, $specValue])
                                            <div>
                                                <dt class="text-xs text-muted">{{ $specLabel }}</dt>
                                                <dd class="mt-1 font-semibold tabular-nums">{{ $specValue }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                @endif
                                <div class="mt-8 flex flex-wrap gap-3">
                                    <x-whatsapp-button :links="WhatsApp::listingLinks($listing)" class="px-6" />
                                    <a href="{{ $listing->url() }}" class="btn-line px-6">{{ __('site.home.view_detail') }}</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($featured->count() > 1)
                    {{-- Kontrol hanya tampil dengan JS; tanpa JS kartu pertama yang tampil. --}}
                    <div x-cloak class="mt-6 flex items-center justify-between gap-4">
                        <p class="text-sm tabular-nums tracking-[0.2em] text-muted" aria-live="polite">
                            <span class="font-semibold text-charcoal-950" x-text="String(i + 1).padStart(2, '0')">01</span> / {{ str_pad($featured->count(), 2, '0', STR_PAD_LEFT) }}
                        </p>
                        <div class="flex gap-3">
                            <button type="button" @click="go(-1)" class="group btn-round ring-1 ring-charcoal-950/30 hover:bg-charcoal-950/5" aria-label="{{ __('site.home.previous') }}">
                                <x-heroicon-o-arrow-left class="size-5 transition-transform duration-300 ease-out-quint group-hover:-translate-x-0.5" aria-hidden="true" />
                            </button>
                            <button type="button" @click="go(1)" class="group btn-round bg-charcoal-950 text-gold-200 hover:bg-charcoal-900" aria-label="{{ __('site.home.next') }}">
                                <x-heroicon-o-arrow-right class="size-5 transition-transform duration-300 ease-out-quint group-hover:translate-x-0.5" aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- 4. Baru ditambahkan: pill kategori menyaring kartu di tempat (butuh JS; tanpa JS semua kartu tampil). --}}
    @if ($latest->isNotEmpty())
        <section aria-labelledby="terbaru" x-data="{ pick: 'all' }" class="pt-16 pb-24 lg:pt-20 lg:pb-32">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                {{-- Redesign Figma: judul sans kecil dengan pill kategori di sampingnya, "Lihat semua" di kanan. --}}
                <div data-reveal class="flex flex-wrap items-center justify-between gap-x-8 gap-y-4">
                    <div class="flex min-w-0 flex-wrap items-center gap-x-7 gap-y-4">
                        <h2 id="terbaru" class="text-[1.375rem] font-semibold">{{ __('site.home.latest_title') }}</h2>
                        @if ($latestPills->count() > 1)
                            <div x-cloak role="group" aria-label="{{ __('site.home.search_tabs') }}" class="-mx-4 flex max-w-[calc(100%+2rem)] gap-2 overflow-x-auto px-4 [scrollbar-width:none] sm:mx-0 sm:max-w-full sm:flex-wrap sm:px-0 [&::-webkit-scrollbar]:hidden">
                                @foreach (['all' => __('site.catalog.all')] + $latestPills->all() as $key => $pillLabel)
                                    <button type="button" @click="pick = @js($key)" :aria-pressed="pick === @js($key)"
                                            class="inline-flex min-h-11 shrink-0 items-center rounded-full border border-charcoal-950/15 px-4 text-[0.8125rem] font-medium transition-colors duration-200 hover:border-charcoal-950 aria-pressed:border-charcoal-950 aria-pressed:bg-charcoal-950 aria-pressed:text-offwhite">
                                        {{ $pillLabel }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <a href="{{ $pillUrls['all'] }}" :href="@js($pillUrls)[pick] ?? @js($pillUrls['all'])"
                       class="group inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-gold-700 transition-colors hover:text-gold-800">
                        {{ __('site.home.see_all') }}
                        <x-heroicon-o-arrow-right class="size-4 transition-transform duration-300 ease-out-quint group-hover:translate-x-1" aria-hidden="true" />
                    </a>
                </div>
                <ul class="-mx-4 mt-10 flex snap-x snap-mandatory scroll-px-4 gap-5 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-2 sm:gap-6 sm:overflow-visible sm:px-0 sm:pb-0 lg:grid-cols-3 [&::-webkit-scrollbar]:hidden">
                    @foreach ($latest as $listing)
                        <li x-show="pick === 'all' || pick === @js($categoryKey($listing))"
                            x-transition:enter="transition duration-350 ease-out-quint"
                            x-transition:enter-start="opacity-0 scale-[0.985]"
                            x-transition:enter-end="opacity-100 scale-100"
                            data-reveal data-reveal-delay="{{ ($loop->index % 3) * 70 }}"
                            class="w-[88%] shrink-0 snap-start sm:w-auto">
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

    {{-- Wilayah pindah ke kolom footer, langkah membeli digabung ke bagian penutup (redesign Figma). --}}
    {{-- 7. Penutup (redesign Figma "Tanya langsung ke pemiliknya"): foto kiri, judul + daftar kontak WhatsApp kanan. --}}
    <section aria-labelledby="cta" class="border-t border-white/10">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-20 sm:px-6 lg:grid-cols-[0.9fr_1fr] lg:gap-24 lg:px-8 lg:py-28">
            @if ($ctaImage)
                <div data-reveal="scale" class="aspect-[16/10] overflow-hidden rounded-sm lg:aspect-[7/8]">
                    <img src="{{ $ctaImage }}" alt="" width="1600" height="1200" loading="lazy" decoding="async" class="size-full object-cover">
                </div>
            @endif
            <div data-reveal data-reveal-delay="80" @class(['lg:col-span-2 lg:max-w-2xl' => ! $ctaImage])>
                <h2 id="cta" class="heading text-4xl sm:text-5xl">{{ __('site.home.cta_lead') }} <span class="italic text-gold-200">{{ __('site.home.cta_accent') }}</span></h2>
                <p class="mt-5 text-lg/relaxed text-mist">{{ __('site.home.cta_text') }}</p>
                <ul class="mt-8 space-y-3">
                    @foreach (WhatsApp::chatLinks(__('site.whatsapp.criteria')) as $link)
                        <li>
                            <a href="{{ $link['url'] }}" target="_blank" rel="noopener nofollow"
                               class="group flex min-h-18 items-center gap-4 rounded-sm bg-charcoal-900/60 px-5 py-3 ring-1 ring-white/12 transition-[border-color,background-color,transform,box-shadow] duration-300 ease-out-quint hover:-translate-y-0.5 hover:bg-charcoal-900/90 hover:ring-gold-500/70 hover:shadow-[0_14px_32px_-16px_rgb(0_0_0/0.65)] motion-reduce:hover:translate-y-0">
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-full font-semibold text-gold-200 ring-1 ring-gold-500/60 transition-colors duration-300 group-hover:bg-gold-500/15" aria-hidden="true">
                                    {{ mb_strtoupper(mb_substr($link['label'] ?: 'W', 0, 1)) }}
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold">{{ $link['label'] ?: 'WhatsApp' }}</span>
                                    <span class="block text-sm tabular-nums text-mist">{{ $link['masked'] }}</span>
                                </span>
                                <span class="inline-flex min-h-10 shrink-0 items-center gap-2 rounded-sm px-4 text-sm font-semibold text-gold-200 ring-1 ring-gold-500/50 transition-colors duration-300 group-hover:bg-gold-500/15">
                                    <x-icon.whatsapp class="size-4" />
                                    {{ __('site.whatsapp.chat') }}
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                {{-- Tiga langkah membeli/menyewa, ringkas dalam satu baris (redesign Figma). --}}
                <h3 class="sr-only">{{ __('site.home.steps_title') }}</h3>
                <ol class="mt-8 grid gap-3 border-t border-white/10 pt-6 sm:flex sm:flex-wrap sm:gap-x-8">
                    @foreach ($steps as $i => [$stepTitle])
                        <li data-reveal data-reveal-delay="{{ 120 + ($i * 70) }}" class="flex items-center gap-3 text-sm text-offwhite">
                            <span class="font-display text-3xl leading-none font-medium text-gold-500 lining-nums" aria-hidden="true">{{ $i + 1 }}</span>
                            <span><span class="sr-only">{{ __('site.home.step', ['number' => $i + 1]) }}: </span>{{ $stepTitle }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>
@endsection
