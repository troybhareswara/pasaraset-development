{{-- Pilihan bahasa "ID | EN": membuka halaman yang sama (route, parameter, dan filter) di bahasa lain. --}}
<div role="group" aria-label="{{ __('site.lang.label') }}" {{ $attributes->class('flex items-center text-[0.8125rem] font-medium tracking-[0.14em]') }}>
    @foreach (['id' => 'ID', 'en' => 'EN'] as $code => $label)
        @unless ($loop->first)
            <span class="text-stone-600" aria-hidden="true">|</span>
        @endunless
        @if (app()->getLocale() === $code)
            <span aria-current="true" class="inline-flex min-h-11 min-w-11 items-center justify-center px-2 text-gold-300">{{ $label }}</span>
        @else
            <a href="{{ alternate_url($code) ?? localized_route('home', [], true, $code) }}" lang="{{ $code }}" hreflang="{{ $code }}"
               aria-label="{{ __('site.lang.switch_to', ['language' => __('site.lang.'.$code)]) }}"
               class="inline-flex min-h-11 min-w-11 items-center justify-center px-2 text-stone-300 transition-colors duration-300 hover:text-offwhite">{{ $label }}</a>
        @endif
    @endforeach
</div>
