@extends('layouts.app')

@section('seo_title', 'Oleh-oleh Khas Malang Asli dari Pengrajin Lokal | malangan.com')
@section('canonical', route('home'))

@push('head')
<x-json-ld :data="['@graph' => [
    ['@type' => 'Store', '@id' => route('home') . '#toko', 'name' => 'malangan.com', 'url' => route('home'), 'logo' => \App\Models\Setting::logoUrl() ?? asset('images/apple-touch-icon.png'), 'image' => \App\Models\Setting::logoUrl() ?? asset('images/apple-touch-icon.png'), 'email' => 'info@malangan.com', 'telephone' => '+62-812-1717-7151',
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Taman Borobudur Agung II No. 44, Mojolangu, Kec. Lowokwaru', 'addressLocality' => 'Malang', 'addressRegion' => 'Jawa Timur', 'postalCode' => '65142', 'addressCountry' => 'ID'],
        'geo' => ['@type' => 'GeoCoordinates', 'latitude' => -7.935804, 'longitude' => 112.6332206],
        'hasMap' => 'https://www.google.com/maps/place/Malangan.com/@-7.935804,112.6332206,17z/data=!3m1!4b1!4m6!3m5!1s0x2dd629ef4a851a85:0x8494938f1086784e!8m2!3d-7.935804!4d112.6332206!16s%2Fg%2F12hntv2sr',
        'openingHoursSpecification' => [['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], 'opens' => '09:00', 'closes' => '17:00']]],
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
