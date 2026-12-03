@props(['icon', 'label', 'value'])
<div class="flex items-start gap-3 rounded-md bg-charcoal-900 p-4 ring-1 ring-white/[0.06]">
    <span class="flex size-10 shrink-0 items-center justify-center rounded-sm bg-gold-500/10 text-gold-300">
        @svg(str_starts_with($icon, 'pa-') ? $icon : 'heroicon-'.$icon, 'size-5', ['aria-hidden' => 'true'])
    </span>
    <div class="min-w-0">
        <dt class="text-sm text-stone-400">{{ $label }}</dt>
        <dd class="font-semibold text-offwhite">{{ $value }}</dd>
    </div>
</div>
