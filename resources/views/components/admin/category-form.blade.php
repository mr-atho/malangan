@props(['category' => null])
<form action="{{ $category ? route('admin.categories.update', $category) : route('admin.categories.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
    @csrf
    @if($category) @method('PUT') @endif
    @php
        $icons = ['🍜', '🍱', '🍪', '🥟', '🌶️', '☕', '🍵', '🍯', '🍎', '🍓', '🌿', '🎭', '🏺', '🧵', '👘', '👜', '💍', '📿', '🪵', '🎨', '🧸', '🎁', '🛍️', '⭐'];
        $redirects = $category?->redirects()->pluck('old_slug') ?? collect();
    @endphp
    <div class="grid grid-cols-[1fr_110px] gap-3" x-data="{ icon: @js(old('icon', $category?->icon ?? '')), pick: false }">
        <div>
            <label class="field-label" for="cat_name">Nama Kategori *</label>
            <input id="cat_name" name="name" maxlength="100" required class="field @error('name') border-red-300 @enderror" value="{{ old('name', $category?->name) }}">
            @error('name')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>
        <div class="relative">
            <label class="field-label" for="cat_icon">Ikon</label>
            <button type="button" class="field text-center text-xl !h-[46px] flex items-center justify-center gap-1" @click="pick = ! pick" :aria-expanded="pick" aria-controls="cat_icon_list">
                <span x-text="icon || '＋'"></span><span class="text-xs text-gray-400" aria-hidden="true">▾</span>
            </button>
            <input type="hidden" id="cat_icon" name="icon" :value="icon">
            <div id="cat_icon_list" x-show="pick" x-cloak @click.outside="pick = false" @keydown.escape="pick = false"
                 class="absolute right-0 z-20 mt-1 w-64 bg-white border border-gray-200 rounded-2xl shadow-lg p-3">
                <p class="text-xs text-gray-500 mb-2">Pilih ikon</p>
                <div class="grid grid-cols-6 gap-1">
                    @foreach($icons as $emoji)
                        <button type="button" class="w-9 h-9 rounded-xl text-xl hover:bg-[var(--surface)]" :class="icon === @js($emoji) ? 'bg-[var(--butter)]' : ''"
                                @click="icon = @js($emoji); pick = false" aria-label="Ikon {{ $emoji }}">{{ $emoji }}</button>
                    @endforeach
                </div>
                <label class="field-label !mt-3" for="cat_icon_custom">Atau ketik/tempel emoji lain</label>
                <div class="flex gap-2">
                    <input id="cat_icon_custom" maxlength="50" class="field text-center text-lg" x-model="icon" placeholder="🛍️">
                    <button type="button" class="btn-ghost !px-3 text-sm" @click="icon = ''; pick = false">Kosongkan</button>
                </div>
                <p class="text-[11px] text-gray-400 mt-1">Mac: Control + Command + Spasi. Windows: tombol Windows + titik.</p>
            </div>
        </div>
    </div>
    @if($category)
    <div x-data="{ slug: @js(old('slug', $category->slug)), original: @js($category->slug) }">
        <label class="field-label" for="cat_slug">Alamat *</label>
        <div class="flex items-stretch rounded-xl border border-gray-200 focus-within:ring-2 focus-within:ring-navy/20 overflow-hidden @error('slug') border-red-300 @enderror">
            <span class="px-3 flex items-center text-sm text-gray-500 bg-gray-50 border-r border-gray-200 whitespace-nowrap">/produk?category=</span>
            <input id="cat_slug" name="slug" required maxlength="100" x-model="slug" class="flex-1 min-w-0 px-3 py-2.5 text-sm outline-none" pattern="[a-z0-9]+(-[a-z0-9]+)*"
                   @blur="slug = slug.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '')">
        </div>
        @error('slug')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        <div class="flex flex-wrap gap-x-4 gap-y-1 mt-1 text-xs">
            <button type="button" class="text-navy underline"
                    @click="slug = document.getElementById('cat_name').value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '')">Sesuaikan dengan nama</button>
            <span x-show="slug !== original" x-cloak class="text-amber-700">Alamat lama <code x-text="original"></code> akan dialihkan otomatis ke alamat baru.</span>
        </div>
        @if($redirects->isNotEmpty())
            <p class="text-xs text-gray-500 mt-1">Alamat lama yang dialihkan ke sini: @foreach($redirects as $r)<code>{{ $r }}</code>@if(! $loop->last), @endif @endforeach</p>
        @endif
    </div>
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
