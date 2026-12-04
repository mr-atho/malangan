@props(['product' => null, 'heroProducts'])
@php $others = $heroProducts->where('id', '!=', $product?->id); @endphp
<div class="mt-5 pt-5 border-t border-gray-100" x-data="{ hero: {{ ($errors->any() ? old('is_hero') : $product?->is_hero) ? 'true' : 'false' }} }">
    <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" name="is_hero" value="1" x-model="hero" class="w-4 h-4">
            <span class="text-sm font-medium text-gray-700">Tampilkan di hero beranda</span>
        </label>
        <label class="flex items-center gap-2 text-sm font-medium text-gray-700" x-show="hero" x-cloak>
            Urutan
            <select name="hero_order" class="select-admin !w-20 !py-1.5">
                @for($i = 1; $i <= \App\Models\Product::HERO_LIMIT; $i++)
                    <option value="{{ $i }}" @selected((int) old('hero_order', $product?->is_hero ? $product->hero_order : min($others->count() + 1, \App\Models\Product::HERO_LIMIT)) === $i)>{{ $i }}</option>
                @endfor
            </select>
        </label>
    </div>
    @foreach(['is_hero', 'hero_order'] as $field)
        @error($field)<p class="text-red-600 text-sm mt-2">{{ $message }}</p>@enderror
    @endforeach
    <p class="text-xs text-gray-500 mt-3">
        Maksimal {{ \App\Models\Product::HERO_LIMIT }} produk aktif.
        @if($others->isNotEmpty())
            Di hero saat ini: {{ $others->map(fn ($p) => $p->hero_order . '. ' . $p->name)->join(', ') }}.
            Memilih nomor yang sudah dipakai akan menggeser produk lain.
        @endif
    </p>
</div>
