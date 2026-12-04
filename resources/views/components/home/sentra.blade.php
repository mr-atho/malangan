{{-- SENTRA PENGRAJIN --}}
<section id="sentra" class="scroll-mt-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <div class="grid lg:grid-cols-[150px_1fr] gap-10 lg:gap-16">
        <div class="bg-[var(--surface)] rounded-2xl flex items-center justify-center p-5">
            <h2 class="h-section font-display text-navy lg:[writing-mode:vertical-rl] lg:rotate-180">Sentra kami</h2>
        </div>
        <div>
            <div class="grid sm:grid-cols-2 gap-8 lg:gap-12">
                @foreach([
                    ['Sanan', 'Sentra keripik tempe, Kota Malang', ['search' => 'Sanan']],
                    ['Dinoyo', 'Sentra gerabah & keramik, Kota Malang', ['search' => 'Dinoyo']],
                    ['Polowijen', 'Topeng Malangan, Kota Malang', ['category' => 'topeng-kesenian']],
                    ['Batu', 'Kebun apel, Kota Batu', ['category' => 'buah-produk-alam']],
                ] as $i => [$place, $info, $query])
                <x-sentra-card :place="$place" :info="$info" :href="route('products.index', $query)" :rotate="$i * 90" />
                @endforeach
            </div>
            <p class="text-center mt-10"><a href="{{ route('products.index') }}" class="font-bold uppercase underline underline-offset-4 hover:text-gold">Lihat semua</a></p>
        </div>
    </div>
</section>
