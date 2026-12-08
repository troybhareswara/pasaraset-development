@extends('layouts.app')

@php
    use App\Support\Settings;
    use App\Support\WhatsApp;
    use Illuminate\Support\Str;

    $contacts = array_filter([
        __('site.about.whatsapp') => collect(WhatsApp::contacts())->map(fn ($c) => trim($c['label'].' +'.$c['number']))->implode("\n") ?: null,
        __('site.about.phone') => Settings::get('phone'),
        __('site.about.email') => Settings::get('email'),
        __('site.about.address') => Settings::get('address'),
    ]);
@endphp

@section('seo')
    <x-seo :title="__('site.about.meta_title').' | '.Settings::get('site_name')" :description="Str::limit($paragraphs[0] ?? Settings::text('default_meta_description'), 155)" />
@endsection

@section('content')
    <div class="mx-auto grid max-w-7xl gap-12 px-4 py-14 sm:px-6 lg:grid-cols-3 lg:gap-20 lg:px-8 lg:py-24">
        <div class="lg:col-span-2">
            <h1 class="heading text-5xl sm:text-6xl">{{ __('site.about.title', ['name' => Settings::get('site_name')]) }}</h1>
            {{-- Teks biasa (di-escape); paragraf dari baris kosong. --}}
            <div class="mt-6 h-px w-24 bg-gold-metal" aria-hidden="true"></div>
            <div class="mt-8 max-w-prose space-y-5 text-lg/relaxed text-stone-300">
                @foreach ($paragraphs as $paragraph)
                    <p>{!! nl2br(e($paragraph)) !!}</p>
                @endforeach
            </div>
        </div>

        <aside class="relative self-start overflow-hidden rounded-md bg-charcoal-900 p-6 text-white ring-1 ring-gold-500/25 sm:p-8" aria-labelledby="kontak">
            <div class="absolute inset-x-0 top-0 h-px bg-gold-metal" aria-hidden="true"></div>
            <span class="absolute top-6 right-6 size-2 bg-gold-500" aria-hidden="true"></span>
            <h2 id="kontak" class="heading text-3xl">{{ __('site.about.contact') }}</h2>
            @if ($contacts)
                <dl class="mt-4 space-y-3">
                    @foreach ($contacts as $label => $value)
                        <div>
                            <dt class="text-sm text-stone-400">{{ $label }}</dt>
                            <dd class="break-words font-medium whitespace-pre-line text-white">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
            <x-whatsapp-button :links="WhatsApp::chatLinks(__('site.whatsapp.about_page'))" :label="__('site.whatsapp.chat')" class="mt-6 w-full" />
        </aside>
    </div>
@endsection
