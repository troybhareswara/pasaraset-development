@props(['links', 'label' => null, 'base' => 'btn-primary', 'icon' => 'size-5'])
@php
    $label ??= __('site.whatsapp.ask');
    $id = 'wa-'.\Illuminate\Support\Str::random(6);
@endphp
{{-- Aksi utama: satu kontak = tautan langsung; lebih dari satu = panel pemilih kontak
     (bottom sheet di HP, kartu di tengah di desktop). Tanpa JS: daftar tautan langsung. --}}
@if (count($links) === 1)
    <a href="{{ $links[0]['url'] }}" target="_blank" rel="noopener nofollow" {{ $attributes->class($base) }}>
        <x-icon.whatsapp class="{{ $icon }} shrink-0" />
        {{ $label }}
    </a>
@else
    <div x-data="{ close() { $refs.dialog.close() } }" class="contents">
        <button type="button" x-cloak x-ref="trigger" @click="$refs.dialog.showModal()" aria-haspopup="dialog" {{ $attributes->class($base) }}>
            <x-icon.whatsapp class="{{ $icon }} shrink-0" />
            {{ $label }}
        </button>
        <noscript>
            <ul class="mt-2 space-y-2">
                @foreach ($links as $link)
                    <li><a href="{{ $link['url'] }}" target="_blank" rel="noopener nofollow" class="btn-outline w-full">{{ $link['label'] }} {{ $link['masked'] }}</a></li>
                @endforeach
            </ul>
        </noscript>
        <dialog x-ref="dialog" x-cloak aria-labelledby="{{ $id }}"
                @click.self="close()" @close="$refs.trigger.focus()"
                class="pa-dialog-sheet mt-auto mb-0 w-full max-w-none rounded-t-2xl border border-white/10 bg-charcoal-900 p-0 text-white backdrop:bg-black/70 backdrop:backdrop-blur-[2px] sm:m-auto sm:max-w-md sm:rounded-md">
            <div class="p-5 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <h2 id="{{ $id }}" class="heading text-2xl">{{ __('site.whatsapp.pick_title') }}</h2>
                    <button type="button" @click="close()" class="-m-2 inline-flex size-11 shrink-0 items-center justify-center rounded-md text-stone-300 hover:bg-white/10" aria-label="{{ __('site.whatsapp.close') }}">
                        <x-heroicon-o-x-mark class="size-6" aria-hidden="true" />
                    </button>
                </div>
                <ul class="mt-5 space-y-3 pb-[env(safe-area-inset-bottom)]">
                    @foreach ($links as $link)
                        <li>
                            <a href="{{ $link['url'] }}" target="_blank" rel="noopener nofollow" @click="close()"
                               class="flex min-h-16 items-center gap-4 rounded-md border border-white/15 px-4 py-3 transition-colors hover:border-gold-500 hover:bg-white/5">
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-full text-gold-200 ring-1 ring-gold-500/60"><x-icon.whatsapp class="size-5" /></span>
                                <span class="min-w-0">
                                    <span class="block font-semibold text-offwhite">{{ $link['label'] }}</span>
                                    <span class="block text-sm tabular-nums text-stone-400">{{ $link['masked'] }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </dialog>
    </div>
@endif
