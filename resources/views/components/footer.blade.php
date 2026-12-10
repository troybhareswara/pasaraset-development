@php
    use App\Support\Settings;
    use App\Support\WhatsApp;

    $socials = array_filter([
        'Instagram' => Settings::get('instagram_url'),
        'Facebook' => Settings::get('facebook_url'),
        'TikTok' => Settings::get('tiktok_url'),
    ]);
    $whatsapp = WhatsApp::contacts();
    // Kolom Wilayah (redesign Figma): hanya kabupaten yang punya properti aktif (tersedia/booking), terbanyak dulu.
    $regions = \App\Models\Property::whereIn('status', [\App\Enums\PropertyStatus::Available, \App\Enums\PropertyStatus::Reserved])
        ->toBase()->selectRaw('regency, count(*) as total')->groupBy('regency')->orderByDesc('total')
        ->pluck('regency')->map(fn ($regency) => \App\Enums\BaliRegency::from($regency));
    $hasContact = $whatsapp || Settings::get('phone') || Settings::get('email') || Settings::get('address');
@endphp
<footer class="relative bg-charcoal-950 text-mist">
    {{-- Garis emas tipis sebagai pemisah dari konten (seluruh situs gelap). --}}
    <div class="h-px bg-white/10" aria-hidden="true"></div>
    <div class="mx-auto grid max-w-7xl grid-cols-2 gap-x-6 gap-y-10 px-4 pt-14 pb-12 sm:px-6 sm:pt-20 sm:pb-16 md:gap-12 lg:grid-cols-4 lg:gap-10 lg:px-8">
        <div class="col-span-2 md:col-span-1">
            <x-logo variant="stacked" class="h-16 w-auto" />
            <p class="mt-6 max-w-sm text-sm/relaxed text-mist">{{ Settings::text('tagline') }}</p>
            @if ($socials)
                <ul class="mt-5 flex flex-wrap gap-2">
                    @foreach ($socials as $label => $url)
                        <li>
                            <a href="{{ $url }}" target="_blank" rel="noopener"
                               class="inline-flex min-h-11 items-center rounded-sm border border-white/15 px-4 text-[0.8125rem] font-medium text-offwhite transition-colors hover:border-gold-500 hover:text-gold-200">
                                {{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <nav aria-label="{{ __('site.nav.footer') }}">
            <h2 class="text-base font-semibold text-offwhite">{{ __('site.footer.explore') }}</h2>
            <ul class="mt-4 space-y-1 text-sm">
                <li><a href="{{ localized_route('properties.index', ['tipe' => 'jual']) }}" class="inline-flex min-h-11 items-center transition-colors duration-200 hover:text-gold-200">{{ __('site.footer.properties_sale') }}</a></li>
                <li><a href="{{ localized_route('properties.index', ['tipe' => 'sewa']) }}" class="inline-flex min-h-11 items-center transition-colors duration-200 hover:text-gold-200">{{ __('site.footer.properties_rent') }}</a></li>
                @foreach (\App\Enums\AssetCategory::cases() as $category)
                    <li><a href="{{ localized_route('assets.index', $category->slug()) }}" class="inline-flex min-h-11 items-center transition-colors duration-200 hover:text-gold-200">{{ $category->getLabel() }}</a></li>
                @endforeach
                <li><a href="{{ localized_route('about') }}" class="inline-flex min-h-11 items-center transition-colors duration-200 hover:text-gold-200">{{ __('site.footer.about') }}</a></li>
            </ul>
        </nav>

        @if ($regions->isNotEmpty())
        <div>
            <h2 class="text-base font-semibold text-offwhite">{{ __('site.footer.regions') }}</h2>
            <ul class="mt-4 space-y-1 text-sm">
                @foreach ($regions as $regency)
                    <li><a href="{{ localized_route('properties.index', ['kabupaten' => $regency->slug()]) }}" class="inline-flex min-h-11 items-center transition-colors duration-200 hover:text-gold-200">{{ $regency->getLabel() }}</a></li>
                @endforeach
            </ul>
        </div>
        @endif

        @if ($hasContact)
        <div class="col-span-2 md:col-span-1">
            <h2 class="text-base font-semibold text-offwhite">{{ __('site.footer.contact') }}</h2>
            <ul class="mt-4 space-y-1 text-sm">
                @foreach ($whatsapp as $i => $contact)
                    <li>
                        <a href="{{ WhatsApp::chat(null, $i) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-2 transition-colors duration-200 hover:text-gold-200">
                            <x-icon.whatsapp class="size-5 shrink-0 text-gold-200" />
                            {{ $contact['label'] ?: 'WhatsApp' }} +{{ $contact['number'] }}
                        </a>
                    </li>
                @endforeach
                @if ($phone = Settings::get('phone'))
                    <li>
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="inline-flex min-h-11 items-center gap-2 transition-colors duration-200 hover:text-gold-200">
                            <x-heroicon-o-phone class="size-5 shrink-0" aria-hidden="true" /> {{ $phone }}
                        </a>
                    </li>
                @endif
                @if ($email = Settings::get('email'))
                    <li>
                        <a href="mailto:{{ $email }}" class="inline-flex min-h-11 items-center gap-2 break-all transition-colors duration-200 hover:text-gold-200">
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
    </div>
    <div class="border-t border-white/10">
        <p class="mx-auto max-w-7xl px-4 py-6 text-[0.8125rem] text-mist sm:px-6 lg:px-8">© {{ now()->year }} {{ Settings::get('site_name') }}. {{ __('site.footer.rights') }}</p>
    </div>
</footer>
