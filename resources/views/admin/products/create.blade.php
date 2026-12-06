@extends('admin.layout')
@section('title', $source ? 'Salin Produk' : 'Tambah Produk')

@section('back', route('admin.products.index'))
@section('back_label', 'daftar produk')

@section('admin-content')

    <x-admin.unsaved-guard />
    <form id="product-form" action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data" class="grid md:grid-cols-3 gap-6 items-start" x-data="unsavedGuard" @input="dirty = true" @change="dirty = true" @submit="dirty = false">
        @csrf
        @if($source)
            <input type="hidden" name="copy_from" value="{{ $source->id }}">
            <p class="md:col-span-3 bg-[var(--butter)] rounded-2xl px-4 py-3 text-sm">Menyalin dari <a href="{{ route('admin.products.edit', $source) }}" class="font-semibold underline">{{ $source->name }}</a>. Produk baru <strong>nonaktif</strong> dengan stok 0; periksa lalu aktifkan.</p>
        @endif

    {{-- Kolom kiri: data produk --}}
    <div class="md:col-span-2 space-y-5 min-w-0">
        <x-card>
            <h3 class="h-card font-display text-navy mb-5">Informasi Produk</h3>
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <x-form-input label="Nama Produk" name="name" :value="old('name', $source ? $source->name . ' (Salinan)' : null)" :required="true" />
                </div>
                <div>
                    <label class="field-label">Kategori *</label>
                    <select name="category_id" required class="field">
                        <option value="">Pilih Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $source?->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <x-form-input label="Asal Produk" name="origin" :value="old('origin', $source?->origin)" placeholder="Contoh: Kota Malang" />
                <x-form-input label="Harga (Rp)" name="price" type="number" :value="old('price', $source?->price)" :required="true" min="0" />
                <x-form-input label="Harga Coret (Rp)" name="original_price" type="number" :value="old('original_price', $source?->original_price)" min="0" />
                <x-form-input label="Stok" name="stock" type="number" :value="old('stock', 0)" :required="true" min="0" />
                <x-form-input label="Berat" name="weight" :value="old('weight', $source?->weight)" placeholder="250gr" />
                <div class="sm:col-span-2">
                    <x-form-input label="Deskripsi Singkat" name="short_description" :value="old('short_description', $source?->short_description)" />
                </div>
                <div class="sm:col-span-2">
                    <label class="field-label">Deskripsi Lengkap *</label>
                    <textarea name="description" rows="5" required class="field resize-none">{{ old('description', $source?->description) }}</textarea>
                </div>
            </div>
        </x-card>


        <x-card>
            <h3 class="h-card font-display text-navy mb-4">Pengaturan</h3>
            <div class="flex flex-wrap gap-6">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ ($errors->any() ? old('is_active') : ! $source) ? 'checked' : '' }} class="accent-navy w-4 h-4">
                    <span class="text-sm font-medium text-gray-700">Aktif (tampil di toko)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1" {{ ($errors->any() ? old('is_featured') : $source?->is_featured) ? 'checked' : '' }} class="accent-navy w-4 h-4">
                    <span class="text-sm font-medium text-gray-700">Produk Unggulan</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_bestseller" value="1" {{ ($errors->any() ? old('is_bestseller') : $source?->is_bestseller) ? 'checked' : '' }} class="accent-navy w-4 h-4">
                    <span class="text-sm font-medium text-gray-700">Produk Terlaris</span>
                </label>
            </div>
                <x-admin.hero-settings :hero-products="$heroProducts" />
        </x-card>

        <div class="flex gap-3">
            <button type="submit" class="btn-primary">{{ $source ? 'Simpan Salinan' : 'Simpan Produk' }}</button>
            <a href="{{ route('admin.products.index') }}" class="btn-ghost">Batal</a>
        </div>
    </div>

    {{-- Kolom kanan: gambar, seperti di Edit Produk --}}
    <div class="md:sticky md:top-6 min-w-0">
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-5">
                <h3 class="h-card font-display text-navy mb-1">Gambar Produk</h3>
                <p class="text-sm text-gray-500 mb-4">Gambar utama tampil di kartu produk dan paling depan di galeri.</p>
                @if($source && count($sourceImages))
                <label class="flex items-start gap-3 bg-[var(--surface)] rounded-2xl p-3 mb-4 cursor-pointer">
                    <input type="checkbox" name="copy_images" value="1" @checked($errors->any() ? old('copy_images') : true) class="w-4 h-4 mt-1">
                    <span class="text-sm"><strong>Salin {{ count($sourceImages) }} foto dari produk asal</strong>
                        <span class="flex gap-2 mt-2 flex-wrap">@foreach(array_slice($sourceImages, 0, 6) as $path)<img src="{{ asset('storage/' . $path) }}" alt="" class="w-12 h-12 rounded-xl object-cover">@endforeach</span>
                    </span>
                </label>
                @endif
                <x-admin.image-uploader form="product-form" :endpoint="route('admin.uploads.images')" name="uploads[]" :initial="old('uploads', [])" primary-hint
                    hint="Foto langsung terunggah saat dipilih; foto pertama jadi gambar utama. Foto besar dikecilkan otomatis." />
                @error('uploads')<p class="text-red-600 text-sm mt-2">{{ $message }}</p>@enderror
            </div>
    </div>
    </form>
@endsection
