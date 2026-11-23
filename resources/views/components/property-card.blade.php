@props(['property', 'heading' => 'h3'])
@php
    use App\Enums\PropertyStatus;
    $cover = $property->cover();
@endphp
{{-- Seluruh card adalah satu link (area klik besar, §6.4). --}}
<a href="{{ route('properties.show', $property) }}"
   class="group relative flex h-full flex-col overflow-hidden rounded-xl border border-stone-200 bg-white transition duration-300 ease-out-quint hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-lg hover:shadow-stone-900/5 motion-reduce:hover:translate-y-0">
    <div class="relative aspect-[4/3] overflow-hidden bg-stone-100">
        @if ($cover)
            <img src="{{ $cover->getUrl('thumb') }}"
                 srcset="{{ $cover->getUrl('thumb') }} 640w, {{ $cover->getUrl('large') }} 1600w"
                 sizes="(min-width: 1280px) 400px, (min-width: 640px) 50vw, 100vw"
                 width="640" height="480" loading="lazy" decoding="async"
                 alt="{{ $property->title }}"
                 class="size-full object-cover transition-transform duration-500 ease-out-quint group-hover:scale-[1.03] motion-reduce:group-hover:scale-100">
        @else
            <div class="flex size-full items-center justify-center text-stone-400">
                <x-heroicon-o-photo class="size-10" aria-hidden="true" />
            </div>
        @endif

        <div class="absolute left-3 top-3 flex flex-wrap gap-1.5">
            <x-badge tone="white">{{ $property->listing_type->getLabel() }}</x-badge>
            <x-badge tone="white">{{ $property->property_type->getLabel() }}</x-badge>
        </div>

        @if ($property->isClosed())
            <div class="absolute inset-0 flex items-center justify-center bg-stone-950/40">
                <span class="rounded-md bg-stone-900 px-3 py-1.5 text-sm font-semibold text-white">{{ $property->status->getLabel() }}</span>
            </div>
        @elseif ($property->status === PropertyStatus::Reserved)
            <x-badge tone="amber" class="absolute right-3 top-3">Booking</x-badge>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-4">
        <p class="flex flex-wrap items-baseline gap-x-2">
            <span class="text-xl font-bold tabular-nums tracking-tight text-stone-900">{{ $property->formattedPrice() }}</span>
            @if ($property->is_negotiable && ! $property->isClosed())
                <span class="text-xs font-medium text-stone-500">Nego</span>
            @endif
        </p>
        <{{ $heading }} class="mt-1 line-clamp-2 font-semibold text-stone-900 group-hover:text-brand-700">{{ $property->title }}</{{ $heading }}>
        <p class="mb-4 mt-2 flex items-center gap-1.5 text-sm text-stone-600">
            <x-heroicon-o-map-pin class="size-4 shrink-0" aria-hidden="true" />
            {{ $property->location() }}
        </p>

        @if ($specs = $property->cardSpecs())
            <ul class="mt-auto flex flex-wrap gap-x-4 gap-y-1 border-t border-stone-100 pt-3 text-sm tabular-nums text-stone-800">
                @foreach ($specs as $spec)
                    <li title="{{ $spec['label'] }}">
                        <span class="text-xs font-semibold text-stone-500" aria-hidden="true">{{ $spec['short'] }}</span>
                        <span class="sr-only">{{ $spec['label'] }}</span>
                        {{ $spec['card'] }}
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</a>
