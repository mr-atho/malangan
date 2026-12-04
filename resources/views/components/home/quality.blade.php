@props(['product' => null, 'content'])
{{-- KUALITAS --}}
<section id="kualitas" class="scroll-mt-24 relative overflow-hidden text-[var(--ink)] pt-14 sm:pt-10 pb-56 lg:pb-32">
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="font-display font-black uppercase leading-[.95] text-5xl sm:text-7xl lg:text-8xl">{!! nl2br(e($content['title'])) !!}</h2>
        @if($product)
        <x-product-cutout :product="$product" :alt="$product->name" class="relative z-10 w-52 sm:w-72 mx-auto -mt-9 sm:-mt-14" />
        @endif
        @if($content['text_left'])
        <div class="lg:absolute left-8 bottom-32 text-left max-w-[260px] mx-auto mt-6 lg:mt-0">
            <svg class="w-16 h-12 text-navy mb-2 ml-20 hidden lg:block" viewBox="0 0 64 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M4 44C10 20 34 24 30 36S8 34 24 18 48 8 58 8M50 2l9 6-7 8"/></svg>
            <p class="leading-relaxed">{{ $content['text_left'] }}</p>
        </div>
        @endif
    </div>
    <x-marquee :text="$content['marquee']" class="absolute z-20 -inset-x-8 bottom-28 lg:bottom-20 -rotate-[5deg] 2xl:-rotate-[3deg]" />
    @if($content['text_right'])
    <div class="absolute z-20 inset-x-0 mx-auto lg:mx-0 lg:left-auto lg:right-[max(2rem,calc(50vw-38rem))] bottom-0 text-left max-w-[270px]">
        <p class="leading-relaxed">{{ $content['text_right'] }}</p>
    </div>
    @endif
    <img src="{{ asset('images/art/apel-satu.svg') }}" alt="" class="floaty absolute right-[4%] xl:right-[8%] top-2 w-12 sm:w-16 xl:w-24">
    <img src="{{ asset('images/art/biji.svg') }}" alt="" class="floaty absolute left-[4%] top-4 w-10 blur-[2px]" style="animation-delay:-3s">
</section>
