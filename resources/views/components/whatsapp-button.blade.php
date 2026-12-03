@props(['href', 'label' => null])
{{-- Aksi utama listing: tombol emas (brand) dengan logo WhatsApp resmi berwarna charcoal. --}}
<a href="{{ $href }}" target="_blank" rel="noopener nofollow" {{ $attributes->class('btn-primary') }}>
    <x-icon.whatsapp class="size-5 shrink-0" />
    {{ $label ?? __('site.whatsapp.ask') }}
</a>
