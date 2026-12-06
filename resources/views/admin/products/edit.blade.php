@extends('admin.layout')
@section('title', 'Edit Produk')

@section('back', route('admin.products.index'))
@section('back_label', 'daftar produk')
@section('subtitle', $product->name)
@section('actions')<a href="{{ route('products.show', $product->slug) }}" target="_blank" rel="noopener" class="btn-ghost">Lihat di toko</a><a href="{{ route('admin.products.copy', $product) }}" class="btn-ghost">Salin Produk</a>@endsection

@section('admin-content')


<div class="grid md:grid-cols-3 gap-6 items-start">

    {{-- Kolom Kiri: Form --}}
    <div class="md:col-span-2 space-y-5">
        <x-admin.unsaved-guard />
        <form id="product-form" action="{{ route('admin.products.update', $product) }}" method="POST" enctype="multipart/form-data" class="space-y-5" x-data="unsavedGuard" @input="dirty = true" @change="dirty = true" @submit="dirty = false">
            @csrf @method('PUT')
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
                <h3 class="h-card font-display text-navy mb-5">Informasi Produk</h3>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="field-label">Nama Produk *</label>
                        <input type="text" name="name" value="{{ old('name', $product->name) }}" required class="field">
                    </div>
                    <div>
                        <label class="field-label">Kategori *</label>
                        <select name="category_id" required class="field">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="field-label">Asal Produk</label>
                        <input type="text" name="origin" value="{{ old('origin', $product->origin) }}" class="field">
                    </div>
                    <div>
                        <label class="field-label">Harga (Rp) *</label>
                        <input type="number" name="price" value="{{ old('price', $product->price) }}" required min="0" class="field">
                    </div>
                    <div>
                        <label class="field-label">Harga Coret (Rp)</label>
                        <input type="number" name="original_price" value="{{ old('original_price', $product->original_price) }}" min="0" class="field">
                    </div>
                    <div>
                        <label class="field-label">Stok *</label>
                        <input type="number" name="stock" value="{{ old('stock', $product->stock) }}" required min="0" class="field">
                    </div>
                    <div>
                        <label class="field-label">Berat</label>
                        <input type="text" name="weight" value="{{ old('weight', $product->weight) }}" class="field">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="field-label">Deskripsi Singkat</label>
                        <input type="text" name="short_description" value="{{ old('short_description', $product->short_description) }}" maxlength="500" class="field">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="field-label">Deskripsi Lengkap *</label>
                        <textarea name="description" rows="5" required class="field resize-none">{{ old('description', $product->description) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
                <h3 class="h-card font-display text-navy mb-4">Pengaturan</h3>
                <div class="flex flex-wrap gap-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ ($errors->any() ? old('is_active') : $product->is_active) ? 'checked' : '' }} class="accent-navy w-4 h-4">
                        <span class="text-sm font-medium text-gray-700">Aktif</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" {{ ($errors->any() ? old('is_featured') : $product->is_featured) ? 'checked' : '' }} class="accent-navy w-4 h-4">
                        <span class="text-sm font-medium text-gray-700">Produk Unggulan</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_bestseller" value="1" {{ ($errors->any() ? old('is_bestseller') : $product->is_bestseller) ? 'checked' : '' }} class="accent-navy w-4 h-4">
                        <span class="text-sm font-medium text-gray-700">Produk Terlaris</span>
                    </label>
                </div>
                <x-admin.hero-settings :product="$product" :hero-products="$heroProducts" />
            </div>

            <div class="flex gap-3">
                <button type="submit" class="btn-primary">Simpan Perubahan</button>
                <a href="{{ route('admin.products.index') }}" class="btn-ghost">Batal</a>
            </div>
        </form>
    </div>

    {{-- Kolom Kanan: gambar --}}
    <div class="lg:sticky lg:top-24 min-w-0">
        <x-admin.product-images :product="$product" form="product-form" />
    </div>

</div>
@endsection
