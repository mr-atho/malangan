@props(['product', 'form' => null])
@php
    $images = \App\Http\Controllers\Admin\ProductController::imagesPayload($product);
    $btn = 'w-8 h-8 inline-flex items-center justify-center rounded-full border-[1.5px] border-[var(--sun)] bg-white text-navy hover:border-[var(--navy)] disabled:opacity-30 disabled:cursor-not-allowed disabled:hover:border-[var(--sun)]';
@endphp
{{-- Gambar produk: urut, jadikan utama, hapus, dan unggah tanpa memuat ulang halaman, jadi isian form produk tidak hilang. --}}
<div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-5"
     x-data="productImages(@js($images))" @product-images.window="images = $event.detail">
    <h3 class="h-card font-display text-navy mb-1" x-text="'Gambar Produk (' + images.length + ')'">Gambar Produk ({{ count($images) }})</h3>
    <p class="text-sm text-gray-500 mb-4">Gambar utama tampil di kartu produk dan paling depan di galeri. Perubahan di sini langsung tersimpan.</p>

    <ul class="space-y-3 mb-5" x-show="images.length">
        <template x-for="(img, i) in images" :key="img.id">
            <li class="flex items-start gap-3 p-2.5 rounded-2xl" :class="img.primary && ! img.sample ? 'bg-[var(--butter)]' : 'bg-[var(--surface)]'">
                <img :src="img.url" :alt="'Gambar ' + (i + 1)" class="w-16 h-16 object-cover rounded-xl shrink-0">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold leading-tight" x-text="'Gambar ' + (i + 1)"></p>
                    <p class="text-xs mt-0.5 h-4" :class="img.sample ? 'text-gray-500' : 'font-semibold text-gold'"
                       x-text="img.sample ? 'Foto contoh, disembunyikan' : (img.primary ? '★ Utama' : '')"></p>
                    {{-- Selalu empat tombol di posisi yang sama --}}
                    <div class="flex gap-1.5 mt-2">
                        <button type="button" class="{{ $btn }}" :disabled="busy || i === 0" @click="act(img.move, 'PATCH', { direction: 'up' })" title="Naikkan" :aria-label="'Naikkan gambar ' + (i + 1)">↑</button>
                        <button type="button" class="{{ $btn }}" :disabled="busy || i === images.length - 1" @click="act(img.move, 'PATCH', { direction: 'down' })" title="Turunkan" :aria-label="'Turunkan gambar ' + (i + 1)">↓</button>
                        <button type="button" class="{{ $btn }}" :class="img.primary && ! img.sample ? '!bg-[var(--cta)] !border-[var(--cta)] !opacity-100' : ''"
                                :disabled="busy || img.primary || img.sample" @click="act(img.makePrimary, 'PATCH')"
                                :title="img.primary ? 'Sudah gambar utama' : (img.sample ? 'Foto contoh tidak bisa jadi utama' : 'Jadikan utama')"
                                :aria-label="img.primary ? 'Gambar ' + (i + 1) + ' sudah utama' : 'Jadikan gambar ' + (i + 1) + ' utama'">★</button>
                        <form :action="img.destroy" method="POST" :data-confirm="'Gambar ' + (i + 1) + ' akan dihapus dari produk ini.'" data-confirm-title="Hapus gambar?"
                              @submit.prevent="act(img.destroy, 'DELETE').then(() => { delete $el.dataset.confirmed; window.dispatchEvent(new CustomEvent('confirm-reset')) })">
                            <button class="{{ $btn }} !text-red-600" :disabled="busy" title="Hapus" :aria-label="'Hapus gambar ' + (i + 1)">✕</button>
                        </form>
                    </div>
                </div>
            </li>
        </template>
    </ul>
    <p x-show="! images.length" class="text-sm text-gray-500 mb-4 text-center py-6 border-2 border-dashed border-gray-200 rounded-2xl">Belum ada gambar</p>
    <p x-show="message" x-cloak class="text-sm mb-4" :class="error ? 'text-red-600' : 'text-emerald-700'" role="status" x-text="message"></p>

    <x-admin.image-uploader :form="$form" :endpoint="route('admin.products.images.store', $product)" field="images[]" label="Tambah Gambar"
        hint="JPG, PNG, WEBP, atau GIF. Foto besar dikecilkan otomatis dan langsung masuk galeri." />
</div>

@once
<script>
document.addEventListener('alpine:init', () => Alpine.data('productImages', (images) => ({
    images, busy: false, message: '', error: false,
    async act(url, method, body = {}) {
        this.busy = true; this.message = '';
        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: JSON.stringify({ ...body, _method: method }),
            });
            const data = await res.json().catch(() => ({}));
            if (! res.ok) throw new Error(res.status === 419 ? 'Sesi habis. Muat ulang halaman.' : (data.message || 'Gagal menyimpan perubahan gambar.'));
            this.images = data.images; this.message = data.message; this.error = false;
        } catch (e) {
            this.message = e.message; this.error = true;
        } finally {
            this.busy = false;
        }
    },
})));
</script>
@endonce
