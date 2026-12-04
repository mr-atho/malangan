@extends('layouts.app')

@section('title', $product->name)
@section('description', Str::limit(Str::squish(strip_tags($product->short_description ?: $product->description)), 155))
@section('canonical', route('products.show', $product->slug))
@section('og_type', 'product')
@if($product->has_photo)
@section('og_image', $product->display_image)
@endif

@push('head')
@php
    $schema = array_filter([
        '@type' => 'Product',
        'name' => $product->name,
        'description' => Str::limit(Str::squish(strip_tags($product->description)), 500),
        'sku' => $product->sku ?: 'MLG-' . $product->id,
        'category' => $product->category->name,
        'image' => $product->images->reject(fn ($i) => \App\Models\Product::isPlaceholderPhoto($i->image))->toBase()->map->url
            ->when($product->has_photo, fn ($c) => $c->prepend($product->display_image))->unique()->values()->all(),
        'offers' => [
            '@type' => 'Offer',
            'url' => route('products.show', $product->slug),
            'priceCurrency' => 'IDR',
            'price' => (int) $product->price,
            'availability' => 'https://schema.org/' . ($product->stock > 0 ? 'InStock' : 'OutOfStock'),
            'itemCondition' => 'https://schema.org/NewCondition',
        ],
        'aggregateRating' => $product->reviews->isNotEmpty() ? [
            '@type' => 'AggregateRating',
            'ratingValue' => round($product->reviews->avg('rating'), 1),
            'reviewCount' => $product->reviews->count(),
        ] : null,
    ]);
@endphp
<x-json-ld :data="$schema" />
@endpush

@section('content')

<x-breadcrumb :items="[
    ['label' => 'Beranda', 'url' => route('home')],
    ['label' => $product->category->name, 'url' => route('products.index', ['category' => $product->category->slug])],
    ['label' => $product->name],
]" />

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="grid lg:grid-cols-12 gap-10 lg:gap-16 items-start mb-16">

        <x-product-gallery :product="$product" class="lg:col-span-5 min-w-0 lg:sticky lg:top-24" />

        {{-- RIGHT: Purchase panel --}}
        <div class="lg:col-span-7">

            {{-- Category + Name + Origin + Rating --}}
            <div class="mb-5">
                <a href="{{ route('products.index', ['category' => $product->category->slug]) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-bold tracking-widest uppercase text-gold hover:text-navy transition-colors mb-2">
                    {{ $product->category->icon }} {{ $product->category->name }}
                </a>
                <h1 class="h-page font-display text-navy mb-2">{{ $product->name }}</h1>
                <div class="flex items-center flex-wrap gap-3">
                    @if($product->origin)
                        <span class="text-sm text-gray-400 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            {{ $product->origin }}
                        </span>
                    @endif
                    @if($product->reviews->count() > 0)
                        <span class="text-gray-200">|</span>
                        <span class="flex items-center gap-1.5 text-sm text-gray-500">
                            <span class="flex text-amber-400">
                                @for($i = 1; $i <= 5; $i++)
                                    <svg class="w-3.5 h-3.5 {{ $i <= round($product->average_rating) ? 'fill-current' : 'fill-gray-200' }}" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                @endfor
                            </span>
                            <span class="font-semibold text-gray-700">{{ number_format($product->average_rating, 1) }}</span>
                            <span class="text-gray-400">({{ $product->reviews->count() }})</span>
                        </span>
                    @endif
                </div>
            </div>

            {{-- Price --}}
            <div class="flex items-center gap-3 pb-5 border-b border-gray-100 mb-5">
                <span class="font-display text-3xl font-extrabold text-navy">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                @if($product->original_price)
                    <span class="text-sm text-gray-400 line-through">Rp {{ number_format($product->original_price, 0, ',', '.') }}</span>
                    <span class="bg-red-50 text-red-500 text-xs font-bold px-2.5 py-1 rounded-full border border-red-100">-{{ $product->discount_percent }}%</span>
                @endif
            </div>

            {{-- Short description --}}
            @if($product->short_description)
                <p class="text-sm text-gray-500 leading-relaxed mb-5">{{ $product->short_description }}</p>
            @endif

            {{-- Add to Cart --}}
            @if($product->stock > 0)
            <form action="{{ route('cart.add') }}" method="POST" class="mb-5">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">

                {{-- Stok indicator --}}
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs text-gray-400 font-medium">Jumlah</span>
                    <span class="flex items-center gap-1.5 text-xs font-medium text-emerald-600">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block"></span>
                        {{ $product->stock }} unit tersedia
                    </span>
                </div>

                {{-- Qty + Button --}}
                <div class="flex items-stretch gap-3">
                    <div class="flex items-center border-[1.5px] border-gray-200 rounded-full bg-white flex-shrink-0 overflow-hidden">
                        <button type="button" onclick="changeQty(-1)"
                                class="w-11 h-12 flex items-center justify-center text-gray-400 hover:text-navy hover:bg-gray-50 transition-colors text-lg select-none">
                            −
                        </button>
                        <input type="number" name="quantity" id="qty" value="1" min="1" max="{{ $product->stock }}"
                               class="w-10 h-12 text-center text-sm font-semibold text-gray-800 border-x border-gray-100 focus:outline-none focus:ring-0 bg-white [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                        <button type="button" onclick="changeQty(1)"
                                class="w-11 h-12 flex items-center justify-center text-gray-400 hover:text-navy hover:bg-gray-50 transition-colors text-lg select-none">
                            +
                        </button>
                    </div>
                    <button type="submit"
                            class="btn-primary flex-1 h-12">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        Tambah ke Keranjang
                    </button>
                </div>
            </form>
            @else
                <div class="flex items-center gap-2 bg-red-50 border border-red-100 text-red-500 text-sm font-semibold px-5 py-3.5 rounded-2xl mb-5">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    Stok Habis
                </div>
            @endif

            {{-- Accordion --}}
            <div class="border border-gray-100 rounded-3xl bg-white overflow-hidden divide-y divide-gray-100" x-data="{ open: null }">

                {{-- Deskripsi --}}
                <div>
                    <button @click="open = open === 'desc' ? null : 'desc'"
                            class="w-full flex items-center justify-between px-5 py-3.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors text-left">
                        <span>Deskripsi Produk</span>
                        <svg :class="open === 'desc' ? 'rotate-180' : ''"
                             class="w-4 h-4 text-gray-400 transition-transform duration-300 flex-shrink-0"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="open === 'desc'"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-cloak
                         class="px-5 pb-4 text-sm text-gray-500 leading-relaxed border-t border-gray-50 pt-3">
                        {!! nl2br(e($product->description)) !!}
                    </div>
                </div>

                {{-- Spesifikasi --}}
                <div>
                    <button @click="open = open === 'specs' ? null : 'specs'"
                            class="w-full flex items-center justify-between px-5 py-3.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors text-left">
                        <span>Spesifikasi</span>
                        <svg :class="open === 'specs' ? 'rotate-180' : ''"
                             class="w-4 h-4 text-gray-400 transition-transform duration-300 flex-shrink-0"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="open === 'specs'"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-cloak
                         class="px-5 pb-4 border-t border-gray-50 pt-3">
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between py-1.5 border-b border-gray-50">
                                <dt class="text-gray-400">Kategori</dt>
                                <dd class="font-semibold text-gray-700">{{ $product->category->name }}</dd>
                            </div>
                            @if($product->origin)
                            <div class="flex justify-between py-1.5 border-b border-gray-50">
                                <dt class="text-gray-400">Asal Produk</dt>
                                <dd class="font-semibold text-gray-700">{{ $product->origin }}</dd>
                            </div>
                            @endif
                            @if($product->weight)
                            <div class="flex justify-between py-1.5 border-b border-gray-50">
                                <dt class="text-gray-400">Berat</dt>
                                <dd class="font-semibold text-gray-700">{{ $product->weight }}</dd>
                            </div>
                            @endif
                            <div class="flex justify-between py-1.5">
                                <dt class="text-gray-400">Stok</dt>
                                <dd class="font-semibold text-emerald-600">{{ $product->stock }} unit tersedia</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                {{-- Pengiriman --}}
                <div>
                    <button @click="open = open === 'ship' ? null : 'ship'"
                            class="w-full flex items-center justify-between px-5 py-3.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors text-left">
                        <span>Pengiriman</span>
                        <svg :class="open === 'ship' ? 'rotate-180' : ''"
                             class="w-4 h-4 text-gray-400 transition-transform duration-300 flex-shrink-0"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="open === 'ship'"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-cloak
                         class="px-5 pb-4 border-t border-gray-50 pt-3 space-y-3 text-sm text-gray-500">
                        <div class="flex gap-3 items-start">
                            <span class="w-8 h-8 bg-gray-50 rounded-lg flex items-center justify-center flex-shrink-0 text-sm">🏪</span>
                            <div>
                                <p class="font-semibold text-gray-700 text-xs mb-0.5">Ambil Sendiri</p>
                                <p class="text-xs leading-relaxed">Gratis, di toko kami daerah Lowokwaru, Kota Malang.</p>
                            </div>
                        </div>
                        <div class="flex gap-3 items-start">
                            <span class="w-8 h-8 bg-gray-50 rounded-lg flex items-center justify-center flex-shrink-0 text-sm">🚴</span>
                            <div>
                                <p class="font-semibold text-gray-700 text-xs mb-0.5">Pengiriman Malang</p>
                                <p class="text-xs leading-relaxed">Flat Rp 15.000, estimasi H+1 area Kota & Kabupaten Malang.</p>
                            </div>
                        </div>
                        <div class="flex gap-3 items-start">
                            <span class="w-8 h-8 bg-gray-50 rounded-lg flex items-center justify-center flex-shrink-0 text-sm">🚛</span>
                            <div>
                                <p class="font-semibold text-gray-700 text-xs mb-0.5">Ekspedisi Nasional</p>
                                <p class="text-xs leading-relaxed">JNE, J&T, dan kargo lain. Ongkos kirim dikonfirmasi via WhatsApp.</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- Reviews --}}
    @if($product->reviews->count() > 0)
    <div class="border-t border-gray-100 pt-14 mb-14">
        <div class="flex items-center justify-between mb-8">
            <div>
                <p class="text-xs font-bold tracking-widest uppercase text-gold mb-1">Dari Pembeli</p>
                <h2 class="h-section font-display text-navy">Ulasan ({{ $product->reviews->count() }})</h2>
            </div>
            {{-- Average rating summary --}}
            <div class="text-center hidden sm:block">
                <p class="text-4xl font-bold text-navy font-display">{{ number_format($product->average_rating, 1) }}</p>
                <div class="flex justify-center text-amber-400 my-1">
                    @for($i = 1; $i <= 5; $i++)
                        <svg class="w-4 h-4 {{ $i <= round($product->average_rating) ? 'fill-current' : 'fill-gray-200' }}" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                    @endfor
                </div>
                <p class="text-xs text-gray-400">dari {{ $product->reviews->count() }} ulasan</p>
            </div>
        </div>
        <div class="grid md:grid-cols-2 gap-5">
            @foreach($product->reviews->take(4) as $review)
            <div class="bg-white border border-gray-100 rounded-3xl p-5 shadow-sm">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-9 h-9 bg-navy rounded-full flex items-center justify-center text-white font-bold text-sm flex-shrink-0">
                        {{ substr($review->user->name, 0, 1) }}
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-800">{{ $review->user->name }}</p>
                        <div class="flex text-amber-400 mt-0.5">
                            @for($i = 1; $i <= 5; $i++)
                                <svg class="w-3 h-3 {{ $i <= $review->rating ? 'fill-current' : 'fill-gray-200' }}" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                            @endfor
                        </div>
                    </div>
                </div>
                @if($review->comment)
                    <p class="text-sm text-gray-500 leading-relaxed">{{ $review->comment }}</p>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Related Products --}}
    @if($relatedProducts->isNotEmpty())
    <div class="border-t border-gray-100 pt-14">
        <div class="flex items-end justify-between mb-8">
            <div>
                <p class="text-xs font-bold tracking-widest uppercase text-gold mb-1">Mungkin Kamu Suka</p>
                <h2 class="h-section font-display text-navy">Produk Serupa</h2>
            </div>
            <a href="{{ route('products.index', ['category' => $product->category->slug]) }}"
               class="text-sm font-semibold text-navy hover:text-gold transition-colors flex items-center gap-1 hidden sm:flex">
                Lihat semua
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-6">
            @foreach($relatedProducts as $prod)
                @include('components.product-card', ['product' => $prod])
            @endforeach
        </div>
    </div>
    @endif

</div>

@endsection

@push('scripts')
<script>
function changeQty(delta) {
    const input = document.getElementById('qty');
    const max = parseInt(input.max);
    const newVal = Math.min(Math.max(1, parseInt(input.value) + delta), max);
    input.value = newVal;
}
</script>
@endpush
