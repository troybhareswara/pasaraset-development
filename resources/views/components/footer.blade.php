@php
    use App\Support\Settings;
    use App\Support\WhatsApp;

    $socials = array_filter([
        'Instagram' => Settings::get('instagram_url'),
        'Facebook' => Settings::get('facebook_url'),
        'TikTok' => Settings::get('tiktok_url'),
    ]);
    $whatsapp = WhatsApp::contacts();
    $hasContact = $whatsapp || Settings::get('phone') || Settings::get('email') || Settings::get('address');
@endphp
<footer class="relative bg-charcoal-950 text-stone-300">
    {{-- Garis emas tipis sebagai pemisah dari konten (seluruh situs gelap). --}}
    <div class="h-px bg-linear-to-r from-transparent via-gold-500/50 to-transparent" aria-hidden="true"></div>
    <div class="mx-auto grid max-w-7xl gap-12 px-4 py-16 sm:px-6 md:grid-cols-2 lg:grid-cols-4 lg:px-8">
        <div class="lg:col-span-2">
            <x-logo variant="stacked" class="h-16 w-auto" />
            <p class="heading mt-6 max-w-sm text-2xl font-medium text-stone-200">{{ Settings::text('tagline') }}</p>
            @if ($socials)
                <ul class="mt-5 flex flex-wrap gap-2">
                    @foreach ($socials as $label => $url)
                        <li>
                            <a href="{{ $url }}" target="_blank" rel="noopener"
                               class="inline-flex min-h-11 items-center rounded-md border border-white/15 px-4 text-xs font-semibold tracking-[0.14em] uppercase text-stone-200 transition-colors hover:border-gold-500 hover:text-gold-200">
                                {{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if ($hasContact)
        <div>
            <h2 class="kicker text-gold-300">{{ __('site.footer.contact') }}</h2>
            <ul class="mt-4 space-y-1 text-sm">
                @foreach ($whatsapp as $i => $contact)
                    <li>
                        <a href="{{ WhatsApp::chat(null, $i) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-2 hover:text-gold-200">
                            <x-icon.whatsapp class="size-5 shrink-0 text-whatsapp" />
                            {{ $contact['label'] ?: 'WhatsApp' }} +{{ $contact['number'] }}
                        </a>
                    </li>
                @endforeach
                @if ($phone = Settings::get('phone'))
                    <li>
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="inline-flex min-h-11 items-center gap-2 hover:text-gold-200">
                            <x-heroicon-o-phone class="size-5 shrink-0" aria-hidden="true" /> {{ $phone }}
                        </a>
                    </li>
                @endif
                @if ($email = Settings::get('email'))
                    <li>
                        <a href="mailto:{{ $email }}" class="inline-flex min-h-11 items-center gap-2 break-all hover:text-gold-200">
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

        <nav aria-label="{{ __('site.nav.footer') }}" @class(['lg:col-start-4' => ! $hasContact])>
            <h2 class="kicker text-gold-300">{{ __('site.footer.explore') }}</h2>
            <ul class="mt-4 space-y-1 text-sm">
                <li><a href="{{ localized_route('properties.index', ['tipe' => 'jual']) }}" class="inline-flex min-h-11 items-center hover:text-gold-200">{{ __('site.footer.properties_sale') }}</a></li>
                <li><a href="{{ localized_route('properties.index', ['tipe' => 'sewa']) }}" class="inline-flex min-h-11 items-center hover:text-gold-200">{{ __('site.footer.properties_rent') }}</a></li>
                @foreach (\App\Enums\AssetCategory::cases() as $category)
                    <li><a href="{{ localized_route('assets.index', $category->slug()) }}" class="inline-flex min-h-11 items-center hover:text-gold-200">{{ $category->getLabel() }}</a></li>
                @endforeach
                <li><a href="{{ localized_route('about') }}" class="inline-flex min-h-11 items-center hover:text-gold-200">{{ __('site.footer.about') }}</a></li>
            </ul>
        </nav>
    </div>
    <div class="border-t border-white/10">
        <p class="mx-auto max-w-7xl px-4 py-6 text-xs tracking-wide text-stone-400 sm:px-6 lg:px-8">© {{ now()->year }} {{ Settings::get('site_name') }}. {{ __('site.footer.rights') }}</p>
    </div>
</footer>
