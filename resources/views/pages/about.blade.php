@extends('layouts.app')

@php
    use App\Support\Settings;
    use App\Support\WhatsApp;
    use Illuminate\Support\Str;

    $contacts = array_filter([
        'WhatsApp' => Settings::get('whatsapp_number') ? '+'.WhatsApp::normalize(Settings::get('whatsapp_number')) : null,
        'Telepon' => Settings::get('phone'),
        'Email' => Settings::get('email'),
        'Alamat' => Settings::get('address'),
    ]);
@endphp

@section('seo')
    <x-seo :title="'Tentang Kami | '.Settings::get('site_name')" :description="Str::limit($paragraphs[0] ?? Settings::get('default_meta_description'), 155)" />
@endsection

@section('content')
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-10 sm:px-6 lg:grid-cols-3 lg:gap-16 lg:px-8 lg:py-16">
        <div class="lg:col-span-2">
            <h1 class="text-3xl font-bold tracking-tight text-stone-900 sm:text-4xl">Tentang {{ Settings::get('site_name') }}</h1>
            {{-- Teks biasa (di-escape); paragraf dari baris kosong. --}}
            <div class="mt-6 max-w-prose space-y-4 text-lg text-stone-700">
                @foreach ($paragraphs as $paragraph)
                    <p>{!! nl2br(e($paragraph)) !!}</p>
                @endforeach
            </div>
        </div>

        <aside class="self-start rounded-xl border border-stone-200 bg-white p-6" aria-labelledby="kontak">
            <h2 id="kontak" class="text-lg font-semibold text-stone-900">Hubungi kami</h2>
            @if ($contacts)
                <dl class="mt-4 space-y-3">
                    @foreach ($contacts as $label => $value)
                        <div>
                            <dt class="text-sm text-stone-600">{{ $label }}</dt>
                            <dd class="break-words font-medium text-stone-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
            <x-whatsapp-button :href="WhatsApp::chat('Halo PasarAset, saya ingin bertanya.')" label="Chat via WhatsApp" class="mt-6 w-full" />
        </aside>
    </div>
@endsection
