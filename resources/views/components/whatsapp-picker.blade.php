@props(['links'])
@php $name = 'wa-kontak-'.\Illuminate\Support\Str::random(6); @endphp
{{-- Panel harga (redesign Figma): bila ada dua kontak, pilihan "Kirim ke" tampil langsung di kartu,
     lalu satu tombol WhatsApp membuka chat ke kontak terpilih (lewat route redirect, klik tetap terhitung).
     Tanpa JS: tombol menuju kontak pertama. Satu kontak: tombol biasa.
     Radio digambar sendiri (appearance-none): radio bawaan Safari lebih besar dari kotaknya sehingga pinggirnya terpotong. --}}
@if (count($links) < 2)
    <x-whatsapp-button :links="$links" class="w-full" />
@else
    <div x-data="{ pick: 0, urls: @js(array_column($links, 'url')) }" {{ $attributes }}>
        <fieldset>
            <legend class="text-[0.8125rem] text-muted">{{ __('site.whatsapp.send_to') }}</legend>
            <div class="mt-1.5">
                @foreach ($links as $i => $link)
                    <label class="-mx-2 flex min-h-12 cursor-pointer items-center gap-3 rounded-sm px-2 transition-colors hover:bg-charcoal-950/[0.03]">
                        <input type="radio" name="{{ $name }}" value="{{ $i }}" x-model.number="pick" @checked($loop->first)
                               class="size-5 shrink-0 cursor-pointer appearance-none rounded-full border border-charcoal-950/40 bg-white transition-[border-width,border-color] duration-150 checked:border-[6px] checked:border-charcoal-950 hover:not-checked:border-charcoal-950/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-500">
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-charcoal-950">{{ $link['label'] ?: 'WhatsApp' }}</span>
                            <span class="block text-xs tabular-nums text-muted">{{ $link['masked'] }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <a href="{{ $links[0]['url'] }}" :href="urls[pick]" target="_blank" rel="noopener nofollow" class="btn-primary mt-4 w-full">
            <x-icon.whatsapp class="size-5 shrink-0" />
            {{ __('site.whatsapp.ask') }}
        </a>
    </div>
@endif
