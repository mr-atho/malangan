@props([
    'form',                 // id form yang menunggu unggahan selesai sebelum disimpan
    'endpoint',             // URL unggah satu foto
    'field' => 'image',     // nama field file di endpoint
    'name' => null,         // bila diisi: path hasil unggahan ikut terkirim sebagai input tersembunyi (Tambah Produk)
    'initial' => [],        // path yang sudah terunggah sebelumnya (mis. setelah validasi gagal)
    'max' => 20,
    'label' => 'Tambah Foto',
    'hint' => 'JPG, PNG, WEBP, atau GIF. Foto besar dikecilkan otomatis.',
    'primaryHint' => false, // tandai foto pertama sebagai "Utama"
])
@php
    $id = 'up_' . Str::random(6);
    $initialItems = collect($initial)->filter(fn ($p) => is_string($p) && str_starts_with($p, \App\Support\StagedUpload::DIR . '/'))
        ->map(fn ($p) => ['path' => $p, 'url' => asset('storage/' . $p)])->values();
@endphp
{{-- Foto langsung terunggah saat dipilih, satu per satu dengan progres; isian form lain tidak tersentuh. --}}
<div x-data="imageUploader({ form: @js($form), endpoint: @js($endpoint), field: @js($field), name: @js($name), initial: @js($initialItems), max: {{ (int) $max }} })"
     @dragover.window.prevent @drop.window.prevent {{ $attributes }}>
    <p class="field-label" id="{{ $id }}_label">{{ $label }}</p>
    <label for="{{ $id }}" @dragenter.prevent="over = true" @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent.stop="add($event.dataTransfer.files); over = false"
           :class="over ? 'border-[var(--navy)] bg-[var(--surface)]' : 'border-[var(--sun)] bg-white hover:border-[var(--navy)]'"
           class="flex flex-col items-center justify-center gap-1 text-center rounded-[22px] border-2 border-dashed px-4 py-6 cursor-pointer transition-colors focus-within:ring-2 focus-within:ring-[var(--navy)]">
        <svg class="w-8 h-8 text-navy" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M4 16l4.6-4.6a2 2 0 012.8 0L16 16m-2-2l1.6-1.6a2 2 0 012.8 0L20 14M14 8h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        <span class="font-semibold text-sm"><span class="text-navy underline">Pilih foto</span> atau seret ke sini</span>
        <span class="text-xs text-gray-500">{{ $hint }}</span>
        <input id="{{ $id }}" x-ref="input" type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple aria-labelledby="{{ $id }}_label" class="sr-only"
               @change="add($event.target.files); $event.target.value = ''">
    </label>

    <p x-show="notice" x-cloak class="text-sm mt-2" :class="noticeError ? 'text-red-600' : 'text-gray-500'" role="status" x-text="notice"></p>

    <ul x-show="items.length" x-cloak class="mt-3 grid grid-cols-3 gap-3" aria-live="polite">
        <template x-for="(item, i) in items" :key="item.key">
            <li class="relative">
                <img :src="item.url" :alt="item.name" class="w-full aspect-square object-cover rounded-2xl bg-gray-100" :class="item.status === 'error' ? 'opacity-40' : ''">
                @if($primaryHint)
                <span x-show="i === 0 && item.status === 'done'" class="absolute left-1.5 bottom-1.5 bg-[var(--cta)] text-[var(--ink)] text-xs font-bold px-2 py-0.5 rounded-full">Utama</span>
                @endif
                <div x-show="item.status === 'working'" class="absolute inset-x-2 bottom-2">
                    <div class="h-1.5 rounded-full bg-white/80 overflow-hidden"><div class="h-full bg-[var(--navy)] transition-all" :style="`width:${item.progress}%`"></div></div>
                    <p class="text-[11px] text-center mt-0.5 font-semibold text-navy bg-white/80 rounded" x-text="item.progress < 5 ? 'Menyiapkan…' : item.progress + '%'"></p>
                </div>
                <div x-show="item.status === 'error'" class="absolute inset-0 flex flex-col items-center justify-center gap-1 p-1 text-center">
                    <p class="text-[11px] font-semibold text-red-700 leading-tight" x-text="item.error"></p>
                    <button type="button" x-show="item.retry" class="text-xs underline text-navy" @click="process(item)">Coba lagi</button>
                </div>
                <button type="button" @click="remove(i)" :aria-label="'Hapus ' + item.name" class="absolute -top-2 -right-2 w-7 h-7 rounded-full bg-white border border-gray-200 text-red-600 shadow flex items-center justify-center">✕</button>
                @if($name)
                <template x-if="item.status === 'done' && item.path"><input type="hidden" name="{{ $name }}" :value="item.path" form="{{ $form }}"></template>
                @endif
            </li>
        </template>
    </ul>
</div>

@once
<script>
document.addEventListener('alpine:init', () => Alpine.data('imageUploader', (o) => ({
    ...o, items: [], over: false, notice: '', noticeError: false, seq: 0,
    init() {
        this.items = o.initial.map(f => ({ key: ++this.seq, name: f.path.split('/').pop(), url: f.url, path: f.path, status: 'done', progress: 100 }));
        // Simpan ditahan sampai semua foto selesai terunggah.
        const form = document.getElementById(this.form);
        form?.addEventListener('submit', (e) => {
            if (this.busy) {
                e.preventDefault(); e.stopImmediatePropagation();
                this.say('Tunggu sebentar, foto masih diunggah. Form tersimpan setelah unggahan selesai.');
                this.saveAfter = e.submitter || true;
            } else if (this.failed) {
                e.preventDefault(); e.stopImmediatePropagation();
                this.say('Ada foto yang gagal diunggah. Coba lagi atau hapus foto itu dulu.', true);
                this.$el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }, true);
        window.addEventListener('beforeunload', (e) => { if (this.busy) { e.preventDefault(); e.returnValue = '' } });
    },
    get busy() { return this.items.some(i => i.status === 'working') },
    get failed() { return this.items.some(i => i.status === 'error') },
    say(msg, error = false) { this.notice = msg; this.noticeError = error },
    // Hanya mode form (Tambah Produk) yang mengubah isian; di Edit Produk foto langsung tersimpan.
    touch() { if (this.name) document.getElementById(this.form)?.dispatchEvent(new Event('change', { bubbles: true })) },
    add(list) {
        const files = Array.from(list || []);
        const room = this.max - this.items.length;
        if (files.length > room) this.say('Maksimal ' + this.max + ' foto sekali tambah; ' + (files.length - Math.max(room, 0)) + ' foto dilewati.', true);
        else this.say('');
        files.slice(0, Math.max(room, 0)).forEach(file => {
            const item = { key: ++this.seq, name: file.name, file, url: URL.createObjectURL(file), status: 'working', progress: 0, error: '', retry: true };
            this.items.push(item);
            this.process(this.items[this.items.length - 1]);
        });
    },
    remove(i) {
        const item = this.items[i];
        item.xhr?.abort();
        if (item.file) URL.revokeObjectURL(item.url);
        this.items.splice(i, 1);
        this.touch();
    },
    async process(item) {
        item.status = 'working'; item.progress = 0; item.error = '';
        if (! /^image\/(jpeg|png|webp|gif)$/.test(item.file.type)) return this.fail(item, 'Format tidak didukung (pakai JPG/PNG/WEBP).', false);
        let file;
        try { file = await this.shrink(item.file) } catch (e) { return this.fail(item, 'Foto tidak bisa dibaca.', false) }
        if (file.size > 2048 * 1024) return this.fail(item, 'Masih lebih dari 2 MB setelah dikecilkan.', false);
        const data = new FormData();
        data.append(this.field, file, file.name);
        const xhr = item.xhr = new XMLHttpRequest();
        xhr.open('POST', this.endpoint);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name=csrf-token]').content);
        xhr.upload.onprogress = (e) => { if (e.lengthComputable) item.progress = Math.max(5, Math.round(e.loaded / e.total * 95)) };
        xhr.onerror = () => this.fail(item, 'Koneksi terputus.');
        xhr.onload = () => {
            let body = {}; try { body = JSON.parse(xhr.responseText) } catch (e) {}
            if (xhr.status >= 200 && xhr.status < 300) return this.done(item, body);
            if (xhr.status === 419) return this.fail(item, 'Sesi habis. Muat ulang halaman.', false);
            if (xhr.status === 413) return this.fail(item, 'Foto terlalu besar untuk server.', false);
            const first = body.errors ? Object.values(body.errors).flat()[0] : null;
            this.fail(item, first || body.message || 'Gagal mengunggah.', xhr.status >= 500 || xhr.status === 429);
        };
        xhr.send(data);
    },
    done(item, body) {
        item.progress = 100; item.xhr = null;
        if (body.images) {
            // Mode Edit Produk: foto langsung masuk galeri produk.
            window.dispatchEvent(new CustomEvent('product-images', { detail: body.images }));
            URL.revokeObjectURL(item.url);
            this.items.splice(this.items.indexOf(item), 1);
        } else {
            item.status = 'done'; item.path = body.path;
        }
        this.touch();
        if (! this.busy && this.saveAfter) {
            const submitter = this.saveAfter; this.saveAfter = null;
            if (this.failed) return this.say('Ada foto yang gagal diunggah. Coba lagi atau hapus foto itu dulu.', true);
            this.say('');
            const form = document.getElementById(this.form);
            form.requestSubmit(submitter instanceof HTMLElement && form.contains(submitter) ? submitter : undefined);
        }
    },
    fail(item, message, retry = true) {
        item.status = 'error'; item.error = message; item.retry = retry; item.xhr = null;
        if (this.saveAfter && ! this.busy) { this.saveAfter = null; this.say('Ada foto yang gagal diunggah, jadi form belum disimpan.', true) }
    },
    // Kecilkan di browser: sisi terpanjang maks 2000 px, WEBP (atau JPEG) mutu 85%. GIF dibiarkan agar animasinya tetap.
    async shrink(file) {
        if (file.type === 'image/gif') return file;
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, 2000 / Math.max(bitmap.width, bitmap.height));
        if (scale === 1 && file.size <= 1536 * 1024) { bitmap.close?.(); return file }
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale); canvas.height = Math.round(bitmap.height * scale);
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close?.();
        const blob = (type, q) => new Promise(r => canvas.toBlob(r, type, q));
        let out = await blob('image/webp', 0.85);
        if (! out || out.type !== 'image/webp') out = await blob('image/jpeg', 0.85);
        if (out.size > 2048 * 1024) out = await blob(out.type, 0.7);
        const ext = out.type === 'image/webp' ? 'webp' : 'jpg';
        return new File([out], file.name.replace(/\.[^.]+$/, '') + '.' + ext, { type: out.type });
    },
})));
</script>
@endonce
