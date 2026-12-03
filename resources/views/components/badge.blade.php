@props(['tone' => 'neutral'])
{{-- Label kecil kapital (mockup PDF: "FEATURED"). Warna status semantik & diredam agar tidak bersaing dengan emas:
     hijau = tersedia, oranye = booking (dibedakan dari emas), terang = selesai. --}}
<span {{ $attributes->class([
    'inline-flex items-center rounded-sm px-2 py-1 text-[0.6875rem] leading-none font-semibold tracking-[0.12em] uppercase',
    'bg-charcoal-950/80 text-offwhite ring-1 ring-white/15' => $tone === 'white',
    'bg-gold-500/10 text-gold-300 ring-1 ring-gold-500/30' => $tone === 'gold',
    'bg-emerald-500/10 text-emerald-300 ring-1 ring-emerald-400/30' => $tone === 'success',
    'bg-orange-500/10 text-orange-300 ring-1 ring-orange-400/30' => $tone === 'booking',
    'bg-offwhite text-charcoal-950' => $tone === 'dark',
    'bg-white/5 text-stone-300 ring-1 ring-white/10' => $tone === 'neutral',
]) }}>{{ $slot }}</span>
