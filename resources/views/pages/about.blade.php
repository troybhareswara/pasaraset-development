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
    {{-- Redesign Figma: kepala gelap, isi di permukaan terang, kartu kontak tinta. --}}
    <section class="bg-charcoal-950">
        <div class="mx-auto max-w-7xl px-4 pt-10 pb-14 sm:px-6 lg:px-8 lg:pt-16 lg:pb-20">
            <h1 class="heading max-w-3xl animate-rise-fast text-5xl leading-[1.05] sm:text-6xl">{{ __('site.about.title', ['name' => Settings::get('site_name')]) }}</h1>
        </div>
    </section>
    <div class="surface-light">
    <div class="mx-auto grid max-w-7xl gap-12 px-4 py-14 sm:px-6 lg:grid-cols-3 lg:gap-20 lg:px-8 lg:py-20">
        <div class="animate-rise-fast [animation-delay:80ms] lg:col-span-2">
            {{-- Teks biasa (di-escape); paragraf dari baris kosong. --}}
            <div class="max-w-prose space-y-5 text-lg/relaxed text-charcoal-900">
                @foreach ($paragraphs as $paragraph)
                    <p>{!! nl2br(e($paragraph)) !!}</p>
                @endforeach
            </div>
        </div>

        <aside class="animate-rise-fast self-start rounded-sm bg-charcoal-950 p-6 text-offwhite [animation-delay:140ms] sm:p-8" aria-labelledby="kontak">
            <h2 id="kontak" class="heading text-3xl">{{ __('site.about.contact') }}</h2>
            @if ($contacts)
                <dl class="mt-4 space-y-3">
                    @foreach ($contacts as $label => $value)
                        <div>
                            <dt class="text-sm text-mist">{{ $label }}</dt>
                            <dd class="break-words font-medium whitespace-pre-line text-white">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
            <x-whatsapp-button :links="WhatsApp::chatLinks(__('site.whatsapp.about_page'))" :label="__('site.whatsapp.chat')" class="mt-6 w-full" />
        </aside>
    </div>
    </div>
@endsection
