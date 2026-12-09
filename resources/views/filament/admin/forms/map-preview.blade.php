{{-- Pratinjau titik koordinat di form listing (Google Maps embed, sama dengan halaman publik). --}}
@php
    $hasPoint = is_numeric($lat) && is_numeric($lng);
@endphp

<div class="pa-map-preview">
    @if ($hasPoint)
        <iframe
            src="https://www.google.com/maps?{{ http_build_query(['q' => $lat.','.$lng, 'z' => 15, 'output' => 'embed']) }}"
            title="Pratinjau lokasi"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
        ></iframe>
        <span class="pa-map-caption">{{ $lat }}, {{ $lng }} · Pratinjau titik</span>
    @else
        <div class="pa-map-empty">
            <x-filament::icon icon="heroicon-o-map-pin" class="pa-map-empty-icon" />
            <span>Tempel koordinat untuk melihat titik di peta.</span>
        </div>
    @endif
</div>
