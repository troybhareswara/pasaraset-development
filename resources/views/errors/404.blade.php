@extends('layouts.app')

@section('seo')
    <x-seo :title="__('site.errors.404_meta').' | '.\App\Support\Settings::get('site_name')" :description="\App\Support\Settings::text('default_meta_description')" noindex />
@endsection

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-20 text-center sm:px-6 lg:py-28">
        <p class="font-display lining-nums text-7xl font-semibold text-gold-500/80">404</p>
        <h1 class="heading mt-3 text-5xl sm:text-6xl">{{ __('site.errors.404_title') }}</h1>
        <p class="mt-4 text-lg text-stone-400">{{ __('site.errors.404_text') }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ localized_route('home') }}#kategori" class="btn-primary px-6">{{ __('site.errors.pick_category') }}</a>
            <a href="{{ localized_route('home') }}" class="btn-secondary px-6">{{ __('site.errors.home') }}</a>
        </div>
    </div>
@endsection
