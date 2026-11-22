@php
    use App\Support\Settings;
    use App\Support\WhatsApp;

    $socials = array_filter([
        'Instagram' => Settings::get('instagram_url'),
        'Facebook' => Settings::get('facebook_url'),
        'TikTok' => Settings::get('tiktok_url'),
    ]);
    $whatsapp = Settings::get('whatsapp_number');
    $hasContact = $whatsapp || Settings::get('phone') || Settings::get('email') || Settings::get('address');
@endphp
<footer class="bg-brand-950 text-stone-300">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-2 lg:grid-cols-4 lg:px-8">
        <div class="lg:col-span-2">
            <x-logo dark class="h-9 w-auto" />
            <p class="mt-3 max-w-sm text-sm">{{ Settings::get('tagline') }}</p>
            @if ($socials)
                <ul class="mt-5 flex flex-wrap gap-2">
                    @foreach ($socials as $label => $url)
                        <li>
                            <a href="{{ $url }}" target="_blank" rel="noopener"
                               class="inline-flex min-h-11 items-center rounded-lg border border-white/15 px-3 text-sm font-medium text-white hover:bg-white/10">
                                {{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if ($hasContact)
        <div>
            <h2 class="text-sm font-semibold text-white">Kontak</h2>
            <ul class="mt-3 space-y-1 text-sm">
                @if ($whatsapp)
                    <li>
                        <a href="{{ WhatsApp::chat() }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-2 hover:text-white">
                            <x-heroicon-o-chat-bubble-left-right class="size-5 shrink-0" aria-hidden="true" />
                            WhatsApp +{{ WhatsApp::normalize($whatsapp) }}
                        </a>
                    </li>
                @endif
                @if ($phone = Settings::get('phone'))
                    <li>
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="inline-flex min-h-11 items-center gap-2 hover:text-white">
                            <x-heroicon-o-phone class="size-5 shrink-0" aria-hidden="true" /> {{ $phone }}
                        </a>
                    </li>
                @endif
                @if ($email = Settings::get('email'))
                    <li>
                        <a href="mailto:{{ $email }}" class="inline-flex min-h-11 items-center gap-2 break-all hover:text-white">
                            <x-heroicon-o-envelope class="size-5 shrink-0" aria-hidden="true" /> {{ $email }}
                        </a>
                    </li>
                @endif
                @if ($address = Settings::get('address'))
                    <li class="flex gap-2 py-2">
                        <x-heroicon-o-map-pin class="size-5 shrink-0" aria-hidden="true" /> <span>{{ $address }}</span>
                    </li>
                @endif
            </ul>
        </div>
        @endif

        <nav aria-label="Navigasi footer" @class(['lg:col-start-4' => ! $hasContact])>
            <h2 class="text-sm font-semibold text-white">Jelajahi</h2>
            <ul class="mt-3 space-y-1 text-sm">
                <li><a href="{{ route('properties.index', ['tipe' => 'jual']) }}" class="inline-flex min-h-11 items-center hover:text-white">Properti dijual</a></li>
                <li><a href="{{ route('properties.index', ['tipe' => 'sewa']) }}" class="inline-flex min-h-11 items-center hover:text-white">Properti disewakan</a></li>
                <li><a href="{{ route('properties.index') }}" class="inline-flex min-h-11 items-center hover:text-white">Semua properti</a></li>
                <li><a href="{{ route('about') }}" class="inline-flex min-h-11 items-center hover:text-white">Tentang kami</a></li>
            </ul>
        </nav>
    </div>
    <div class="border-t border-white/10">
        <p class="mx-auto max-w-7xl px-4 py-5 text-sm sm:px-6 lg:px-8">© {{ now()->year }} {{ Settings::get('site_name') }}. Semua hak dilindungi.</p>
    </div>
</footer>
