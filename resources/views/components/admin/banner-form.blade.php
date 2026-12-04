@props(['banner' => null])
<form action="{{ $banner ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
    @csrf
    @if($banner) @method('PUT') @endif
    @foreach([
        ['title', 'Judul *', '', 200],
        ['subtitle', 'Subjudul', '', 500],
        ['link', 'Link', '/produk', 255],
        ['button_text', 'Teks Tombol', 'Belanja Sekarang', 50],
    ] as [$name, $label, $placeholder, $max])
    <div>
        <label class="field-label" for="banner_{{ $name }}">{{ $label }}</label>
        <input id="banner_{{ $name }}" type="text" name="{{ $name }}" maxlength="{{ $max }}" placeholder="{{ $placeholder }}" value="{{ old($name, $banner?->$name) }}" @required($name === 'title') class="field @error($name) border-red-300 @enderror">
        @error($name)<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
    </div>
    @endforeach
    <p class="text-xs text-gray-500">Tombol tampil bila Link dan Teks Tombol diisi.</p>

    <div>
        @if($banner)
            <p class="field-label">Gambar saat ini</p>
            <img src="{{ $banner->image_url }}" alt="Gambar banner saat ini" class="w-full max-w-sm h-40 object-cover rounded-2xl mb-3 bg-gray-100">
            @unless($banner->has_photo)<p class="text-xs text-amber-700 -mt-1 mb-3">Ini gambar contoh; di beranda tampil sebagai ilustrasi sampai Anda mengunggah gambar.</p>@endunless
        @endif
        <x-admin.dropzone name="image" :required="! $banner" :label="$banner ? 'Ganti Gambar (opsional)' : 'Gambar Banner *'" :hint="'JPG, PNG, atau WEBP, maks 2 MB.' . ($banner ? ' Kosongkan bila tidak diganti.' : '')" />
    </div>

    <div class="flex flex-wrap items-end gap-6">
        <div>
            <label class="field-label" for="banner_sort">Urutan</label>
            <input id="banner_sort" type="number" min="0" max="999" name="sort_order" value="{{ old('sort_order', $banner?->sort_order ?? 0) }}" class="field !w-28">
            @error('sort_order')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-center gap-2 cursor-pointer pb-3">
            <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : ($banner?->is_active ?? true)) class="w-4 h-4">
            <span class="text-sm font-medium text-gray-700">Aktif</span>
        </label>
    </div>

    <div class="flex flex-wrap gap-3">
        <x-button>{{ $banner ? 'Simpan Perubahan' : 'Tambah Banner' }}</x-button>
        @if($banner)<x-button :href="route('admin.banners.index')" variant="outline">Batal</x-button>@endif
    </div>
</form>
