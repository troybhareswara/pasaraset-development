@props(['title', 'icon' => 'o-magnifying-glass'])
<div {{ $attributes->class('rounded-md border border-white/10 bg-charcoal-900 px-6 py-12 text-center') }}>
    <span class="mx-auto flex size-12 items-center justify-center bg-gold-500/10 text-gold-300">
        @svg('heroicon-'.$icon, 'size-6', ['aria-hidden' => 'true'])
    </span>
    <h2 class="heading mt-4 text-2xl">{{ $title }}</h2>
    <div class="mx-auto mt-2 max-w-md text-stone-400">{{ $slot }}</div>
    @isset($actions)
        <div class="mt-6 flex flex-wrap justify-center gap-3">{{ $actions }}</div>
    @endisset
</div>
