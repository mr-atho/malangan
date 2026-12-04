@extends('admin.layout')
@section('title', 'Kategori')

@section('admin-content')
<div class="grid lg:grid-cols-2 gap-6">
    {{-- Form Tambah --}}
    <x-card>
        <h3 class="h-card font-display text-navy mb-5">Tambah Kategori Baru</h3>
        <x-admin.category-form />
    </x-card>

    {{-- List Kategori --}}
    <x-card :flush="true">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="h-card font-display text-navy">Daftar Kategori</h3>
        </div>
        <div class="divide-y divide-gray-50">
            @forelse($categories as $cat)
            <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="text-2xl flex-shrink-0">{{ $cat->icon }}</span>
                    <div class="min-w-0">
                        <p class="font-medium text-sm text-gray-800">{{ $cat->name }}</p>
                        <p class="text-xs text-gray-400">{{ $cat->products_count }} produk · urutan {{ $cat->sort_order }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <x-status-badge :status="$cat->is_active ? 'active' : 'inactive'" />
                    <x-admin.action icon="edit" label="Edit" :href="route('admin.categories.edit', $cat)" />
                    <x-admin.action icon="delete" label="Hapus" danger method="DELETE" :action="route('admin.categories.destroy', $cat)"
                        :disabled="$cat->products_count ? 'Masih berisi ' . $cat->products_count . ' produk' : null"
                        :confirm="'Kategori ' . $cat->name . ' akan dihapus.'" confirm-title="Hapus kategori?" />
                </div>
            </div>
            @empty
            <p class="text-center py-10 text-sm text-gray-400">Belum ada kategori</p>
            @endforelse
        </div>
    </x-card>
</div>
@endsection
