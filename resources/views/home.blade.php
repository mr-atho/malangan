@extends('layouts.app')

@section('seo_title', 'Oleh-oleh Khas Malang Asli dari Pengrajin Lokal | malangan.com')
@section('canonical', route('home'))

@push('head')
<x-json-ld :data="['@graph' => [
    ['@type' => 'Organization', '@id' => route('home') . '#toko', 'name' => 'malangan.com', 'url' => route('home'), 'logo' => \App\Models\Setting::logoUrl() ?? asset('images/apple-touch-icon.png'), 'email' => 'info@malangan.com', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Malang', 'addressRegion' => 'Jawa Timur', 'addressCountry' => 'ID']],
    ['@type' => 'WebSite', 'name' => 'malangan.com', 'url' => route('home'), 'inLanguage' => 'id', 'publisher' => ['@id' => route('home') . '#toko']],
]]" />
@endpush

@section('content')

@php
    $tabs = $categories->filter(fn ($c) => $c->activeProducts->isNotEmpty())->values();
    $popular = $bestsellerProducts->unique('category_id')->take(3)->values();
    $qualityProduct ??= $bestsellerProducts->firstWhere('art', 'kopi') ?? $featuredProducts->first();
@endphp

<x-home.hero :products="$heroProducts" />
<x-home.category-tabs :categories="$tabs" />
<x-home.quality :product="$qualityProduct" :content="$quality" />
<x-home.popular :products="$popular" />
<x-home.banner-slider :banners="$banners" />
<x-home.sentra :content="$sentra" />
<x-marquee class="my-8" :text="$quality['marquee']" />
<x-home.contact />

@endsection
