@props(['products'])
@php $rupiah = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp
{{-- POPULER --}}
@if($products->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <x-ribbon-heading>Populer</x-ribbon-heading>
    <div class="grid sm:grid-cols-3 gap-14 sm:gap-6 lg:gap-12 mt-16 items-end max-w-5xl mx-auto">
        @foreach($products as $i => $p)
        <article class="relative text-center pb-5">
            <div class="absolute inset-x-0 mx-auto {{ $i === 0 ? 'w-full max-w-[15rem] aspect-square rounded-full bg-[var(--panel)] bottom-14' : 'w-full max-w-[14rem] h-56 rounded-[36px] bg-[var(--surface)] bottom-5' }}"></div>
            <a href="{{ route('products.show', $p->slug) }}" class="relative block group">
                <x-product-cutout :product="$p" class="{{ $i === 0 ? 'w-60' : 'w-48' }} mx-auto group-hover:-translate-y-2 transition-transform" />
                <h3 class="relative w-64 max-w-full mx-auto -mt-6 px-7 py-2.5 font-display font-extrabold text-sm uppercase leading-tight {{ $i === 0 ? 'ribbon-both bg-[var(--surface)] text-navy' : 'bg-navy text-white sm:w-56' }}">{{ $p->name }}</h3>
            </a>
            <div class="relative mt-3">
                <x-add-to-cart :product="$p" button-class="btn-primary !px-6 !py-2 !text-lg font-display">{{ $rupiah($p->price) }} +</x-add-to-cart>
            </div>
        </article>
        @endforeach
    </div>
</section>
@endif
