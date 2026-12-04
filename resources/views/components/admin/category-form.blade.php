@props(['category' => null])
<form action="{{ $category ? route('admin.categories.update', $category) : route('admin.categories.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
    @csrf
    @if($category) @method('PUT') @endif
    <div class="grid grid-cols-[1fr_110px] gap-3">
        <div>
            <label class="field-label" for="cat_name">Nama Kategori *</label>
            <input id="cat_name" name="name" maxlength="100" required class="field @error('name') border-red-300 @enderror" value="{{ old('name', $category?->name) }}">
            @error('name')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="field-label" for="cat_icon">Ikon</label>
            <input id="cat_icon" name="icon" maxlength="50" placeholder="🛍️" class="field text-center text-xl" value="{{ old('icon', $category?->icon) }}">
        </div>
    </div>
    @if($category)
        <p class="text-xs text-gray-500 -mt-2">Alamat tetap <code>/produk?category={{ $category->slug }}</code> walau nama diganti.</p>
    @endif
    <div>
        <label class="field-label" for="cat_desc">Deskripsi</label>
        <textarea id="cat_desc" name="description" rows="3" maxlength="5000" class="field resize-none">{{ old('description', $category?->description) }}</textarea>
        <p class="text-xs text-gray-500 mt-1">Dipakai sebagai deskripsi halaman kategori di Google.</p>
        @error('description')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
    </div>
    <div class="flex flex-wrap items-end gap-6">
        <div>
            <label class="field-label" for="cat_sort">Urutan</label>
            <input id="cat_sort" type="number" min="0" max="65535" name="sort_order" class="field !w-28" value="{{ old('sort_order', $category?->sort_order ?? 0) }}">
        </div>
        <label class="flex items-center gap-2 cursor-pointer pb-3">
            <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : ($category?->is_active ?? true)) class="w-4 h-4">
            <span class="text-sm font-medium text-gray-700">Aktif (tampil di toko)</span>
        </label>
    </div>
    @if($category?->image)
        <div class="flex items-center gap-4">
            <img src="{{ asset('storage/' . $category->image) }}" alt="Gambar kategori saat ini" class="w-20 h-20 rounded-2xl object-cover">
            <label class="flex items-center gap-2 text-sm text-red-700 cursor-pointer"><input type="checkbox" name="remove_image" value="1" class="w-4 h-4"> Hapus gambar</label>
        </div>
    @endif
    <x-admin.dropzone name="image" :max-kb="1024" :label="$category?->image ? 'Ganti gambar (opsional)' : 'Gambar (opsional)'" hint="JPG, PNG, atau WEBP, maks 1 MB." />
    <div class="flex flex-wrap gap-3">
        <x-button class="{{ $category ? '' : 'w-full' }}">{{ $category ? 'Simpan Perubahan' : 'Tambah Kategori' }}</x-button>
        @if($category)<x-button :href="route('admin.categories.index')" variant="outline">Batal</x-button>@endif
    </div>
</form>
