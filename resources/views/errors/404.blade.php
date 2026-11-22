@extends('layouts.app')

@section('seo')
    <x-seo :title="'Halaman tidak ditemukan | '.\App\Support\Settings::get('site_name')" :description="\App\Support\Settings::get('default_meta_description')" noindex />
@endsection

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-20 text-center sm:px-6 lg:py-28">
        <p class="text-sm font-semibold text-brand-700">404</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-stone-900 sm:text-4xl">Halaman tidak ditemukan</h1>
        <p class="mt-4 text-lg text-stone-600">Listing ini mungkin sudah tidak tersedia, atau alamatnya salah ketik.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('properties.index') }}" class="inline-flex min-h-11 items-center rounded-lg bg-brand-600 px-6 font-semibold text-white transition-colors hover:bg-brand-700">Lihat katalog properti</a>
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center rounded-lg border border-stone-300 bg-white px-6 font-semibold text-stone-800 hover:bg-stone-50">Ke beranda</a>
        </div>
    </div>
@endsection
