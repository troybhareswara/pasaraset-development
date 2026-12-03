@php
    use App\Support\WhatsApp;

    // Navigasi per kategori aset. Dijual/Disewakan properti kini filter di katalog properti.
    $currentCategory = request()->routeIs('assets.*') ? request()->route('category') : null;
    $nav = [
        ['label' => __('site.nav.properties'), 'href' => route('properties.index'), 'active' => request()->routeIs('properties.*')],
        ...collect(\App\Enums\AssetCategory::cases())->map(fn ($c) => [
            'label' => $c->getLabel(), 'href' => route('assets.index', $c->slug()), 'active' => $currentCategory === $c->slug(),
        ])->all(),
        ['label' => __('site.nav.about'), 'href' => route('about'), 'active' => request()->routeIs('about')],
    ];
    $contactUrl = WhatsApp::chat(__('site.whatsapp.general'));
    // Di beranda header transparan di atas foto hero, lalu solid saat digulir (tanpa JS: selalu solid).
    $overHero = request()->routeIs('home');
@endphp
{{-- Header mengikuti mockup website (PDF hlm. 6–7): logo kiri, navigasi kapital Montserrat dengan pemisah "|", garis tipis di bawah. --}}
<header x-data="{ open: false, top: {{ $overHero ? 'true' : 'false' }} }"
        @if ($overHero) x-init="top = scrollY < 24" @scroll.window.throttle.50ms="top = scrollY < 24" @endif
        @keydown.escape.window="open = false"
        :class="top && ! open ? 'bg-transparent' : 'bg-charcoal-950'"
        class="sticky top-0 z-30 border-b border-white/10 bg-charcoal-950 transition-colors duration-500">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:h-20 lg:px-8">
        <a href="{{ route('home') }}" class="-m-1 flex min-h-11 items-center rounded-md p-1" aria-label="{{ __('site.nav.home') }}">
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
                                   'inline-flex min-h-11 items-center px-2.5 text-[0.8125rem] font-medium tracking-[0.14em] whitespace-nowrap uppercase transition-colors duration-300 xl:px-3',
                                   'text-gold-300' => $item['active'],
                                   'text-stone-300 hover:text-offwhite' => ! $item['active'],
                               ])>{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <a href="{{ $contactUrl }}" target="_blank" rel="noopener" class="btn-outline hidden px-5 sm:inline-flex">
                <x-icon.whatsapp class="size-4" />
                {{ __('site.nav.contact') }}
            </a>
            <button type="button" @click="open = ! open" :aria-expanded="open" aria-controls="menu-mobile"
                    class="inline-flex size-11 items-center justify-center rounded-md text-stone-200 hover:bg-white/10 lg:hidden">
                <span class="sr-only" x-text="open ? @js(__('site.nav.close_menu')) : @js(__('site.nav.open_menu'))">{{ __('site.nav.open_menu') }}</span>
                <x-heroicon-o-bars-3 x-show="! open" class="size-6" aria-hidden="true" />
                <x-heroicon-o-x-mark x-show="open" x-cloak class="size-6" aria-hidden="true" />
            </button>
        </div>
    </div>

    <nav id="menu-mobile" x-show="open" x-cloak x-transition.opacity aria-label="{{ __('site.nav.main') }}" class="border-t border-white/10 bg-charcoal-950 lg:hidden">
        <ul class="mx-auto max-w-7xl px-4 py-3 sm:px-6">
            @foreach ($nav as $item)
                <li class="border-b border-white/5 last:border-0">
                    <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif
                       @class([
                           'flex min-h-12 items-center justify-between px-1 text-sm font-medium tracking-[0.16em] uppercase',
                           'text-gold-300' => $item['active'],
                           'text-stone-200 hover:text-offwhite' => ! $item['active'],
                       ])>
                        {{ $item['label'] }}
                        <x-heroicon-o-arrow-right class="size-4 text-stone-500" aria-hidden="true" />
                    </a>
                </li>
            @endforeach
            <li class="pt-4 sm:hidden">
                <a href="{{ $contactUrl }}" target="_blank" rel="noopener" class="btn-primary w-full">
                    <x-icon.whatsapp class="size-5" />
                    {{ __('site.nav.contact') }}
                </a>
            </li>
        </ul>
    </nav>
</header>
