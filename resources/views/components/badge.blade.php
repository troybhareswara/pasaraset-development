@props(['tone' => 'neutral'])
{{-- Label kecil (redesign Figma: huruf biasa, sudut 2 px). Warna status semantik & diredam agar tidak bersaing dengan emas:
     hijau = tersedia, emas muda = booking, terang = selesai. white/gold/dark dipakai di atas foto; neutral/success/booking di permukaan terang. --}}
<span {{ $attributes->class([
    'inline-flex items-center rounded-sm px-2.5 py-1 text-[0.8125rem] leading-tight font-medium',
    'bg-charcoal-950/80 text-offwhite' => $tone === 'white',
    'bg-gold-200 text-charcoal-950' => $tone === 'gold',
    'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-700/20' => $tone === 'success',
    'bg-gold-50 text-gold-800 ring-1 ring-gold-700/30' => $tone === 'booking',
    'bg-offwhite text-charcoal-950' => $tone === 'dark',
    'bg-charcoal-950/5 text-charcoal-900 ring-1 ring-charcoal-950/10' => $tone === 'neutral',
]) }}>{{ $slot }}</span>
