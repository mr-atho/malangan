@props(['product' => null, 'thumbnail' => null, 'icon' => '🛍️'])
@php
    // Foto tersimpan (mis. saat pesanan dibuat) didahulukan; foto contoh diabaikan.
    $snapshot = $thumbnail && ! \App\Models\Product::isPlaceholderPhoto($thumbnail);
    $src = match (true) {
        $snapshot => asset('storage/' . $thumbnail),
        (bool) $product => $product->display_image,
        default => null,
    };
    $photo = $snapshot || ! $product || $product->has_photo;
@endphp
<div @if($product) style="background:{{ $product->tile_color }}" @endif {{ $attributes->merge(['class' => 'rounded-2xl bg-[var(--tile)] flex items-center justify-center overflow-hidden flex-shrink-0']) }}>
    @if($src)
        <img src="{{ $src }}" alt="" class="w-full h-full {{ $photo ? 'object-cover' : 'object-contain p-1' }}">
    @else
        <span class="text-2xl">{{ $icon }}</span>
    @endif
</div>
