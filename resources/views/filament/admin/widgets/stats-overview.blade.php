{{-- Kartu statistik dasbor (redesign Figma 02 desktop, 08 HP). --}}
<x-filament-widgets::widget class="pa-stats-widget">
    <div class="pa-stats">
        <article class="pa-stat pa-stat-dark">
            <p class="pa-stat-label">Listing tersedia</p>
            <p class="pa-stat-value">{{ $available['value'] }}</p>
            <p class="pa-stat-note" title="{{ $available['note'] }}">{{ $available['note'] }}</p>

            {{-- HP: bilah komposisi properti vs aset lain. --}}
            @php
                $total = max(1, $available['value']);
            @endphp
            <div class="pa-stat-split" aria-hidden="true">
                <span style="width: {{ round($available['properties'] / $total * 100, 1) }}%"></span>
                <span></span>
            </div>
            <p class="pa-stat-legend" aria-hidden="true">
                <span><i class="pa-dot pa-dot-gold"></i>Properti {{ $available['properties'] }}</span>
                <span><i class="pa-dot pa-dot-dim"></i>Mobil, motor &amp; lainnya {{ $available['others'] }}</span>
            </p>
        </article>

        <article class="pa-stat">
            <p class="pa-stat-label"><i class="pa-dot pa-dot-gold-dark"></i>Booking</p>
            <p class="pa-stat-value">{{ $reserved['value'] }}</p>
            <p class="pa-stat-note" title="{{ $reserved['note'] }}">{{ $reserved['note'] }}</p>
        </article>

        <article class="pa-stat">
            <p class="pa-stat-label"><i class="pa-dot pa-dot-mist"></i>Terjual / Tersewa</p>
            <p class="pa-stat-value">{{ $closed['value'] }}</p>
            <p class="pa-stat-note" title="{{ $closed['note'] }}">{{ $closed['note'] }}</p>
        </article>

        <article class="pa-stat">
            <p class="pa-stat-label">
                <x-filament::icon icon="heroicon-o-eye" class="pa-stat-icon" />
                Total dilihat
            </p>
            <p class="pa-stat-value">{{ $views['value'] }}</p>
            <p class="pa-stat-note" title="{{ $views['note'] }}">{{ $views['note'] }}</p>
        </article>

        <article class="pa-stat">
            <p class="pa-stat-label">
                <x-filament::icon icon="heroicon-o-chat-bubble-oval-left" class="pa-stat-icon pa-stat-icon-gold" />
                Klik WhatsApp
            </p>
            <p class="pa-stat-value">{{ $clicks['value'] }}</p>
            <p class="pa-stat-note" title="{{ $clicks['note'] }}">{{ $clicks['note'] }}</p>
        </article>
    </div>
</x-filament-widgets::widget>
