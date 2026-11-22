@props(['tone' => 'neutral'])
<span {{ $attributes->class([
    'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold',
    'bg-white/95 text-stone-800 ring-1 ring-stone-900/5' => $tone === 'white',
    'bg-brand-50 text-brand-700 ring-1 ring-brand-200' => $tone === 'brand',
    'bg-amber-50 text-amber-800 ring-1 ring-amber-200' => $tone === 'amber',
    'bg-stone-800 text-white' => $tone === 'dark',
    'bg-stone-100 text-stone-700' => $tone === 'neutral',
]) }}>{{ $slot }}</span>
