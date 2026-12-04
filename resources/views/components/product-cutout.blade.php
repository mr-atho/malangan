@props(['product', 'alt' => ''])
{{-- Gambar produk: ilustrasi tanpa latar, atau foto unggahan dalam bingkai membulat. --}}
<img src="{{ $product->display_image }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => $product->has_photo ? 'cutout-photo' : 'cutout']) }}>
