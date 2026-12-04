@props(['products'])
@php
    $rupiah = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $heroItems = $products->map(fn ($p) => [
        'id'    => $p->id,
        'name'  => $p->name,
        'word'  => Str::upper(Str::before($p->name, ' ')),
        'desc'  => $p->short_description,
        'price' => $rupiah($p->price),
        'img'   => $p->display_image,
        'photo' => $p->has_photo,
        'url'   => route('products.show', $p->slug),
        'stock' => $p->stock,
    ]);
@endphp
{{-- HERO --}}
@if($heroItems->isNotEmpty())
<section class="relative overflow-hidden pb-10"
         x-data="{
            items: @js($heroItems), cur: 0, prev: -1, timer: null, hover: false, delay: 5000,
            get item() { return this.items[this.cur] },
            go(i) { if (i !== this.cur) { this.prev = this.cur; this.cur = i } this.play() },
            // Kelas tiap lapisan: aktif, baru ditinggalkan (keluar ke kiri), atau menunggu (di kanan).
            state(i) { return i === this.cur ? 'is-on' : i === this.prev ? 'is-out' : 'is-next' },
            calm() { return matchMedia('(prefers-reduced-motion: reduce)').matches },
            paused() { return this.hover || document.hidden || this.$root.querySelector(':focus-visible') },
            play() {
                clearInterval(this.timer);
                if (this.items.length < 2 || this.calm()) return;
                this.timer = setInterval(() => { if (! this.paused()) this.go((this.cur + 1) % this.items.length) }, this.delay);
            }
         }"
         x-init="play()"
         @pointerenter="hover = $event.pointerType === 'mouse'" @pointerleave="hover = false; play()"
         @visibilitychange.document="play()">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 lg:min-h-[620px] grid md:grid-cols-2 gap-8">
        <div class="pt-10 lg:pt-16 relative z-10">
            <h1><span class="block text-lg sm:text-2xl tracking-wide uppercase">Oleh-oleh khas Malang, setiap karya punya cerita.</span>
            <span class="block font-display font-black uppercase leading-none mt-2 text-4xl sm:text-5xl md:text-4xl lg:text-5xl xl:text-6xl">Mana <span class="text-navy">ceritamu</span>?</span></h1>

            <div class="grid mt-8 lg:mt-12">
                @foreach($heroItems as $i => $hero)
                <div class="hero-layer hero-text {{ $i ? 'is-next' : 'is-on' }}" :class="{ 'is-on': state({{ $i }}) === 'is-on', 'is-out': state({{ $i }}) === 'is-out', 'is-next': state({{ $i }}) === 'is-next' }">
                    <h2 class="font-display font-extrabold uppercase">{{ $hero['name'] }}</h2>
                    <p class="mt-2 max-w-md leading-relaxed">{{ $hero['desc'] }}</p>
                    <p class="mt-4 flex items-baseline gap-4">
                        <span class="text-sm font-semibold uppercase text-gold">Unggulan</span>
                        <span class="font-display font-extrabold text-3xl text-navy">{{ $hero['price'] }}</span>
                    </p>
                </div>
                @endforeach
            </div>
            <div class="mt-5 flex flex-wrap items-center gap-3">
                <form action="{{ route('cart.add') }}" method="POST">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $heroItems[0]['id'] }}" :value="item.id">
                    <input type="hidden" name="quantity" value="1">
                    <button class="btn-primary btn-accent !font-bold uppercase disabled:opacity-50" :disabled="item.stock < 1" x-text="item.stock < 1 ? 'Stok habis' : '+ Keranjang'">+ Keranjang</button>
                </form>
                <a :href="item.url" href="{{ $heroItems[0]['url'] }}" class="btn-ghost bg-[var(--surface)]">Lihat detail</a>
            </div>

            {{-- Pemilih produk: bar hijau menempel ke sisi kiri layar --}}
            <div class="relative mt-14 mb-4 h-24 flex items-center">
                <div class="absolute inset-y-0 right-0 lg:right-16 -left-[50vw] bg-navy rounded-r-2xl"></div>
                <div class="relative flex items-center gap-1 min-[380px]:gap-3 md:gap-1 lg:gap-6 pl-2">
                    @foreach($products as $i => $p)
                    <button @click="go({{ $i }})" aria-label="{{ $p->name }}" :aria-pressed="cur === {{ $i }}"
                            :class="cur === {{ $i }} ? 'w-24 h-24 min-[380px]:w-28 min-[380px]:h-28 lg:w-32 lg:h-32 bg-[var(--surface)] border-[var(--panel)]' : 'w-14 h-14 lg:w-16 lg:h-16 border-transparent'"
                            class="shrink-0 rounded-full border-[6px] flex items-center justify-center transition-all duration-700 ease-[cubic-bezier(.22,1,.36,1)]">
                        <img src="{{ $p->display_image }}" alt="" class="w-4/5 h-4/5 {{ $p->has_photo ? 'object-cover rounded-full' : 'object-contain' }}">
                    </button>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="relative h-[400px] sm:h-[480px] md:h-auto">
            <div class="absolute inset-y-0 md:inset-y-6 left-24 sm:left-40 md:left-20 lg:left-32 -right-[50vw] rounded-l-[56px] bg-[var(--panel)]"></div>
            <div class="absolute inset-y-0 lg:inset-y-6 right-0 grid items-center justify-items-end font-display font-black leading-none text-5xl sm:text-7xl md:text-5xl lg:text-7xl xl:text-8xl" aria-hidden="true">
                @foreach($heroItems as $i => $hero)
                <div class="hero-layer hero-word flex items-center gap-1 sm:gap-2 {{ $i ? 'is-next' : 'is-on' }}" :class="{ 'is-on': state({{ $i }}) === 'is-on', 'is-out': state({{ $i }}) === 'is-out', 'is-next': state({{ $i }}) === 'is-next' }"
                     @if(strlen($hero['word']) > 6) style="zoom:{{ round(6 / strlen($hero['word']), 3) }}" @endif>
                    <span class="vtext text-navy">{{ $hero['word'] }}</span>
                    <span class="vtext text-outline">{{ $hero['word'] }}</span>
                </div>
                @endforeach
            </div>
            <div class="absolute left-0 lg:-left-6 top-1/2 -translate-y-1/2 w-48 min-[380px]:w-56 sm:w-80 md:w-56 lg:w-80 xl:w-[370px] z-10 grid items-center">
                @foreach($heroItems as $i => $hero)
                <a href="{{ $hero['url'] }}" class="hero-layer hero-image {{ $i ? 'is-next' : 'is-on' }}" :class="{ 'is-on': state({{ $i }}) === 'is-on', 'is-out': state({{ $i }}) === 'is-out', 'is-next': state({{ $i }}) === 'is-next' }">
                    <img src="{{ $hero['img'] }}" alt="{{ $hero['name'] }}" {!! $i ? 'loading="lazy"' : 'fetchpriority="high"' !!} class="w-full {{ $hero['photo'] ? 'cutout-photo' : 'cutout' }}">
                </a>
                @endforeach
            </div>
            <img src="{{ asset('images/art/apel-satu.svg') }}" alt="" class="floaty absolute -top-2 right-2 w-20 sm:w-24">
            <img src="{{ asset('images/art/biji.svg') }}" alt="" class="floaty absolute bottom-4 left-[42%] w-16 blur-[2px]" style="animation-delay:-2s">
            <img src="{{ asset('images/art/apel-satu.svg') }}" alt="" class="floaty absolute top-6 -left-6 w-12 blur-[2px]" style="animation-delay:-4s">
        </div>
    </div>
</section>
@endif
