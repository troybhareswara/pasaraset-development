{{-- Lapisan tombol play pada sampul video: bulat emas di tengah + label "Video". Dekoratif; tombol induk yang punya nama aksesibel. --}}
<span class="pointer-events-none absolute inset-0 flex items-center justify-center bg-charcoal-950/30" aria-hidden="true">
    <span class="flex size-16 items-center justify-center rounded-full bg-gold-metal text-charcoal-950 shadow-lg shadow-black/40 transition-transform duration-300 group-hover:scale-110 group-focus-visible:scale-110 motion-reduce:transition-none motion-reduce:group-hover:scale-100 sm:size-20">
        <x-heroicon-s-play class="ml-1 size-7 sm:size-9" />
    </span>
</span>
<span class="pointer-events-none absolute bottom-3 left-3 rounded-md bg-charcoal-950/80 px-2.5 py-1 text-xs font-semibold tracking-wider text-white uppercase" aria-hidden="true">{{ __('site.gallery.video') }}</span>
