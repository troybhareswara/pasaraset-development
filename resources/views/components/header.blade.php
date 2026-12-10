@php
    use App\Support\WhatsApp;

    // Navigasi per kategori aset. Dijual/Disewakan properti kini filter di katalog properti.
    $currentCategory = request()->routeIs('assets.*', 'en.assets.*') ? request()->route('category') : null;
    $nav = [
        ['label' => __('site.nav.properties'), 'href' => localized_route('properties.index'), 'active' => request()->routeIs('properties.*', 'en.properties.*')],
        ...collect(\App\Enums\AssetCategory::cases())->map(fn ($c) => [
            'label' => $c->getLabel(), 'href' => localized_route('assets.index', $c->slug()), 'active' => $currentCategory === $c->slug(),
        ])->all(),
        ['label' => __('site.nav.about'), 'href' => localized_route('about'), 'active' => request()->routeIs('about', 'en.about')],
    ];
    $contactLinks = WhatsApp::chatLinks(__('site.whatsapp.general'));
    // Di beranda header transparan di atas foto hero, lalu solid saat digulir (tanpa JS: selalu solid).
    $overHero = request()->routeIs('home', 'en.home');
@endphp
{{-- Header mengikuti mockup website (PDF hlm. 6–7): logo kiri, navigasi kapital Montserrat dengan pemisah "|", garis tipis di bawah. --}}
<header x-data="{ open: false, top: {{ $overHero ? 'true' : 'false' }} }"
        @if ($overHero) x-init="top = scrollY < 24" @scroll.window.throttle.50ms="top = scrollY < 24" @endif
        @keydown.escape.window="open = false"
        :class="top && ! open ? 'bg-transparent border-white/10' : 'bg-charcoal-950/92 border-white/10 backdrop-blur-md shadow-[0_8px_30px_-14px_rgb(0_0_0/0.65)]'"
        class="sticky top-0 z-30 border-b border-white/10 bg-charcoal-950 transition-[background-color,box-shadow,backdrop-filter] duration-500 ease-out-quint">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:h-20 lg:px-8">
        <a href="{{ localized_route('home') }}" class="-m-1 flex min-h-11 items-center rounded-md p-1" aria-label="{{ __('site.nav.home') }}">
            <x-logo class="h-7 w-auto sm:h-8" />
        </a>

        <div class="flex items-center gap-6">
            <nav aria-label="{{ __('site.nav.main') }}" class="hidden lg:block">
                <ul class="flex items-center">
                    @foreach ($nav as $item)
                        @unless ($loop->first)
                            <li class="px-0.5 text-stone-600 xl:px-1.5" aria-hidden="true">|</li>
                        @endunless
                        <li>
                            <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif
                               @class([
                                   'pa-nav-link inline-flex min-h-11 items-center px-2.5 text-[0.8125rem] font-medium tracking-[0.14em] whitespace-nowrap uppercase transition-colors duration-300 xl:px-3',
                                   'text-gold-300' => $item['active'],
                                   'text-stone-300 hover:text-offwhite' => ! $item['active'],
                               ])>{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <x-language-switch class="hidden lg:flex" />

            <x-whatsapp-button :links="$contactLinks" :label="__('site.nav.contact')" base="btn-outline" icon="size-4" class="hidden px-5 sm:inline-flex" />
            <button type="button" @click="open = ! open" :aria-expanded="open" aria-controls="menu-mobile"
                    class="inline-flex size-11 items-center justify-center rounded-md text-stone-200 hover:bg-white/10 lg:hidden">
                <span class="sr-only" x-text="open ? @js(__('site.nav.close_menu')) : @js(__('site.nav.open_menu'))">{{ __('site.nav.open_menu') }}</span>
                <x-heroicon-o-bars-3 x-show="! open" class="size-6" aria-hidden="true" />
                <x-heroicon-o-x-mark x-show="open" x-cloak class="size-6" aria-hidden="true" />
            </button>
        </div>
    </div>

    <nav id="menu-mobile" x-show="open" x-cloak
         x-transition:enter="transition duration-300 ease-out-quint"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition duration-200 ease-in"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         aria-label="{{ __('site.nav.main') }}" class="border-t border-white/10 bg-charcoal-950/98 backdrop-blur-md lg:hidden">
        <ul class="mx-auto max-w-7xl px-4 py-3 sm:px-6">
            @foreach ($nav as $item)
                <li class="border-b border-white/5 last:border-0">
                    <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif
                       @class([
                           'group flex min-h-12 items-center justify-between px-1 text-sm font-medium tracking-[0.16em] uppercase transition-colors duration-200',
                           'text-gold-300' => $item['active'],
                           'text-stone-200 hover:text-offwhite' => ! $item['active'],
                       ])>
                        {{ $item['label'] }}
                        <x-heroicon-o-arrow-right class="size-4 text-stone-500 transition-transform duration-300 ease-out-quint group-hover:translate-x-1 group-hover:text-gold-300" aria-hidden="true" />
                    </a>
                </li>
            @endforeach
            <li class="flex items-center justify-between border-b border-white/5 py-1 lg:hidden">
                <span class="px-1 text-sm font-medium tracking-[0.16em] text-stone-400 uppercase">{{ __('site.lang.label') }}</span>
                <x-language-switch />
            </li>
            <li class="pt-4 sm:hidden">
                <x-whatsapp-button :links="$contactLinks" :label="__('site.nav.contact')" class="w-full" />
            </li>
        </ul>
    </nav>
</header>
