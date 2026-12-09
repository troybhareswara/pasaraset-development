{{-- Filter cepat di toolbar tabel listing (lihat App\Filament\Concerns\HasQuickFilters). --}}
@php
    $livewire = \Livewire\Livewire::current();
    $quickFilters = ($livewire && method_exists($livewire, 'getQuickFilters')) ? $livewire->getQuickFilters() : [];

    // Filter lain yang aktif (di luar filter cepat): badge tombol "Filter lain" hanya tampil bila ada.
    $otherActive = $quickFilters
        ? collect($livewire->getTable()->getFilters())
            ->except(array_keys($quickFilters))
            ->filter(fn ($filter) => count($filter->getIndicators()))
            ->count()
        : 0;
@endphp

@if ($quickFilters)
    <div class="pa-quick-filters">
        @foreach ($quickFilters as $name => $filter)
            <label class="pa-quick-filter">
                <span class="fi-sr-only">{{ $filter['label'] }}</span>
                <select wire:model.live="tableFilters.{{ $name }}.value" class="pa-quick-select">
                    <option value="">{{ $filter['label'] }}: Semua</option>
                    @foreach ($filter['options'] as $value => $label)
                        <option value="{{ $value }}">{{ $filter['label'] }}: {{ $label }}</option>
                    @endforeach
                </select>
                <x-filament::icon icon="heroicon-m-chevron-down" class="pa-quick-chevron" />
            </label>
        @endforeach
    </div>

    {{-- Filter yang sudah tampil di toolbar tidak diulang di dropdown "Filter lain". --}}
    <style>
        @foreach (array_keys($quickFilters) as $name)
            .fi-ta-filters .fi-grid-col:has([id="tableFiltersForm.{{ $name }}"]) { display: none; }
        @endforeach
        @if ($otherActive === 0)
            .fi-ta-filters-dropdown .fi-btn-badge-ctn { display: none; }
        @endif
    </style>
@endif
