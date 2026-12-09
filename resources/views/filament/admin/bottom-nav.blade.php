{{-- Navigasi bawah versi HP (redesign Figma 08/09). Di desktop disembunyikan; sidebar tetap tersedia lewat tombol menu. --}}
@php
    use App\Filament\Pages\Dashboard;
    use App\Filament\Pages\ManageSettings;
    use App\Filament\Resources\Assets\AssetResource;
    use App\Filament\Resources\Properties\PropertyResource;

    $items = [
        ['label' => 'Dasbor', 'icon' => 'heroicon-o-squares-2x2', 'url' => Dashboard::getUrl(), 'active' => request()->routeIs(Dashboard::getRouteName())],
        ['label' => 'Properti', 'icon' => 'heroicon-o-home', 'url' => PropertyResource::getUrl(), 'active' => request()->routeIs(PropertyResource::getRouteBaseName().'.*')],
        ['label' => 'Aset', 'icon' => 'pa-car', 'url' => AssetResource::getUrl(), 'active' => request()->routeIs(AssetResource::getRouteBaseName().'.*')],
        ['label' => 'Pengaturan', 'icon' => 'heroicon-o-adjustments-vertical', 'url' => ManageSettings::getUrl(), 'active' => request()->routeIs(ManageSettings::getRouteName())],
    ];
@endphp

@auth
    <nav class="pa-bottom-nav" aria-label="Navigasi utama">
        @foreach ($items as $item)
            <a href="{{ $item['url'] }}" @class(['pa-bottom-nav-item', 'is-active' => $item['active']]) @if ($item['active']) aria-current="page" @endif>
                <x-filament::icon :icon="$item['icon']" class="pa-bottom-nav-icon" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
@endauth
