{{-- Login admin (redesign Figma 01): kiri foto + tagline, kanan form. --}}
<div class="pa-login">
    <aside class="pa-login-aside" style="background-image: url('{{ asset('images/admin-login.webp') }}')">
        <div class="pa-login-aside-shade" aria-hidden="true"></div>

        <a href="{{ route('home') }}" class="pa-login-brand">
            <img
                src="{{ \App\Support\Settings::url('logo_dark') ?? \App\Support\Settings::url('logo') ?? asset('images/brand/logo-horizontal-white.webp') }}"
                alt="{{ \App\Support\Settings::get('site_name') }}"
            />
        </a>

        <div class="pa-login-quote">
            <p class="pa-login-kicker">Panel pemilik</p>
            <h2 class="pa-login-title">Kelola semua aset Anda dari satu tempat.</h2>
            <p class="pa-login-sub">Properti, mobil, motor, dan aset lainnya. Foto, harga, status, dan kontak WhatsApp yang tampil di website.</p>
        </div>
    </aside>

    <div class="pa-login-main">
        {{-- HP: foto disembunyikan, logo tampil di pita gelap atas. --}}
        <a href="{{ route('home') }}" class="pa-login-mobile-brand">
            <img
                src="{{ \App\Support\Settings::url('logo_dark') ?? \App\Support\Settings::url('logo') ?? asset('images/brand/logo-horizontal-white.webp') }}"
                alt="{{ \App\Support\Settings::get('site_name') }}"
            />
        </a>

        <x-filament-panels::page.simple class="pa-login-page">
            {{ $this->content }}

            <a href="{{ route('home') }}" class="pa-login-back">
                <x-filament::icon icon="heroicon-o-arrow-left" class="pa-login-back-icon" />
                Kembali ke website
            </a>
        </x-filament-panels::page.simple>
    </div>
</div>
