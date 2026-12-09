@props(['what'])
{{-- Kartu penutup katalog (redesign Figma "Mencari aset lain?"): mengisi slot kosong di baris terakhir grid hasil.
     Sengaja tidak memakai kelas kartu listing, agar tidak terhitung sebagai listing. --}}
<div {{ $attributes->class('flex flex-col justify-end rounded-sm bg-charcoal-950 p-6 text-offwhite sm:p-8') }}>
    <h2 class="heading text-3xl leading-tight">{{ __('site.catalog.cta_title') }}</h2>
    <p class="mt-3 text-sm/relaxed text-mist">{{ __('site.catalog.cta_text') }}</p>
    <x-whatsapp-button :links="\App\Support\WhatsApp::chatLinks(__('site.whatsapp.looking_for', ['what' => $what]))"
                       base="btn-outline" icon="size-[1.125rem]" class="mt-6 w-full" />
</div>
