@props(['status', 'parts' => []])
@php
    use App\Enums\PropertyStatus;
    $dot = match ($status) {
        PropertyStatus::Available => 'bg-gold-500',
        PropertyStatus::Reserved => 'bg-gold-700',
        default => 'bg-muted',
    };
@endphp
{{-- Baris status di kepala detail (redesign Figma): titik warna + "Tersedia · Dijual · Villa". --}}
<p {{ $attributes->class('flex flex-wrap items-center gap-x-2.5 text-[0.8125rem] font-semibold text-charcoal-950') }}>
    <span class="size-2 shrink-0 rounded-full {{ $dot }}" aria-hidden="true"></span>
    <span>{{ $status->getLabel() }}</span>
    @foreach ($parts as $part)
        <span class="text-muted" aria-hidden="true">·</span>
        <span class="font-medium text-muted">{{ $part }}</span>
    @endforeach
</p>
