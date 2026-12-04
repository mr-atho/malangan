@props(['product'])
@php
    $images = $product->images;
    $btn = 'w-9 h-9 inline-flex items-center justify-center rounded-full border-[1.5px] border-[var(--sun)] bg-white text-navy hover:border-[var(--navy)] disabled:opacity-30 disabled:cursor-not-allowed';
@endphp
<div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-5">
    <h3 class="h-card font-display text-navy mb-1">Gambar Produk ({{ $images->count() }})</h3>
    <p class="text-sm text-gray-500 mb-4">Gambar utama tampil di kartu produk dan paling depan di galeri.</p>

    @if($images->isNotEmpty())
    <ul class="space-y-3 mb-5">
        @foreach($images as $img)
        @php
            $primary = $product->thumbnail === $img->image;
            $sample = \App\Models\Product::isPlaceholderPhoto($img->image);
        @endphp
        <li class="flex flex-wrap items-center gap-3 p-2.5 rounded-2xl {{ $primary && ! $sample ? 'bg-[var(--butter)]' : 'bg-[var(--surface)]' }}">
            <img src="{{ $img->url }}" alt="Gambar {{ $loop->iteration }}" class="w-16 h-16 object-cover rounded-xl shrink-0">
            <div class="flex-1 min-w-[70px] text-sm">
                <p class="font-semibold">Gambar {{ $loop->iteration }}</p>
                @if($sample)<p class="text-xs text-gray-500">Foto contoh, disembunyikan</p>
                @elseif($primary)<p class="text-xs font-semibold text-gold">★ Utama</p>@endif
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach(['up' => ['Naikkan', '↑', $loop->first], 'down' => ['Turunkan', '↓', $loop->last]] as $direction => [$label, $icon, $disabled])
                <form action="{{ route('admin.products.images.move', [$product, $img]) }}" method="POST">
                    @csrf @method('PATCH')
                    <input type="hidden" name="direction" value="{{ $direction }}">
                    <button @disabled($disabled) class="{{ $btn }}" title="{{ $label }}" aria-label="{{ $label }} gambar {{ $loop->parent->iteration }}">{{ $icon }}</button>
                </form>
                @endforeach
                @if(! $primary && ! $sample)
                <form action="{{ route('admin.products.images.primary', [$product, $img]) }}" method="POST">
                    @csrf @method('PATCH')
                    <button class="{{ $btn }}" title="Jadikan utama" aria-label="Jadikan gambar {{ $loop->iteration }} utama">★</button>
                </form>
                @endif
                <form action="{{ route('admin.products.images.destroy', [$product, $img]) }}" method="POST" onsubmit="return confirm('Hapus gambar ini?')">
                    @csrf @method('DELETE')
                    <button class="{{ $btn }} !text-red-600" title="Hapus" aria-label="Hapus gambar {{ $loop->iteration }}">✕</button>
                </form>
            </div>
        </li>
        @endforeach
    </ul>
    @else
    <p class="text-sm text-gray-500 mb-4 text-center py-6 border-2 border-dashed border-gray-200 rounded-2xl">Belum ada gambar</p>
    @endif

    <form action="{{ route('admin.products.images.store', $product) }}" method="POST" enctype="multipart/form-data">
        @csrf
        <label class="field-label" for="product_images">Tambah Gambar</label>
        <input id="product_images" type="file" name="images[]" accept="image/*" multiple required class="field mb-2">
        @foreach(collect($errors->get('images'))->merge(collect($errors->get('images.*'))->flatten())->unique() as $error)
            <p class="text-red-600 text-sm mb-2">{{ $error }}</p>
        @endforeach
        <button class="btn-primary w-full">Upload Gambar</button>
        <p class="text-xs text-gray-500 mt-2 text-center">Bisa pilih beberapa sekaligus. Maks 2 MB per file.</p>
    </form>
</div>
