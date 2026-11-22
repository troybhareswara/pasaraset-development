@props(['status'])
@php
    use App\Enums\PropertyStatus;
    $tone = match ($status) {
        PropertyStatus::Available => 'brand',
        PropertyStatus::Reserved => 'amber',
        default => 'dark',
    };
@endphp
<x-badge :tone="$tone">{{ $status->getLabel() }}</x-badge>
