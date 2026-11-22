@php
    use App\Support\WhatsApp;

    $onCatalog = request()->routeIs('properties.index');
    $nav = [
        ['label' => 'Dijual', 'href' => route('properties.index', ['tipe' => 'jual']), 'active' => $onCatalog && request('tipe') === 'jual'],
        ['label' => 'Disewakan', 'href' => route('properties.index', ['tipe' => 'sewa']), 'active' => $onCatalog && request('tipe') === 'sewa'],
        ['label' => 'Semua Properti', 'href' => route('properties.index'), 'active' => ($onCatalog && ! request('tipe')) || request()->routeIs('properties.show')],
        ['label' => 'Tentang', 'href' => route('about'), 'active' => request()->routeIs('about')],
    ];
    $contactUrl = WhatsApp::chat('Halo PasarAset, saya ingin bertanya tentang properti.');
@endphp
<header x-data="{ open: false }" @keydown.escape.window="open = false" class="sticky top-0 z-30 border-b border-stone-200 bg-white">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="-m-1 flex min-h-11 items-center rounded-lg p-1" aria-label="Beranda">
            <x-logo />
        </a>

        <nav aria-label="Navigasi utama" class="hidden lg:block">
            <ul class="flex items-center gap-1">
                @foreach ($nav as $item)
                    <li>
                        <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif
                           @class([
                               'inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium transition-colors',
                               'text-brand-700 bg-brand-50' => $item['active'],
                               'text-stone-700 hover:bg-stone-100 hover:text-stone-900' => ! $item['active'],
                           ])>{{ $item['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="flex items-center gap-2">
            <a href="{{ $contactUrl }}" target="_blank" rel="noopener"
               class="hidden min-h-11 items-center gap-2 rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white transition-colors hover:bg-brand-700 sm:inline-flex">
                <x-heroicon-o-chat-bubble-left-right class="size-5" aria-hidden="true" />
                Hubungi Kami
            </a>
            <button type="button" @click="open = ! open" :aria-expanded="open" aria-controls="menu-mobile"
                    class="inline-flex size-11 items-center justify-center rounded-lg text-stone-700 hover:bg-stone-100 lg:hidden">
                <span class="sr-only" x-text="open ? 'Tutup menu' : 'Buka menu'">Buka menu</span>
                <x-heroicon-o-bars-3 x-show="! open" class="size-6" aria-hidden="true" />
                <x-heroicon-o-x-mark x-show="open" x-cloak class="size-6" aria-hidden="true" />
            </button>
        </div>
    </div>

    <nav id="menu-mobile" x-show="open" x-cloak x-transition.opacity aria-label="Navigasi utama" class="border-t border-stone-200 bg-white lg:hidden">
        <ul class="mx-auto max-w-7xl space-y-1 px-4 py-3 sm:px-6">
            @foreach ($nav as $item)
                <li>
                    <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif
                       @class([
                           'flex min-h-11 items-center rounded-lg px-3 font-medium',
                           'bg-brand-50 text-brand-700' => $item['active'],
                           'text-stone-800 hover:bg-stone-100' => ! $item['active'],
                       ])>{{ $item['label'] }}</a>
                </li>
            @endforeach
            <li class="pt-2 sm:hidden">
                <a href="{{ $contactUrl }}" target="_blank" rel="noopener"
                   class="flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand-600 px-4 font-semibold text-white hover:bg-brand-700">
                    <x-heroicon-o-chat-bubble-left-right class="size-5" aria-hidden="true" />
                    Hubungi Kami
                </a>
            </li>
        </ul>
    </nav>
</header>
