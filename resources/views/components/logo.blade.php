@props(['dark' => false])
@php
    use App\Support\Settings;
    $src = $dark ? (Settings::url('logo_dark') ?? Settings::url('logo')) : Settings::url('logo');
@endphp
@if ($src)
    <img src="{{ $src }}" alt="{{ Settings::get('site_name') }}" {{ $attributes->merge(['class' => 'h-9 w-auto']) }}>
@else
    {{-- Fallback logo teks --}}
    <span {{ $attributes->merge(['class' => 'text-xl font-bold tracking-tight '.($dark ? 'text-white' : 'text-brand-800')]) }}>
        {{ Settings::get('site_name') }}
    </span>
@endif
