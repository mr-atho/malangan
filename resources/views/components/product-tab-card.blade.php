@props(['product', 'index'])
{{-- Kartu di dalam <x-home.category-tabs>; memakai variabel Alpine `act` milik induknya. --}}
<article data-card @mouseenter="act = {{ $index }}" @focusin="act = {{ $index }}"
         :class="act === {{ $index }} ? 'bg-navy text-white scale-105' : 'bg-[var(--surface)]'"
         class="relative shrink-0 w-60 lg:w-[264px] xl:w-[254px] mt-28 rounded-3xl px-6 pb-10 shadow-[0_14px_40px_-18px_rgba(59,112,146,.45)] transition-all duration-300">
    <a href="{{ route('products.show', $product->slug) }}" class="block">
        <x-product-cutout :product="$product" loading="lazy" decoding="async" x-bind:class="act === {{ $index }} && 'scale-110 -translate-y-2'" class="h-48 w-44 -mt-28 mx-auto transition-transform duration-300 {{ $product->has_photo ? '!h-44' : '' }}" />
        <h3 class="font-display font-extrabold uppercase text-center leading-tight mt-4 h-10 line-clamp-2">{{ $product->name }}</h3>
    </a>
    <dl class="mt-4 space-y-2 text-sm">
        @foreach(['Asal' => $product->origin, 'Berat' => $product->weight] as $label => $value)
        <div class="flex justify-between gap-3"><dt>{{ $label }}</dt><dd class="font-bold text-right truncate">{{ $value ?: '–' }}</dd></div>
        @endforeach
    </dl>
    <p class="mt-3 text-center font-display text-2xl font-extrabold" :class="act === {{ $index }} ? '' : 'text-navy'">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
    <div class="absolute inset-x-0 -bottom-5 text-center">
        <x-add-to-cart :product="$product" x-bind:class="act === {{ $index }} ? 'bg-[var(--cta)] text-[var(--ink)]' : 'bg-navy text-white'"
                       button-class="rounded-full px-6 py-2.5 text-sm font-bold uppercase shadow-md transition-colors" />
    </div>
</article>
