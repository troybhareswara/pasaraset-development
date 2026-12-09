{{-- Bawah sidebar (redesign Figma): tombol "Lihat website" + kartu pemilik (ke Akun saya) dengan tombol keluar. --}}
@php
    $user = filament()->auth()->user();
@endphp

<div class="pa-sidebar-footer">
    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="pa-sidebar-website">
        <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" class="pa-sidebar-website-icon" />
        Lihat website
    </a>

    @if ($user)
        <div class="pa-sidebar-user">
            {{-- Kartu nama membuka halaman Akun saya (ganti nama, email, kata sandi). --}}
            <a href="{{ filament()->getProfileUrl() }}" class="pa-sidebar-user-link" title="Akun saya">
                <x-filament-panels::avatar.user :user="$user" class="pa-sidebar-user-avatar" />
                <div class="pa-sidebar-user-who">
                    <p class="pa-sidebar-user-name">{{ filament()->getUserName($user) }}</p>
                    <p class="pa-sidebar-user-email" title="{{ $user->email }}">{{ $user->email }}</p>
                </div>
            </a>
            <form method="POST" action="{{ filament()->getLogoutUrl() }}">
                @csrf
                <button type="submit" class="pa-sidebar-logout" title="Keluar" aria-label="Keluar">
                    <x-filament::icon icon="heroicon-o-arrow-right-end-on-rectangle" class="pa-sidebar-logout-icon" />
                </button>
            </form>
        </div>
    @endif
</div>
