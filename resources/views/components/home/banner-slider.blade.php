@props(['banners'])
{{-- BANNER (dikelola dari admin) --}}
@if($banners->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8"
         x-data="{
            a: 0, n: {{ $banners->count() }}, timer: null, hover: false,
            go(i) { this.a = i; this.play() },
            paused() { return this.hover || document.hidden || this.$root.querySelector(':focus-visible') },
            play() {
                clearInterval(this.timer);
                if (this.n < 2 || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                this.timer = setInterval(() => { if (! this.paused()) this.go((this.a + 1) % this.n) }, 6000);
            }
         }"
         x-init="play()"
         @pointerenter="hover = $event.pointerType === 'mouse'" @pointerleave="hover = false; play()"
         @visibilitychange.document="play()">
    <div class="grid rounded-[36px] overflow-hidden">
        @foreach($banners as $i => $banner)
        <div :class="{ 'invisible opacity-0': a !== {{ $i }} }" class="[grid-area:1/1] grid md:grid-cols-5 items-stretch transition-opacity duration-500 {{ $i ? 'invisible opacity-0' : '' }}" style="background:{{ ['var(--panel)', 'var(--pastel)', 'var(--butter)'][$i % 3] }}">
            <div class="md:col-span-3 p-8 md:p-12 md:min-h-[260px] flex flex-col justify-center items-start">
                <h2 class="h-section font-display">{{ $banner->title }}</h2>
                @if($banner->subtitle)<p class="mt-3 max-w-lg">{{ $banner->subtitle }}</p>@endif
                @if($banner->link && $banner->button_text)<x-button :href="$banner->link" class="mt-6">{{ $banner->button_text }}</x-button>@endif
            </div>
            @if($banner->has_photo)
                <img src="{{ $banner->image_url }}" alt="" class="md:col-span-2 w-full h-48 md:h-full object-cover md:rounded-l-[56px]">
            @else
                <div class="md:col-span-2 relative h-48 md:h-auto md:rounded-l-[56px] bg-white/55 flex items-end justify-center px-4 pb-4 md:pb-8 overflow-hidden">
                    @foreach($banner->art as $j => $art)
                        <img src="{{ asset("images/art/$art.svg") }}" alt="" class="cutout {{ $j === 1 ? 'relative z-10 h-44 md:h-60' : 'h-32 md:h-44' }} w-auto min-w-0 {{ $j ? '-ml-5' : '' }}">
                    @endforeach
                </div>
            @endif
        </div>
        @endforeach
    </div>
    @if($banners->count() > 1)
    <div class="flex justify-center gap-1 mt-3">
        @foreach($banners as $i => $banner)
        <button @click="go({{ $i }})" aria-label="Banner {{ $i + 1 }}" class="p-2"><span :class="a === {{ $i }} ? 'bg-navy w-8' : 'bg-[#C5DCE8] w-3'" class="block h-3 rounded-full transition-all"></span></button>
        @endforeach
    </div>
    @endif
</section>
@endif
