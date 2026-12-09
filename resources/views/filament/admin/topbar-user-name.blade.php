{{-- Nama pemilik di kiri avatar topbar (redesign Figma). --}}
@if ($user = filament()->auth()->user())
    <span class="pa-topbar-user-name">{{ filament()->getUserName($user) }}</span>
@endif
