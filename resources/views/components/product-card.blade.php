<div class="bg-white rounded-3xl overflow-hidden border border-zinc-100 card-product group relative flex flex-col h-full">
    <a href="{{ route('products.show', $product->slug) }}" class="block overflow-hidden relative aspect-square bg-zinc-50">
        @if($product->has_photo)
            <img src="{{ $product->display_image }}" alt="{{ $product->name }}" @if(($loop->index ?? 9) > 3) loading="lazy" @endif decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out select-none">
        @else
            <div class="w-full h-full flex items-center justify-center select-none" style="background:{{ $product->tile_color }}">
                <img src="{{ $product->display_image }}" alt="{{ $product->name }}" @if(($loop->index ?? 9) > 3) loading="lazy" @endif decoding="async" class="w-3/5 h-3/5 object-contain drop-shadow-lg group-hover:scale-110 group-hover:-rotate-3 transition-transform duration-500">
            </div>
        @endif
        
        {{-- Badges --}}
        <div class="absolute top-3 left-3 flex flex-col items-start gap-1.5 z-10">
            @if($product->discount_percent > 0)
                <span class="bg-red-600 text-white text-xs font-bold tracking-wider uppercase px-2.5 py-1 rounded-full shadow-sm">
                    -{{ $product->discount_percent }}%
                </span>
            @endif
            @if($product->is_bestseller)
                <span class="bg-[var(--badge)] text-zinc-950 text-xs font-bold tracking-wider uppercase px-2.5 py-1 rounded-full shadow-[0_2px_10px_rgba(59,112,146,0.4)]">
                    🔥 Laris
                </span>
            @endif
        </div>

        @if($product->stock <= 0)
            <div class="absolute inset-0 bg-zinc-900/60 backdrop-blur-[2px] flex items-center justify-center z-10">
                <span class="bg-white text-zinc-800 text-xs font-semibold tracking-wide uppercase px-4 py-2 rounded-full shadow-md">Habis</span>
            </div>
        @endif
    </a>
    
    <div class="p-3 sm:p-4 flex-1 flex flex-col justify-between">
        <div>
            <p class="text-xs font-bold tracking-widest uppercase text-gold mb-1.5">{{ $product->category->name }}</p>
            <a href="{{ route('products.show', $product->slug) }}" class="block group-hover:text-gold transition-colors">
                <h3 class="text-base font-semibold text-zinc-800 leading-snug line-clamp-2 min-h-[2.75rem] mb-1.5">{{ $product->name }}</h3>
            </a>
            @if($product->origin)
                <p class="text-xs text-zinc-400 mb-3 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-zinc-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>{{ $product->origin }}</span>
                </p>
            @endif
        </div>
        
        <div class="flex flex-wrap items-end justify-between gap-1 pt-3 border-t border-zinc-100">
            <div>
                <p class="font-display text-base min-[400px]:text-lg sm:text-xl font-extrabold text-navy leading-tight whitespace-nowrap">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
                @if($product->original_price)
                    <p class="text-xs text-zinc-400 line-through">Rp {{ number_format($product->original_price, 0, ',', '.') }}</p>
                @endif
            </div>
            
            @if($product->stock > 0)
                <x-add-to-cart :product="$product" aria-label="Tambah {{ $product->name }} ke keranjang" button-class="w-9 h-9 shrink-0 bg-navy text-white rounded-full flex items-center justify-center hover:brightness-90 transition-colors"><svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></x-add-to-cart>
            @endif
        </div>
    </div>
</div>
