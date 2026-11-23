@props(['href', 'label' => 'Tanya via WhatsApp'])
<a href="{{ $href }}" target="_blank" rel="noopener nofollow"
   {{ $attributes->class('inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand-600 px-5 font-semibold text-white transition-colors hover:bg-brand-700') }}>
    <x-icon.whatsapp class="size-5 shrink-0" />
    {{ $label }}
</a>
