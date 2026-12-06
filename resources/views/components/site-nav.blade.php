@props(['mobile' => false])
{{-- Menu utama. Variabel Alpine `spy` (seksi beranda yang sedang terlihat) berasal dari <nav> di layout. --}}
@php
    $onHome = request()->routeIs('home');
    $items = [
        ['home', 'Beranda', route('home'), $onHome],
        ['produk', 'Produk', route('products.index'), request()->routeIs('products.*', 'categories.show')],
        ['sentra', 'Sentra', route('home') . '#sentra', false],
        ['kontak', 'Kontak', route('home') . '#kontak', false],
    ];
    $base = $mobile ? 'block px-4 py-2.5 rounded-full text-sm font-semibold transition-colors' : 'px-5 lg:px-7 py-2 rounded-full text-sm font-semibold transition-colors';
    $on = 'bg-navy text-white';
    $off = 'text-zinc-600 hover:text-navy';
@endphp
@foreach($items as [$key, $label, $href, $active])
    @if($onHome)
        <a href="{{ $href }}" @if($mobile) @click="mobileOpen = false" @endif
           :class="spy === '{{ $key }}' ? '{{ $on }}' : '{{ $off }}'" :aria-current="spy === '{{ $key }}' ? 'page' : null" class="{{ $base }}">{{ $label }}</a>
    @else
        <a href="{{ $href }}" @if($active) aria-current="page" @endif class="{{ $base }} {{ $active ? $on : $off }}">{{ $label }}</a>
    @endif
@endforeach
