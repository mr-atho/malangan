{{-- Meta SEO toko. Halaman mengisi section: seo_title | title, description, canonical, robots, og_image, og_type. --}}
@php
    $seoDefault = 'Belanja oleh-oleh dan produk khas Malang Raya: keripik tempe, batik, topeng Malangan, kopi Arjuno, dan kerajinan dari pengrajin lokal.';
    $seoTitle = trim($__env->yieldContent('seo_title')) ?: trim($__env->yieldContent('title', 'Oleh-oleh Khas Malang')) . ' | malangan.com';
    $seoDescription = trim($__env->yieldContent('description')) ?: $seoDefault;
    $seoCanonical = trim($__env->yieldContent('canonical')) ?: e(url()->current());
    $seoImage = trim($__env->yieldContent('og_image')) ?: e(asset('images/og-default.png'));
    $googleVerification = \App\Models\Setting::get('google_verification');
@endphp
{{-- Isi section sudah di-escape Blade, jadi tidak di-escape dua kali. --}}
<title>{!! $seoTitle !!}</title>
<meta name="description" content="{!! $seoDescription !!}">
<meta name="robots" content="@yield('robots', 'index,follow,max-image-preview:large')">
<link rel="canonical" href="{!! $seoCanonical !!}">
<meta property="og:site_name" content="malangan.com">
<meta property="og:locale" content="id_ID">
<meta property="og:type" content="@yield('og_type', 'website')">
<meta property="og:title" content="{!! $seoTitle !!}">
<meta property="og:description" content="{!! $seoDescription !!}">
<meta property="og:url" content="{!! $seoCanonical !!}">
<meta property="og:image" content="{!! $seoImage !!}">
<meta name="twitter:card" content="summary_large_image">
@if($googleVerification)<meta name="google-site-verification" content="{{ $googleVerification }}">@endif
