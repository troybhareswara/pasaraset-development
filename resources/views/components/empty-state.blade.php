@props(['title', 'icon' => 'o-magnifying-glass'])
<div {{ $attributes->class('rounded-xl border border-dashed border-stone-300 bg-white px-6 py-12 text-center') }}>
    <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-stone-100 text-stone-500">
        @svg('heroicon-'.$icon, 'size-6', ['aria-hidden' => 'true'])
    </span>
    <h2 class="mt-4 text-lg font-semibold text-stone-900">{{ $title }}</h2>
    <div class="mx-auto mt-2 max-w-md text-stone-600">{{ $slot }}</div>
    @isset($actions)
        <div class="mt-6 flex flex-wrap justify-center gap-3">{{ $actions }}</div>
    @endisset
</div>
