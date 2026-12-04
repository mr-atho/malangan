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

    <div x-data="{ preview: null }">
        <label class="field-label" for="banner_image">{{ $banner ? 'Ganti Gambar (opsional)' : 'Gambar Banner *' }}</label>
        @if($banner)
            <img src="{{ $banner->image_url }}" x-show="! preview" alt="Gambar banner saat ini" class="w-full max-w-sm h-40 object-cover rounded-2xl mb-3 bg-gray-100">
        @endif
        <img :src="preview" x-show="preview" x-cloak alt="Pratinjau gambar baru" class="w-full max-w-sm h-40 object-cover rounded-2xl mb-3 bg-gray-100">
        <input id="banner_image" type="file" name="image" accept="image/*" @required(! $banner) class="field"
               @change="preview && URL.revokeObjectURL(preview); preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
        @error('image')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        <p class="text-xs text-gray-500 mt-1">Maksimal 2 MB.{{ $banner ? ' Kosongkan bila gambar tidak diganti.' : '' }}</p>
        @if($banner && ! $banner->has_photo)
            <p class="text-xs text-amber-700 mt-1">Ini gambar contoh; di beranda tampil sebagai ilustrasi sampai Anda mengunggah gambar.</p>
        @endif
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
