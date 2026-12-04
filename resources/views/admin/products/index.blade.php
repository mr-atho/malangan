@extends('admin.layout')
@section('title', 'Produk')

@section('subtitle', number_format($products->total(), 0, ',', '.') . ' produk' . ($filters ? ' sesuai filter' : ''))
@section('actions')<a href="{{ route('admin.products.create') }}" class="btn-primary whitespace-nowrap"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg> Tambah Produk</a>@endsection

@section('admin-content')
@php $rows = $products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->values(); @endphp

@if($errors->any())<p role="alert" class="bg-red-50 text-red-700 rounded-2xl px-4 py-3 text-sm font-semibold mb-4">{{ $errors->first() }}</p>@endif

<x-admin.bulk-select scope="products" noun="produk" :action="route('admin.products.bulk')" :rows="$rows" :filters="$filters"
    :matching-count="$matchingCount" :can-match-all="$filters && $products->hasPages()"
    delete-note="Tindakan ini permanen. Riwayat pesanan tetap menyimpan nama dan harga produk."
    :actions="[
        'activate' => ['label' => 'Aktifkan', 'note' => 'Produk akan tampil di toko.'],
        'deactivate' => ['label' => 'Nonaktifkan', 'note' => 'Produk disembunyikan dari toko dan dikeluarkan dari hero.'],
    ]">
<x-admin.list-card>
    <x-slot:toolbar>
        <x-admin.filter-bar route="admin.products.index" :filters="$filters" :options="$filterOptions" :per-page="$perPage" placeholder="Cari nama produk" />
    </x-slot:toolbar>
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
            <tr>
                <x-admin.select-all />
                <x-admin.sort-th column="name" label="Produk" :sort="$sort" :dir="$dir" class="px-2 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider" />
                <x-admin.sort-th column="category" label="Kategori" :sort="$sort" :dir="$dir" class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider hidden md:table-cell" />
                <x-admin.sort-th column="price" label="Harga" :sort="$sort" :dir="$dir" class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider" />
                <x-admin.sort-th column="stock" label="Stok" align="center" :sort="$sort" :dir="$dir" class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider" />
                <th class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider hidden lg:table-cell">Status</th>
                <th class="text-right px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($products as $product)
            <tr :class="has({{ $product->id }}) ? 'bg-[var(--surface)]' : 'hover:bg-gray-50'">
                <x-admin.select-row :id="$product->id" :name="$product->name" />
                <td class="px-2 py-3.5">
                    <div class="flex items-center gap-3">
                        <x-product-image class="w-10 h-10"
                            :product="$product"
                            :icon="$product->category->icon ?? '🛍️'" />
                        <div class="min-w-0">
                            <p class="font-medium text-gray-800">{{ $product->name }}</p>
                            @if($product->is_featured)<span class="text-xs text-amber-600 bg-amber-50 px-1.5 py-0.5 rounded">Unggulan</span>@endif
                            @if($product->is_bestseller)<span class="text-xs text-orange-600 bg-orange-50 px-1.5 py-0.5 rounded ml-1">Laris</span>@endif
                            @if($product->is_hero)<span class="text-xs text-emerald-700 bg-emerald-100 px-1.5 py-0.5 rounded ml-1">Hero {{ $product->hero_order }}</span>@endif
                        </div>
                    </div>
                </td>
                <td class="px-4 py-3.5 text-gray-600 hidden md:table-cell">{{ $product->category->name }}</td>
                <td class="px-4 py-3.5 font-semibold text-navy">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                <td class="px-4 py-3.5 text-center">
                    <span class="font-semibold {{ $product->stock === 0 ? 'text-red-500' : ($product->stock <= 5 ? 'text-amber-500' : 'text-emerald-600') }}">{{ $product->stock }}</span>
                </td>
                <td class="px-4 py-3.5 text-center hidden lg:table-cell">
                    <x-status-badge :status="$product->is_active ? 'active' : 'inactive'" />
                </td>
                <td class="px-5 py-3.5 text-right">
                    <div class="flex items-center justify-end gap-2">
                        <x-admin.action icon="edit" label="Edit" :href="route('admin.products.edit', $product)" />
                        <x-admin.action icon="copy" label="Salin" :href="route('admin.products.copy', $product)" />
                        <x-admin.action icon="delete" label="Hapus" danger method="DELETE" :action="route('admin.products.destroy', $product)" :confirm="'Produk ' . $product->name . ' akan dihapus.'" confirm-title="Hapus produk?" />
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-center py-12 text-gray-500">{{ $filters ? 'Tidak ada produk yang cocok' : 'Belum ada produk' }}@if($filters)<br><a href="{{ route('admin.products.index') }}" class="btn-ghost mt-4">Reset filter</a>@endif</td></tr>
            @endforelse
        </tbody>
    </table>
    <x-slot:footer>
        @if($products->total() > 0)
            {{ $products->links() }}
            <x-admin.per-page route="admin.products.index" :filters="$filters" :per-page="$perPage" />
        @endif
    </x-slot:footer>
</x-admin.list-card>
</x-admin.bulk-select>
@endsection
