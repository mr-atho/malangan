@extends('admin.layout')
@section('title', 'Stok')

@section('subtitle', number_format($products->total(), 0, ',', '.') . ' produk' . ($filters ? ' sesuai filter' : ''))

@section('admin-content')
@php $rows = $products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name . ' (stok ' . $p->stock . ')'])->values(); @endphp

@if($errors->any())<p role="alert" class="bg-red-50 text-red-700 rounded-2xl px-4 py-3 text-sm font-semibold mb-4">{{ $errors->first() }}</p>@endif

{{-- Summary cards --}}
<div class="grid grid-cols-3 gap-4 mb-6">
    <a href="{{ route('admin.stock.index', ['filter' => 'empty'] + array_diff_key($filters, ['filter' => 1])) }}"
       class="rounded-2xl p-4 border-2 transition-all {{ $filter === 'empty' ? 'bg-red-50 border-red-300' : 'bg-white border-gray-100 hover:border-red-200' }}">
        <p class="text-2xl font-bold {{ $filter === 'empty' ? 'text-red-600' : 'text-red-500' }}">{{ $summary['empty'] }}</p>
        <p class="text-sm font-medium text-gray-600 mt-0.5">Stok Habis</p>
    </a>
    <a href="{{ route('admin.stock.index', ['filter' => 'low'] + array_diff_key($filters, ['filter' => 1])) }}"
       class="rounded-2xl p-4 border-2 transition-all {{ $filter === 'low' ? 'bg-amber-50 border-amber-300' : 'bg-white border-gray-100 hover:border-amber-200' }}">
        <p class="text-2xl font-bold {{ $filter === 'low' ? 'text-amber-600' : 'text-amber-500' }}">{{ $summary['low'] }}</p>
        <p class="text-sm font-medium text-gray-600 mt-0.5">Stok Menipis (&le;5)</p>
    </a>
    <a href="{{ route('admin.stock.index', ['filter' => 'safe'] + array_diff_key($filters, ['filter' => 1])) }}"
       class="rounded-2xl p-4 border-2 transition-all {{ $filter === 'safe' ? 'bg-emerald-50 border-emerald-300' : 'bg-white border-gray-100 hover:border-emerald-200' }}">
        <p class="text-2xl font-bold {{ $filter === 'safe' ? 'text-emerald-600' : 'text-emerald-500' }}">{{ $summary['safe'] }}</p>
        <p class="text-sm font-medium text-gray-600 mt-0.5">Stok Aman (&gt;5)</p>
    </a>
</div>

<x-admin.bulk-select scope="stock" noun="produk" :action="route('admin.stock.bulk')" :rows="$rows" :filters="$filters" :deletable="false"
    :actions="[
        'set' => ['label' => 'Atur stok', 'input' => 'Stok baru', 'note' => 'Stok semua produk terpilih diganti dengan angka ini.'],
        'add' => ['label' => 'Tambah stok', 'input' => 'Tambah sebanyak', 'note' => 'Angka ini ditambahkan ke stok masing-masing produk.'],
        'subtract' => ['label' => 'Kurangi stok', 'input' => 'Kurangi sebanyak', 'note' => 'Stok dikurangi angka ini; tidak akan kurang dari 0.'],
    ]">
<x-admin.list-card>
    <x-slot:toolbar>
        <x-admin.filter-bar route="admin.stock.index" :filters="$filters" :options="$filterOptions" :per-page="$perPage" placeholder="Cari nama produk" />
    </x-slot:toolbar>
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50 border-b border-gray-100">
                <x-admin.select-all />
                <x-admin.sort-th column="name" label="Produk" :sort="$sort" :dir="$dir" class="px-2 py-3.5 font-semibold text-gray-600" />
                <x-admin.sort-th column="category" label="Kategori" :sort="$sort" :dir="$dir" class="px-4 py-3.5 font-semibold text-gray-600 hidden md:table-cell" />
                <x-admin.sort-th column="stock" label="Stok Saat Ini" align="center" :sort="$sort" :dir="$dir" class="px-4 py-3.5 font-semibold text-gray-600 w-36" />
                <th class="text-left px-4 py-3.5 font-semibold text-gray-600 w-64">Update Stok</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($products as $product)
            <tr class="transition-colors" :class="has({{ $product->id }}) ? 'bg-[var(--surface)]' : 'hover:bg-gray-50'">
                <x-admin.select-row :id="$product->id" :name="$product->name" />
                <td class="px-2 py-3.5">
                    <div class="flex items-center gap-3">
                        <x-product-image class="w-9 h-9" :product="$product" />
                        <div>
                            <p class="font-medium text-gray-800">{{ $product->name }}</p>
                            <a href="{{ route('admin.products.edit', $product) }}" class="text-xs text-gray-400 hover:text-navy transition-colors">Edit produk →</a>
                        </div>
                    </div>
                </td>
                <td class="px-4 py-3.5 text-gray-500 text-xs hidden md:table-cell">{{ $product->category->name }}</td>
                <td class="px-4 py-3.5 text-center">
                    @if($product->stock === 0)
                        <span class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-1 rounded-full bg-red-100 text-red-600">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-500 inline-block"></span> Habis
                        </span>
                    @elseif($product->stock <= 5)
                        <span class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-1 rounded-full bg-amber-100 text-amber-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 inline-block"></span> {{ $product->stock }} unit
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block"></span> {{ $product->stock }} unit
                        </span>
                    @endif
                </td>
                <td class="px-4 py-3.5">
                    <form action="{{ route('admin.stock.update', $product) }}" method="POST" class="flex items-center gap-2">
                        @csrf @method('PATCH')
                        <div class="flex items-center border-2 border-gray-200 rounded-xl overflow-hidden bg-white focus-within:border-navy transition-colors">
                            <button aria-label="Kurangi jumlah" type="button" onclick="let i=this.nextElementSibling; i.value=Math.max(0,+i.value-1)"
                                    class="px-3 py-2.5 text-gray-400 hover:bg-gray-100 hover:text-navy transition-colors"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/></svg></button>
                            <input type="number" name="stock" value="{{ $product->stock }}" min="0"
                                   class="w-16 border-0 text-center text-sm font-semibold bg-transparent focus:ring-0"
                                   style="appearance:textfield;-moz-appearance:textfield;">
                            <button aria-label="Tambah jumlah" type="button" onclick="let i=this.previousElementSibling; i.value=+i.value+1"
                                    class="px-3 py-2.5 text-gray-400 hover:bg-gray-100 hover:text-navy transition-colors"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button>
                        </div>
                        <button type="submit"
                                class="btn-xs btn-xs-solid whitespace-nowrap">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            Simpan
                        </button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="text-center py-12 text-gray-400">
                    <p class="text-2xl mb-2">📦</p>
                    <p>Tidak ada produk ditemukan</p>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    <x-slot:footer>
        @if($products->total() > 0)
            {{ $products->links() }}
            <x-admin.per-page route="admin.stock.index" :filters="$filters" :per-page="$perPage" />
        @endif
    </x-slot:footer>
</x-admin.list-card>
</x-admin.bulk-select>

@endsection
