@props(['status'])
@php
    use App\Enums\PropertyStatus;
    $tone = match ($status) {
        PropertyStatus::Available => 'success',
        PropertyStatus::Reserved => 'booking',
        default => 'dark',
    };
@endphp
<x-badge :tone="$tone">{{ $status->getLabel() }}</x-badge>
