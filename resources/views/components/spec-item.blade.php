@props(['icon', 'label', 'value'])
<div class="flex items-start gap-3 rounded-lg border border-stone-200 bg-white p-3">
    <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-stone-100 text-stone-600">
        @svg('heroicon-'.$icon, 'size-5', ['aria-hidden' => 'true'])
    </span>
    <div class="min-w-0">
        <dt class="text-sm text-stone-600">{{ $label }}</dt>
        <dd class="font-semibold text-stone-900">{{ $value }}</dd>
    </div>
</div>
