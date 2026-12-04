@extends('admin.layout')
@section('title', 'Isi Beranda')

@section('subtitle')
    Banner diatur di menu <a href="{{ route('admin.banners.index') }}" class="font-semibold underline">Banner</a>; produk hero di tiap produk.
@endsection
@section('actions')<a href="{{ route('home') }}#kualitas" target="_blank" rel="noopener" class="btn-ghost">Lihat beranda</a>@endsection

@section('admin-content')
@php
    // Setelah gagal validasi, pakai isian terakhir (termasuk daftar kosong), bukan data tersimpan.
    $items = $errors->any() ? old('sentra.items', []) : $sentra['items'];
    $error = fn ($key) => $errors->first($key);
@endphp
<form action="{{ route('admin.home-content.update') }}" method="POST" class="max-w-3xl space-y-5">
    @csrf @method('PUT')

    @if($errors->any())<p role="alert" class="bg-red-50 text-red-700 rounded-2xl px-4 py-3 text-sm font-semibold">Periksa kembali isian yang ditandai.</p>@endif

    {{-- Kualitas --}}
    <x-card>
        <h2 class="h-card text-navy mb-1">Kualitas Tanpa Tanding</h2>
        <p class="text-sm text-gray-500 mb-5">Judul besar, produk di tengah, dua teks pendek, dan pita berjalan.</p>
        <div class="grid sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="field-label" for="q_title">Judul</label>
                <textarea id="q_title" name="quality[title]" rows="2" maxlength="60" required class="field resize-none font-display font-extrabold uppercase">{{ old('quality.title', $quality['title']) }}</textarea>
                <p class="text-xs text-gray-500 mt-1">Tekan Enter untuk pindah baris. Maks 60 karakter.</p>
                @if($error('quality.title'))<p class="text-red-600 text-sm mt-1">{{ $error('quality.title') }}</p>@endif
            </div>
            <div class="sm:col-span-2">
                <label class="field-label" for="q_product">Produk di tengah</label>
                <select id="q_product" name="quality[product_id]" class="select-admin">
                    <option value="">Otomatis (kopi terlaris atau produk unggulan)</option>
                    @foreach($products as $product)<option value="{{ $product->id }}" @selected((string) old('quality.product_id', $quality['product_id']) === (string) $product->id)>{{ $product->name }}{{ $product->is_active ? '' : ' (nonaktif — memakai otomatis)' }}</option>@endforeach
                </select>
                @if($error('quality.product_id'))<p class="text-red-600 text-sm mt-1">{{ $error('quality.product_id') }}</p>@endif
            </div>
            @foreach(['text_left' => 'Teks kiri', 'text_right' => 'Teks kanan (di bawah pita)'] as $key => $label)
            <div>
                <label class="field-label" for="q_{{ $key }}">{{ $label }}</label>
                <textarea id="q_{{ $key }}" name="quality[{{ $key }}]" rows="3" maxlength="200" class="field resize-none">{{ old("quality.$key", $quality[$key]) }}</textarea>
                @if($error("quality.$key"))<p class="text-red-600 text-sm mt-1">{{ $error("quality.$key") }}</p>@endif
            </div>
            @endforeach
            <div class="sm:col-span-2">
                <label class="field-label" for="q_marquee">Teks pita berjalan</label>
                <input id="q_marquee" name="quality[marquee]" maxlength="30" required class="field" value="{{ old('quality.marquee', $quality['marquee']) }}">
                <p class="text-xs text-gray-500 mt-1">Dipakai di dua pita berjalan beranda.</p>
                @if($error('quality.marquee'))<p class="text-red-600 text-sm mt-1">{{ $error('quality.marquee') }}</p>@endif
            </div>
        </div>
    </x-card>

    {{-- Sentra --}}
    <x-card>
        <div x-data="{ items: @js(array_values($items)), max: {{ \App\Support\HomeContent::MAX_SENTRA }},
                add() { if (this.items.length < this.max) { this.items.push({ place: '', info: '', link: '/produk' }); this.$nextTick(() => this.$root.querySelector('[data-row]:last-of-type input').focus()) } },
                move(i, d) { const j = i + d; [this.items[i], this.items[j]] = [this.items[j], this.items[i]] } }">
            <h2 class="h-card text-navy mb-1">Sentra Kami</h2>
            <p class="text-sm text-gray-500 mb-5">Kartu sentra pengrajin. Tiap kartu menuju daftar produk sesuai tautannya.</p>
            <label class="field-label" for="s_title">Judul</label>
            <input id="s_title" name="sentra[title]" maxlength="40" required class="field mb-5" value="{{ old('sentra.title', $sentra['title']) }}">
            @if($error('sentra.title'))<p class="text-red-600 text-sm -mt-4 mb-4">{{ $error('sentra.title') }}</p>@endif

            <ol class="space-y-3">
                <template x-for="(item, i) in items" :key="i">
                    <li data-row class="bg-[var(--surface)] rounded-2xl p-4">
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <p class="font-semibold text-sm" x-text="'Sentra ' + (i + 1)"></p>
                            <div class="flex gap-1.5">
                                <button type="button" class="icon-action" data-tip="Naikkan" :aria-label="'Naikkan sentra ' + (i + 1)" :disabled="i === 0" :class="i === 0 && 'opacity-30'" @click="move(i, -1)">↑</button>
                                <button type="button" class="icon-action" data-tip="Turunkan" :aria-label="'Turunkan sentra ' + (i + 1)" :disabled="i === items.length - 1" :class="i === items.length - 1 && 'opacity-30'" @click="move(i, 1)">↓</button>
                                <button type="button" class="icon-action icon-action-danger" data-tip="Hapus" :aria-label="'Hapus sentra ' + (i + 1)" @click="items.splice(i, 1)">✕</button>
                            </div>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <label class="block"><span class="field-label">Nama tempat *</span>
                                <input class="field" :name="'sentra[items][' + i + '][place]'" x-model="item.place" maxlength="40" required></label>
                            <label class="block"><span class="field-label">Keterangan</span>
                                <input class="field" :name="'sentra[items][' + i + '][info]'" x-model="item.info" maxlength="80"></label>
                            <label class="block sm:col-span-2"><span class="field-label">Tautan *</span>
                                <div class="flex flex-wrap gap-2">
                                    <input class="field flex-1 min-w-[200px]" :name="'sentra[items][' + i + '][link]'" x-model="item.link" maxlength="255" required placeholder="/produk?search=Sanan">
                                    <select class="select-admin !w-auto" aria-label="Isi tautan dari kategori" @change="if ($event.target.value) item.link = '/produk?category=' + $event.target.value; $event.target.value = ''">
                                        <option value="">Pilih kategori…</option>
                                        @foreach($categories as $category)<option value="{{ $category->slug }}">{{ $category->name }}</option>@endforeach
                                    </select>
                                </div>
                            </label>
                        </div>
                    </li>
                </template>
            </ol>
            @foreach(collect($errors->getMessages())->filter(fn ($m, $k) => str_starts_with($k, 'sentra.items'))->flatten()->unique() as $message)
                <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
            @endforeach
            <p x-show="! items.length" class="text-sm text-gray-500 text-center py-6 border-2 border-dashed border-gray-200 rounded-2xl">Belum ada sentra. Bagian ini disembunyikan di beranda.</p>
            <button type="button" class="btn-ghost mt-4 disabled:opacity-40" @click="add()" :disabled="items.length >= max">+ Tambah sentra</button>
            <span class="text-xs text-gray-500 ml-2" x-text="items.length + ' / ' + max"></span>
        </div>
    </x-card>

    <x-button>Simpan Isi Beranda</x-button>
</form>
@endsection
