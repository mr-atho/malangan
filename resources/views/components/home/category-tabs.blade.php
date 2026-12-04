@props(['categories'])
{{-- TAB KATEGORI + KARTU PRODUK --}}
@if($categories->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12"
         x-data="{
            tab: 0, act: 1, counts: @js($categories->map(fn ($c) => $c->activeProducts->count())),
            pick(t) { this.tab = t; this.act = Math.min(1, this.counts[t] - 1); this.slide(); this.$nextTick(() => { this.reveal(); this.revealTab() }) },
            pill: '',
            slide() { const el = this.$refs.bar.querySelectorAll('[role=tab]')[this.tab]; this.pill = `left:${el.offsetLeft}px;width:${el.offsetWidth}px` },
            revealTab() {
                const bar = this.$refs.bar, el = bar.querySelectorAll('[role=tab]')[this.tab];
                const b = bar.getBoundingClientRect(), c = el.getBoundingClientRect();
                bar.scrollBy({ left: c.left + c.width / 2 - b.left - b.width / 2, behavior: 'smooth' });
            },
            move(d) { const n = this.counts[this.tab]; this.act = (this.act + d + n) % n; this.$nextTick(() => this.reveal()) },
            reveal() {
                const box = this.$refs['row' + this.tab], el = box.querySelectorAll('[data-card]')[this.act];
                const b = box.getBoundingClientRect(), c = el.getBoundingClientRect();
                const mid = c.left + c.width / 2 - b.left, half = el.offsetWidth / 2 + 8;
                // Layar kecil: kartu di tengah. Layar besar: geser secukupnya agar kartu utuh.
                const by = b.width < 700 ? mid - b.width / 2
                    : mid - half < 0 ? mid - half
                    : mid + half > b.width ? mid + half - b.width : 0;
                box.scrollBy({ left: by, behavior: 'smooth' });
            }
         }"
         x-init="act = Math.min(1, counts[0] - 1); $nextTick(() => { reveal(); slide() }); document.fonts.ready.then(() => slide())"
         @resize.window="slide()">
    <div x-ref="bar" class="bg-navy rounded-tl-2xl rounded-tr-2xl rounded-br-[48px] overflow-x-auto no-scrollbar">
        <div class="relative flex min-w-max lg:min-w-0" role="tablist">
            <span class="tab-pill" :style="pill" :class="tab && 'rounded-tl-2xl'" aria-hidden="true"></span>
            @foreach($categories as $i => $category)
            <button role="tab" @click="pick({{ $i }})" :aria-selected="tab === {{ $i }}"
                    :class="tab === {{ $i }} ? 'text-navy' : 'text-white hover:text-white/80'"
                    class="relative z-10 flex-auto px-6 lg:px-3 py-5 font-display font-extrabold text-sm lg:text-xs xl:text-sm uppercase whitespace-nowrap transition-colors duration-500">{{ $category->name }}</button>
            @endforeach
        </div>
    </div>

    <div class="relative mt-4 lg:px-14">
        <button @click="move(-1)" aria-label="Sebelumnya" class="absolute left-0 top-1/2 z-20 w-11 h-11 rounded-full border-2 border-white bg-navy text-white text-xl font-bold hover:brightness-90">‹</button>
        <button @click="move(1)" aria-label="Berikutnya" class="absolute right-0 top-1/2 z-20 w-11 h-11 rounded-full border-2 border-white bg-navy text-white text-xl font-bold hover:brightness-90">›</button>

        <div class="grid overflow-hidden">
        @foreach($categories as $i => $category)
        <div x-ref="row{{ $i }}" class="tab-panel overflow-x-auto no-scrollbar {{ $i ? 'is-after' : 'is-on' }}"
             :class="{ 'is-on': tab === {{ $i }}, 'is-before': tab > {{ $i }}, 'is-after': tab < {{ $i }} }">
            <div class="flex items-center gap-6 w-max mx-auto px-12 lg:px-2 pt-8 pb-14">
                @foreach($category->activeProducts as $j => $p)
                <x-product-tab-card :product="$p" :index="$j" />
                @endforeach
            </div>
        </div>
        @endforeach
        </div>
    </div>
</section>
@endif
