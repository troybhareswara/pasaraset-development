@props(['title', 'icon' => 'o-magnifying-glass'])
{{-- Kartu tinta (redesign Figma): tampil sama di area gelap maupun terang. --}}
<div {{ $attributes->class('rounded-sm bg-charcoal-950 px-6 py-14 text-center text-offwhite') }}>
    <span class="mx-auto flex size-12 items-center justify-center rounded-full ring-1 ring-gold-500/50 text-gold-200">
        @svg('heroicon-'.$icon, 'size-6', ['aria-hidden' => 'true'])
    </span>
    <h2 class="heading mt-5 text-3xl sm:text-4xl">{{ $title }}</h2>
    <div class="mx-auto mt-3 max-w-md text-mist">{{ $slot }}</div>
    @isset($actions)
        <div class="mt-8 flex flex-wrap justify-center gap-3">{{ $actions }}</div>
    @endisset
</div>
