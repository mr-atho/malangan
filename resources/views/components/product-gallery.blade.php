@props(['product'])
{{-- Galeri produk: gambar utama, thumbnail, dan preview layar penuh. --}}
@php
    $images = $product->images
        ->reject(fn ($img) => \App\Models\Product::isPlaceholderPhoto($img->image))
        ->toBase()->map(fn ($img) => ['src' => asset('storage/' . $img->image), 'photo' => true])
        ->prepend(['src' => $product->display_image, 'photo' => $product->has_photo])
        ->unique('src')->values();
    $chevron = ['prev' => 'M15 19l-7-7 7-7', 'next' => 'M9 5l7 7-7 7'];
@endphp
<div {{ $attributes }}
     x-data="{
        imgs: @js($images), cur: 0, modal: false, zoom: false, x0: null,
        get img() { return this.imgs[this.cur] },
        get multi() { return this.imgs.length > 1 },
        go(i) {
            this.cur = (i + this.imgs.length) % this.imgs.length; this.zoom = false;
            this.$nextTick(() => {
                for (const row of [this.$refs.thumbs, this.$refs.modalThumbs]) {
                    const el = row?.children[this.cur];
                    if (el) row.scrollTo({ left: el.offsetLeft - (row.clientWidth - el.offsetWidth) / 2, behavior: 'smooth' });
                }
            });
        },
        open() { this.modal = true; document.body.style.overflow = 'hidden'; this.$nextTick(() => { this.$refs.close.focus({ preventScroll: true }); this.go(this.cur) }) },
        close() { this.modal = false; this.zoom = false; document.body.style.overflow = ''; this.$refs.main.focus({ preventScroll: true }) },
        swipe(e) {
            if (this.x0 === null || this.zoom || ! this.multi) return;
            const d = this.x0 - e.changedTouches[0].clientX; this.x0 = null;
            if (Math.abs(d) > 45) this.go(this.cur + Math.sign(d));
        },
        tab(e) {
            const f = [...this.$refs.dialog.querySelectorAll('button')].filter(b => b.offsetParent), last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); last.focus() }
            else if (! e.shiftKey && document.activeElement === last) { e.preventDefault(); f[0].focus() }
        }
     }"
     @keydown.window.escape="modal && close()"
     @keydown.window.arrow-left="modal && multi && go(cur - 1)"
     @keydown.window.arrow-right="modal && multi && go(cur + 1)">

    <div class="relative rounded-[36px] overflow-hidden" style="background:{{ $product->tile_color }}">
        <button type="button" x-ref="main" @click="open()" aria-label="Perbesar gambar"
                @touchstart.passive="x0 = $event.touches[0].clientX" @touchend="swipe($event)"
                class="block w-full aspect-square cursor-zoom-in">
            <img src="{{ $images[0]['src'] }}" :src="img.src" alt="{{ $product->name }}"
                 :class="img.photo ? 'object-cover' : 'object-contain p-[14%] drop-shadow-xl'"
                 class="w-full h-full select-none" draggable="false">
        </button>

        <div class="absolute top-4 left-4 flex flex-col items-start gap-2 pointer-events-none">
            @if($product->discount_percent > 0)<span class="bg-red-600 text-white text-xs font-bold px-3 py-1 rounded-full">-{{ $product->discount_percent }}%</span>@endif
            @if($product->is_bestseller)<span class="bg-[var(--badge)] text-[var(--ink)] text-xs font-bold px-3 py-1 rounded-full">🔥 Terlaris</span>@endif
            @if($product->stock <= 0)<span class="bg-zinc-800 text-white text-xs font-bold px-3 py-1 rounded-full">Habis</span>@endif
        </div>

        @if($images->count() > 1)
            <button type="button" @click="go(cur - 1)" aria-label="Gambar sebelumnya" class="gallery-arrow left-3"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="{{ $chevron['prev'] }}"/></svg></button>
            <button type="button" @click="go(cur + 1)" aria-label="Gambar berikutnya" class="gallery-arrow right-3"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="{{ $chevron['next'] }}"/></svg></button>
            <span class="absolute bottom-4 right-4 bg-white text-navy text-xs font-bold px-3 py-1.5 rounded-full pointer-events-none" x-text="(cur + 1) + ' / ' + imgs.length">1 / {{ $images->count() }}</span>
        @endif
    </div>

    @if($images->count() > 1)
    <div x-ref="thumbs" class="relative flex gap-3 overflow-x-auto no-scrollbar mt-3 p-1">
        @foreach($images as $i => $image)
        <button type="button" @click="go({{ $i }})" aria-label="Gambar {{ $i + 1 }}" :aria-current="cur === {{ $i }}"
                :class="cur === {{ $i }} ? 'ring-[3px] ring-[var(--navy)]' : 'opacity-70 hover:opacity-100'"
                class="shrink-0 w-[72px] h-[72px] sm:w-20 sm:h-20 rounded-2xl overflow-hidden bg-[var(--tile)] transition">
            <img src="{{ $image['src'] }}" alt="" class="w-full h-full {{ $image['photo'] ? 'object-cover' : 'object-contain p-2' }}">
        </button>
        @endforeach
    </div>
    @endif

    {{-- Preview layar penuh --}}
    <template x-teleport="body">
        <div x-show="modal" x-cloak x-transition.opacity x-ref="dialog" role="dialog" aria-modal="true" aria-label="Preview {{ $product->name }}"
             @keydown.tab="tab($event)"
             class="fixed inset-0 z-[110] flex flex-col bg-[var(--cream)]">
            <div class="flex items-center justify-between gap-4 px-4 sm:px-8 py-4">
                <p class="font-display font-extrabold uppercase text-sm sm:text-base truncate">{{ $product->name }}</p>
                <div class="flex items-center gap-3 shrink-0">
                    <span x-show="multi" class="text-sm font-bold text-navy" x-text="(cur + 1) + ' / ' + imgs.length"></span>
                    <button type="button" x-ref="close" @click="close()" aria-label="Tutup" class="w-11 h-11 rounded-full bg-navy text-white flex items-center justify-center hover:brightness-90">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <div class="relative flex-1 min-h-0 sm:px-24" @click.self="close()">
                <div class="h-full w-full" :class="zoom ? 'overflow-auto' : 'overflow-hidden'" @click.self="close()"
                     @touchstart.passive="x0 = $event.touches.length === 1 ? $event.touches[0].clientX : null" @touchend="swipe($event)">
                    <img :src="img.src" alt="{{ $product->name }}" @click="zoom = ! zoom" draggable="false"
                         :class="zoom ? 'w-[200%] max-w-none cursor-zoom-out' : 'w-full h-full object-contain cursor-zoom-in px-4'" class="select-none">
                </div>
                <button x-show="multi" type="button" @click="go(cur - 1)" aria-label="Gambar sebelumnya" class="gallery-arrow left-3 sm:left-6"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="{{ $chevron['prev'] }}"/></svg></button>
                <button x-show="multi" type="button" @click="go(cur + 1)" aria-label="Gambar berikutnya" class="gallery-arrow right-3 sm:right-6"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="{{ $chevron['next'] }}"/></svg></button>
            </div>

            @if($images->count() > 1)
            <div class="py-4 px-4">
                <div x-ref="modalThumbs" class="relative flex gap-3 overflow-x-auto no-scrollbar p-1 w-fit max-w-full mx-auto">
                    @foreach($images as $i => $image)
                    <button type="button" @click="go({{ $i }})" aria-label="Gambar {{ $i + 1 }}"
                            :class="cur === {{ $i }} ? 'ring-[3px] ring-[var(--navy)]' : 'opacity-70 hover:opacity-100'"
                            class="shrink-0 w-16 h-16 rounded-xl overflow-hidden bg-white transition">
                        <img src="{{ $image['src'] }}" alt="" class="w-full h-full {{ $image['photo'] ? 'object-cover' : 'object-contain p-1.5' }}">
                    </button>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </template>
</div>
