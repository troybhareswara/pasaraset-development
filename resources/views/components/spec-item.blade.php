@props(['icon' => null, 'label', 'value'])
{{-- Satu sel spesifikasi (redesign Figma): label redup di atas, nilai tebal, garis tipis di bawah. Dipakai di dalam <dl> grid. --}}
<div class="border-b border-charcoal-950/10 py-4 pr-3">
    <dt class="text-[0.8125rem] text-muted">{{ $label }}</dt>
    <dd class="mt-0.5 font-semibold text-charcoal-950">{{ $value }}</dd>
</div>
