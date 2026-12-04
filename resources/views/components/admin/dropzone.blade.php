@props(['name', 'multiple' => false, 'max' => 20, 'label' => null, 'hint' => 'JPG, PNG, atau WEBP. Maks 2 MB per foto.', 'required' => false, 'accept' => 'image/jpeg,image/png,image/webp,image/gif', 'maxKb' => 2048])
@php $id = 'dz_' . Str::slug($name, '_') . '_' . Str::random(4); @endphp
{{-- Unggah foto: seret & lepas atau klik; pratinjau dan validasi di browser, validasi final tetap di server. --}}
<div x-data="dropzone({ multiple: @js((bool) $multiple), max: {{ $multiple ? (int) $max : 1 }}, accept: @js($accept), maxKb: {{ (int) $maxKb }} })"
     @dragover.window.prevent @drop.window.prevent {{ $attributes }}>
    @if($label)<p class="field-label" id="{{ $id }}_label">{{ $label }}</p>@endif
    <label for="{{ $id }}" @dragenter.prevent="over = true" @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent.stop="add($event.dataTransfer.files); over = false"
           :class="over ? 'border-[var(--navy)] bg-[var(--surface)]' : 'border-[var(--sun)] bg-white hover:border-[var(--navy)]'"
           class="flex flex-col items-center justify-center gap-1 text-center rounded-[22px] border-2 border-dashed px-4 py-6 cursor-pointer transition-colors focus-within:ring-2 focus-within:ring-[var(--navy)]">
        <svg class="w-8 h-8 text-navy" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M4 16l4.6-4.6a2 2 0 012.8 0L16 16m-2-2l1.6-1.6a2 2 0 012.8 0L20 14M14 8h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        <span class="font-semibold text-sm"><span class="text-navy underline">Pilih {{ $multiple ? 'foto' : 'gambar' }}</span> atau seret ke sini</span>
        <span class="text-xs text-gray-500">{{ $hint }}@if($multiple) Maks {{ $max }} foto sekali unggah.@endif</span>
        <input id="{{ $id }}" x-ref="input" type="file" name="{{ $name }}" accept="{{ $accept }}" @if($multiple) multiple @endif @required($required)
               @if($label) aria-labelledby="{{ $id }}_label" @endif class="sr-only" @change="add($event.target.files)">
    </label>
    <p x-show="error" x-cloak class="text-red-600 text-sm mt-2" role="alert" x-text="error"></p>
    <ul x-show="files.length" x-cloak class="mt-3 grid grid-cols-3 sm:grid-cols-4 gap-3" aria-live="polite">
        <template x-for="(item, i) in files" :key="item.url">
            <li class="relative">
                <img :src="item.url" :alt="item.file.name" class="w-full aspect-square object-cover rounded-2xl bg-gray-100">
                <span x-show="multiple && i === 0" class="absolute left-1.5 bottom-1.5 bg-[var(--cta)] text-[var(--ink)] text-xs font-bold px-2 py-0.5 rounded-full">Utama</span>
                <button type="button" @click="remove(i)" :aria-label="'Batalkan ' + item.file.name" class="absolute -top-2 -right-2 w-7 h-7 rounded-full bg-white border border-gray-200 text-red-600 shadow flex items-center justify-center">✕</button>
            </li>
        </template>
    </ul>
    @error(str_replace(['[]', '[', ']'], ['', '.', ''], $name))<p class="text-red-600 text-sm mt-2">{{ $message }}</p>@enderror
    @if($multiple)
        @foreach(array_unique($errors->get(str_replace('[]', '', $name) . '.*') ? collect($errors->get(str_replace('[]', '', $name) . '.*'))->flatten()->all() : []) as $message)<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@endforeach
    @endif
</div>

@once
<script>
document.addEventListener('alpine:init', () => Alpine.data('dropzone', ({ multiple, max, accept, maxKb }) => ({
    multiple, max, types: accept.split(','), maxKb, files: [], over: false, error: '',
    add(list) {
        const errors = [];
        for (const file of Array.from(list || [])) {
            if (! this.types.includes(file.type)) { errors.push(file.name + ' bukan jenis gambar yang diterima.'); continue }
            if (file.size > this.maxKb * 1024) { errors.push(file.name + ' lebih dari ' + (this.maxKb >= 1024 ? this.maxKb / 1024 + ' MB' : this.maxKb + ' KB') + '.'); continue }
            if (this.files.some(f => f.file.name === file.name && f.file.size === file.size)) continue;
            if (! this.multiple) this.clearAll();
            if (this.files.length >= this.max) { errors.push('Maksimal ' + this.max + ' foto sekali unggah.'); break }
            this.files.push({ file, url: URL.createObjectURL(file) });
        }
        this.error = errors.join(' ');
        this.sync();
    },
    remove(i) { URL.revokeObjectURL(this.files[i].url); this.files.splice(i, 1); this.sync() },
    clearAll() { this.files.forEach(f => URL.revokeObjectURL(f.url)); this.files = [] },
    // Isi ulang <input type=file> agar terkirim bersama form biasa.
    sync() { const dt = new DataTransfer(); this.files.forEach(f => dt.items.add(f.file)); this.$refs.input.files = dt.files },
})));
</script>
@endonce
