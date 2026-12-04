@extends('layouts.app')

@section('title', 'Beranda')

@section('content')

@php
    $tabs = $categories->filter(fn ($c) => $c->activeProducts->isNotEmpty())->values();
    $popular = $bestsellerProducts->unique('category_id')->take(3)->values();
    $qualityProduct = $bestsellerProducts->firstWhere('art', 'kopi') ?? $featuredProducts->first();
@endphp

<x-home.hero :products="$heroProducts" />
<x-home.category-tabs :categories="$tabs" />
<x-home.quality :product="$qualityProduct" />
<x-home.popular :products="$popular" />
<x-home.banner-slider :banners="$banners" />
<x-home.sentra />
<x-marquee class="my-8" />
<x-home.contact />

@endsection
