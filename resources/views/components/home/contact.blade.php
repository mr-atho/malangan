{{-- KONTAK --}}
<section id="kontak" class="scroll-mt-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 grid lg:grid-cols-2 gap-14 lg:gap-6 items-end">
    <form class="relative bg-[var(--surface)] rounded-[36px] p-8 md:p-10 pb-14" x-data="{ name: '', msg: '' }"
          @submit.prevent="location.href = 'mailto:info@malangan.com?subject=' + encodeURIComponent('Pesan dari ' + name) + '&body=' + encodeURIComponent(msg)">
        <h2 class="h-section font-display text-navy mb-5">Kontak</h2>
        <label class="field-label">Nama
            <input x-model="name" required placeholder="Masukkan namamu..." class="field mt-1.5 mb-4"></label>
        <label class="field-label">Pesan
            <textarea x-model="msg" required rows="3" placeholder="Tulis pesanmu..." class="field mt-1.5"></textarea></label>
        <div class="absolute inset-x-0 -bottom-5 text-center"><x-button class="!font-bold uppercase">Tulis email</x-button></div>
    </form>
    <a href="{{ route('products.index') }}" class="relative block rounded-[36px] bg-[var(--panel)] text-[var(--ink)] p-8 pb-24 md:p-12 md:pb-24 min-h-[240px] group">
        <h2 class="h-section font-display">Matur nuwun!</h2>
        <p class="mt-3 max-w-sm text-lg font-medium">Setiap belanjamu ikut menghidupi pengrajin lokal Malang Raya.</p>
        <span class="absolute right-6 bottom-6 w-14 h-14 rounded-full bg-[var(--surface)] text-navy text-2xl font-bold flex items-center justify-center group-hover:translate-x-1 transition-transform">→</span>
    </a>
</section>
